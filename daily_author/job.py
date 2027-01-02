from __future__ import annotations

import json
from datetime import date, datetime, timedelta, timezone
from pathlib import Path

from daily_author.cluster import cluster_items
from daily_author.cms import cms_payload
from daily_author.config_loader import load_house_rules, load_settings, load_sources, load_stable_prefix
from daily_author.connectors import discover_source, enrich_item
from daily_author.fetch import FetchError, PoliteFetcher
from daily_author.gate import draft_is_verbatim, draft_rewrites_source, evaluate_cluster
from daily_author.llm import DeepSeekRouter, key_status
from daily_author.paths import VAR_DIR
from daily_author.retrieve import HybridIndex, build_corpus, coverage_hits
from daily_author.robots import RobotsCache
from daily_author.safety import assert_dry_settings
from daily_author.schema import validate_draft
from daily_author.score import pick_topics, score_cluster
from daily_author.slot_in import slot_draft_locally
from daily_author.store import StagingStore
from daily_author.verify import verify_claims
from daily_author.writer import llm_rank, write_cluster


def run_dir(run_date: str) -> Path:
    path = VAR_DIR / run_date
    path.mkdir(parents=True, exist_ok=True)
    return path


def run_daily(
    *,
    run_date: str | None = None,
    force: bool = False,
    settings_path: Path | None = None,
    sources_path: Path | None = None,
) -> dict:
    settings = load_settings(settings_path)
    assert_dry_settings(settings)
    sources_doc = load_sources(sources_path)
    house_rules = load_house_rules()
    prefix = load_stable_prefix()
    run_date = run_date or date.today().isoformat()
    VAR_DIR.mkdir(parents=True, exist_ok=True)
    store = StagingStore(VAR_DIR / "staging.sqlite")
    existing = store.existing_run(run_date)
    if existing and existing.get("status") == "completed" and not force:
        drafts = store.drafts_for(run_date)
        return {
            "run_date": run_date,
            "status": "completed",
            "idempotent": True,
            "drafts": len(drafts),
            "output_dir": str(run_dir(run_date)),
        }

    store.start_run(run_date, replace_drafts=force)
    store.add_provenance(run_date, "job_start", {"dry_run": True, "key": key_status()})
    out = run_dir(run_date)

    index = HybridIndex(VAR_DIR / "corpus.sqlite")
    corpus_size = build_corpus(index, settings["corpus_dump_path"], house_rules)
    store.add_provenance(run_date, "corpus_ready", {"docs": corpus_size})

    fetcher = PoliteFetcher(settings)
    robots = RobotsCache(fetcher)
    fetcher.attach_robots(robots)
    discovered: list[dict] = []
    source_errors = []
    per_source_cap = int(settings.get("per_source_item_cap", 12))
    max_age_days = int(settings.get("max_age_days", 21))
    cutoff = datetime.now(timezone.utc) - timedelta(days=max_age_days)
    for source in sources_doc.get("sources", []):
        try:
            items = discover_source(fetcher, source)
            kept = []
            for item in items:
                published = item.get("published")
                if published:
                    try:
                        parsed = datetime.fromisoformat(published.replace("Z", "+00:00"))
                        if parsed.tzinfo is None:
                            parsed = parsed.replace(tzinfo=timezone.utc)
                        if parsed < cutoff:
                            continue
                    except Exception:
                        pass
                kept.append(item)
            kept = kept[:per_source_cap]
            discovered.extend(kept)
            store.add_provenance(
                run_date,
                "source_ok",
                {"source": source["id"], "items": len(items), "kept": len(kept)},
            )
        except Exception as exc:
            source_errors.append({"source": source.get("id"), "error": str(exc)})
            store.dead_letter(run_date, "discover", source, str(exc))
            if source.get("optional"):
                continue

    # Deduplicate by canonical URL before clustering.
    unique: dict[str, dict] = {}
    for item in discovered:
        url = item.get("url") or ""
        if not url:
            continue
        unique.setdefault(url, item)
    items = list(unique.values())
    keywords = [word.lower() for word in house_rules.get("audience_keywords", [])]

    def _fit(item: dict) -> tuple:
        blob = f"{item.get('title') or ''} {item.get('summary') or ''}".lower()
        hits = sum(1 for word in keywords if word in blob)
        beat_boost = 1 if item.get("beat") in {"gesundheit", "ernaehrung", "fitness", "schoenheit", "leben"} else 0
        return (hits, beat_boost, float(item.get("authority") or 0))

    items.sort(key=_fit, reverse=True)
    store.metric(run_date, "discovered", float(len(items)))

    enriched = []
    article_cap = int(settings.get("article_fetch_cap", 24))
    for item in items[:article_cap]:
        try:
            enriched.append(enrich_item(fetcher, item))
        except FetchError as exc:
            store.dead_letter(run_date, "enrich", item, str(exc))
            item["text"] = item.get("summary") or item.get("title") or ""
            enriched.append(item)
    if len(items) > article_cap:
        for item in items[article_cap:]:
            item["text"] = item.get("summary") or item.get("title") or ""
            enriched.append(item)

    clusters = cluster_items(enriched, int(settings.get("simhash_cluster_distance", 6)))
    search_cap = int(settings.get("search_cap", 40))
    searches = 0
    scored = []
    for cluster in clusters:
        evaluate_cluster(cluster, settings)
        if cluster.get("gate", {}).get("blocked"):
            store.add_provenance(run_date, "cluster_blocked", {"id": cluster["id"], "gate": cluster["gate"]})
            continue
        # Cheap score first so the search cap is spent on plausible magazine topics.
        score_cluster(cluster, house_rules, 0, None)
        scored.append(cluster)
    scored.sort(key=lambda row: row.get("scores", {}).get("total", 0), reverse=True)
    rescored = []
    for cluster in scored:
        hits = 0
        if searches < search_cap:
            hits = coverage_hits(index, cluster.get("title") or "")
            searches += 1
        elif cluster.get("scores", {}).get("audience", 0) < 0.45:
            hits = 0
        score_cluster(cluster, house_rules, hits, None)
        rescored.append(cluster)
    scored = rescored
    magazine_fit = [
        cluster
        for cluster in scored
        if (
            cluster.get("scores", {}).get("audience", 0) >= 0.5
            or cluster.get("audience_keyword_hits", 0) > 0
        )
        and cluster.get("off_audience_hits", 0) == 0
        and "aktuell" not in (cluster.get("beats") or [])
    ]
    if len(magazine_fit) >= int(settings["topics_min"]):
        scored = magazine_fit

    router = DeepSeekRouter(settings, int(settings.get("token_cap", 80000)))
    picked = pick_topics(scored, int(settings["topics_min"]), int(settings["topics_max"]))
    if router.available and scored:
        try:
            ranked_ids = llm_rank(router, prefix, scored[:12])
            by_id = {cluster["id"]: cluster for cluster in scored}
            reranked = [by_id[cid] for cid in ranked_ids if cid in by_id]
            if len(reranked) >= int(settings["topics_min"]):
                picked = reranked[: int(settings["topics_max"])]
        except Exception as exc:
            store.dead_letter(run_date, "rank", {"count": len(scored)}, str(exc))

    drafts_out = []
    for cluster in picked:
        retrieved = []
        if searches < search_cap:
            retrieved = index.search(cluster.get("title") or "", limit=6)
            searches += 1
        draft = write_cluster(cluster, house_rules, retrieved, router, prefix)
        source_blob = "\n".join(span.get("span") or "" for span in cluster.get("gate", {}).get("source_spans", []))
        if draft_is_verbatim(draft.get("body") or "", source_blob, settings) or draft_rewrites_source(
            draft.get("body") or "", source_blob
        ):
            draft.setdefault("review_flags", []).append("verbatim_blocked")
            store.add_provenance(run_date, "verbatim_blocked", {"cluster": cluster["id"]})
            # Keep the draft in staging, but mark it blocked for rewrite.
            draft["status_hint"] = "blocked_verbatim"
        draft = verify_claims(draft, retrieved, cluster.get("gate", {}).get("source_spans", []))
        errors = validate_draft(draft)
        payload = {
            "id": f"{run_date}-{cluster['id']}",
            "status": "pending_review",
            "cluster_id": cluster["id"],
            "topic": cluster.get("title"),
            "scores": cluster.get("scores"),
            "gate": {
                "flags": cluster.get("gate", {}).get("flags"),
                "reasons": cluster.get("gate", {}).get("reasons"),
            },
            "source_links": cluster.get("urls"),
            "source_spans": cluster.get("gate", {}).get("source_spans"),
            "retrieved": retrieved,
            "draft": draft,
            "schema_errors": errors,
            "cms_payload": cms_payload(draft, settings, settings.get("intern_parent_id")),
            "needs_human_review": True,
        }
        if settings.get("local_slot_in", True):
            try:
                payload["local_slot_in"] = slot_draft_locally(payload, cluster, settings)
                payload["status"] = "in_review_workflow"
            except Exception as exc:
                store.dead_letter(run_date, "local_slot_in", {"draft": payload["id"]}, str(exc))
                payload["local_slot_in_error"] = str(exc)
        store.save_draft(payload["id"], run_date, payload)
        store.add_provenance(
            run_date,
            "draft_staged",
            {"headline": draft.get("headline"), "writer": draft.get("writer"), "sources": cluster.get("urls")},
            payload["id"],
        )
        drafts_out.append(payload)

    summary = {
        "run_date": run_date,
        "status": "completed",
        "dry_run": True,
        "publish_live": False,
        "write_production_db": False,
        "discovered": len(items),
        "clusters": len(clusters),
        "picked": len(picked),
        "drafts": len(drafts_out),
        "fetches": fetcher.fetches,
        "searches": searches,
        "tokens_used": router.tokens_used,
        "llm_calls": router.calls,
        "deepseek": key_status(),
        "source_errors": source_errors,
        "sources_need_bela_review": bool(sources_doc.get("needs_bela_review")),
        "output_dir": str(out),
        "headlines": [row["draft"].get("headline") for row in drafts_out],
    }
    (out / "summary.json").write_text(json.dumps(summary, ensure_ascii=False, indent=2), encoding="utf-8")
    (out / "drafts.json").write_text(json.dumps(drafts_out, ensure_ascii=False, indent=2), encoding="utf-8")
    (out / "clusters.json").write_text(
        json.dumps(
            [
                {
                    "id": cluster["id"],
                    "title": cluster.get("title"),
                    "scores": cluster.get("scores"),
                    "urls": cluster.get("urls"),
                    "gate": cluster.get("gate"),
                }
                for cluster in scored
            ],
            ensure_ascii=False,
            indent=2,
        ),
        encoding="utf-8",
    )
    store.metric(run_date, "drafts", float(len(drafts_out)))
    store.metric(run_date, "tokens_used", float(router.tokens_used))
    store.finish_run(run_date, "completed", summary)
    store.add_provenance(run_date, "job_complete", {"drafts": len(drafts_out)})
    return summary
