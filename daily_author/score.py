from __future__ import annotations

from datetime import datetime, timezone

from daily_author.simhash import tokenize


def _age_hours(published: str | None) -> float:
    if not published:
        return 72.0
    try:
        parsed = datetime.fromisoformat(published.replace("Z", "+00:00"))
        if parsed.tzinfo is None:
            parsed = parsed.replace(tzinfo=timezone.utc)
        return max(0.0, (datetime.now(timezone.utc) - parsed).total_seconds() / 3600.0)
    except Exception:
        return 72.0


def score_cluster(cluster: dict, house_rules: dict, corpus_hits: int, weights: dict | None = None) -> dict:
    weights = weights or {
        "audience": 0.35,
        "novelty": 0.25,
        "timeliness": 0.25,
        "coverage_gap": 0.15,
    }
    beats = house_rules.get("beats", {})
    beat_score = max((float(beats.get(beat, 0.4)) for beat in cluster.get("beats", [])), default=0.4)
    authority = max((float(item.get("authority", 0.5)) for item in cluster["items"]), default=0.5)
    blob = " ".join(
        [
            cluster.get("title") or "",
            *[item.get("title") or "" for item in cluster["items"]],
            *[item.get("summary") or "" for item in cluster["items"]],
        ]
    ).lower()
    keywords = [word.lower() for word in house_rules.get("audience_keywords", [])]
    off_keywords = [word.lower() for word in house_rules.get("off_audience_keywords", [])]
    keyword_hits = sum(1 for word in keywords if word in blob)
    off_hits = sum(1 for word in off_keywords if word in blob)
    keyword_score = min(1.0, keyword_hits / 2.0) if keywords else 0.5
    audience = min(1.0, 0.4 * beat_score + 0.25 * authority + 0.35 * keyword_score)
    if off_hits and keyword_hits == 0:
        audience *= 0.35
    theme_roles = [item.get("role") or item.get("source_role") for item in cluster["items"]]
    if any(role == "theme" for role in theme_roles):
        audience = min(1.0, audience + 0.12)
    if cluster.get("beats") and set(cluster.get("beats") or []) <= {"aktuell"}:
        audience *= 0.4
    cluster["audience_keyword_hits"] = keyword_hits
    cluster["off_audience_hits"] = off_hits

    newest = min((_age_hours(item.get("published")) for item in cluster["items"]), default=72.0)
    if newest <= 24:
        timeliness = 1.0
    elif newest <= 72:
        timeliness = 0.7
    elif newest <= 168:
        timeliness = 0.4
    else:
        timeliness = 0.15

    novelty = 1.0 if corpus_hits == 0 else max(0.05, 1.0 - min(corpus_hits, 8) / 8.0)
    coverage_gap = 1.0 if corpus_hits == 0 else max(0.1, 1.0 - min(corpus_hits, 5) / 5.0)

    total = (
        weights["audience"] * audience
        + weights["novelty"] * novelty
        + weights["timeliness"] * timeliness
        + weights["coverage_gap"] * coverage_gap
    )
    cluster["scores"] = {
        "audience": round(audience, 4),
        "novelty": round(novelty, 4),
        "timeliness": round(timeliness, 4),
        "coverage_gap": round(coverage_gap, 4),
        "total": round(total, 4),
        "corpus_hits": corpus_hits,
        "age_hours": round(newest, 2),
    }
    cluster["query_tokens"] = tokenize(cluster.get("title") or "")[:12]
    return cluster


def pick_topics(clusters: list[dict], minimum: int, maximum: int) -> list[dict]:
    ranked = sorted(clusters, key=lambda row: row.get("scores", {}).get("total", 0), reverse=True)
    chosen: list[dict] = []
    used_beats: set[str] = set()
    for cluster in ranked:
        if len(chosen) >= maximum:
            break
        beat = (cluster.get("beats") or ["aktuell"])[0]
        if beat in used_beats and len(chosen) >= minimum:
            continue
        chosen.append(cluster)
        used_beats.add(beat)
    if len(chosen) < minimum:
        for cluster in ranked:
            if cluster not in chosen:
                chosen.append(cluster)
            if len(chosen) >= minimum:
                break
    return chosen[:maximum]
