from __future__ import annotations

import json
import re

from daily_author.cms import slug_hint
from daily_author.llm import DeepSeekRouter, LLMError
from daily_author.schema import validate_draft


def _hosts(spans: list[dict]) -> str:
    hosts = []
    for span in spans:
        url = span.get("url") or ""
        host = re.sub(r"^https?://", "", url).split("/", 1)[0]
        if host and host not in hosts:
            hosts.append(host)
    return ",".join(hosts[:6])


def fallback_draft(cluster: dict, house_rules: dict) -> dict:
    spans = cluster.get("gate", {}).get("source_spans") or []
    title = cluster.get("title") or "Aktuelles Thema"
    facts = []
    for span in spans[:4]:
        snippet = (span.get("span") or span.get("title") or "").strip()
        if snippet:
            facts.append(snippet[:280])
    publisher = spans[0].get("publisher") if spans else "Quelle"
    body_bits = [
        f"<p>Für Leserinnen und Leser von enjoyliving ist dieses Thema aus dem Bereich Alltag und Gesundheit gerade relevant: {title}.</p>",
        "<p>Die folgenden Punkte stützen sich auf die genannten Quellen und sind als Überblick gedacht, nicht als persönlicher Rat.</p>",
    ]
    for fact in facts:
        body_bits.append(f"<p>{fact}</p>")
    body_bits.append(
        "<p>Wer Beschwerden hat oder eine Behandlung plant, sollte das mit einer Ärztin oder einem Arzt besprechen.</p>"
    )
    attribution = [
        {
            "title": span.get("title") or title,
            "url": span.get("url") or "",
            "publisher": span.get("publisher") or publisher,
        }
        for span in spans[:5]
    ] or [{"title": title, "url": "", "publisher": publisher}]
    draft = {
        "headline": title[:110],
        "deck": f"Was die aktuellen Berichte zu „{title}“ für den Alltag bedeuten.",
        "body": "\n".join(body_bits),
        "pull_quotes": [facts[0][:160]] if facts else [title],
        "attribution": attribution,
        "seo": {
            "metatag_title": title[:70],
            "metatag_keywords": ", ".join(cluster.get("beats") or ["gesundheit"]),
            "metatag_description": f"Überblick für enjoyliving: {title}"[:160],
            "slug_hint": slug_hint(title),
        },
        "cms": {
            "pagetype": "Artikel mit Infobox links",
            "search_type": "Artikel",
            "infobox": "Quellen prüfen, bevor der Text live geht.",
            "webtipps": _hosts(spans),
        },
        "unverified_statements": [
            "Fallback-Text ohne Modellaufruf: Aussagen vor Veröffentlichung gegen die Quellen prüfen."
        ],
        "review_flags": ["fallback_writer", "needs_human_review"],
        "writer": "fallback",
    }
    return draft


def _parse_json_object(text: str) -> dict:
    raw = (text or "").strip()
    if raw.startswith("```"):
        raw = re.sub(r"^```(?:json)?", "", raw)
        raw = raw.removesuffix("```").strip()
    try:
        return json.loads(raw)
    except json.JSONDecodeError:
        start = raw.find("{")
        end = raw.rfind("}")
        if start >= 0 and end > start:
            return json.loads(raw[start : end + 1])
        raise


def llm_rank(router: DeepSeekRouter, prefix: str, clusters: list[dict]) -> list[str]:
    brief = [
        {
            "id": cluster["id"],
            "title": cluster.get("title"),
            "beats": cluster.get("beats"),
            "scores": cluster.get("scores"),
            "flags": cluster.get("gate", {}).get("flags"),
        }
        for cluster in clusters
    ]
    content = router.complete(
        "rank",
        [
            {"role": "system", "content": prefix},
            {
                "role": "user",
                "content": "Wähle 2 bis 5 Themen für das Magazin. Antworte nur mit JSON {\"ids\": [..]} in gewünschter Reihenfolge.\n"
                + json.dumps(brief, ensure_ascii=False),
            },
        ],
        json_mode=True,
        max_tokens=800,
    )
    data = _parse_json_object(content)
    ids = data.get("ids", [])
    if not ids:
        raise ValueError("ranking returned no ids")
    return [str(item) for item in ids]


def llm_draft(router: DeepSeekRouter, prefix: str, cluster: dict, retrieved: list[dict]) -> dict:
    payload = {
        "topic": cluster.get("title"),
        "beats": cluster.get("beats"),
        "source_spans": cluster.get("gate", {}).get("source_spans"),
        "retrieved": retrieved[:6],
        "flags": cluster.get("gate", {}).get("flags"),
    }
    content = router.complete(
        "synthesize",
        [
            {"role": "system", "content": prefix},
            {
                "role": "user",
                "content": "Schreibe einen Originalartikel auf Deutsch. Kein wörtlicher Rewrite. Nur JSON im Pflichtschema.\n"
                + json.dumps(payload, ensure_ascii=False),
            },
        ],
        json_mode=True,
        max_tokens=3500,
    )
    draft = _parse_json_object(content)
    draft["writer"] = "deepseek"
    return draft


def llm_draft_flash(router: DeepSeekRouter, prefix: str, cluster: dict, retrieved: list[dict]) -> dict:
    payload = {
        "topic": cluster.get("title"),
        "beats": cluster.get("beats"),
        "source_spans": cluster.get("gate", {}).get("source_spans"),
        "retrieved": retrieved[:6],
        "flags": cluster.get("gate", {}).get("flags"),
    }
    content = router.complete(
        "draft",
        [
            {"role": "system", "content": prefix},
            {
                "role": "user",
                "content": "Schreibe einen Originalartikel auf Deutsch. Kein wörtlicher Rewrite. Nur JSON im Pflichtschema.\n"
                + json.dumps(payload, ensure_ascii=False),
            },
        ],
        json_mode=True,
        max_tokens=3500,
    )
    draft = _parse_json_object(content)
    draft["writer"] = "deepseek-flash"
    return draft


def maybe_vision_notes(router: DeepSeekRouter, prefix: str, cluster: dict) -> str:
    images = []
    needs_vision = False
    for item in cluster.get("items", []):
        if item.get("needs_vision") or item.get("media_kind") in {"pdf", "image"}:
            needs_vision = True
        for src in item.get("images") or []:
            if src.startswith("http"):
                images.append(src)
    if not router.available:
        return ""
    if not images and not needs_vision:
        return ""
    if not images:
        return ""
    parts: list[dict] = [
        {
            "type": "text",
            "text": "Beschreibe sachlich, was auf diesen Bildern, Charts oder Screenshots zu sehen ist. Nur belegte Beobachtungen.",
        }
    ]
    for src in images[:2]:
        parts.append({"type": "image_url", "image_url": {"url": src, "detail": "low"}})
    try:
        return router.complete(
            "vision",
            [
                {"role": "system", "content": prefix},
                {"role": "user", "content": parts},
            ],
            max_tokens=500,
        )
    except LLMError as exc:
        cluster.setdefault("gate", {}).setdefault("flags", []).append("vision_failed")
        cluster["vision_error"] = str(exc)
        return ""


def write_cluster(
    cluster: dict,
    house_rules: dict,
    retrieved: list[dict],
    router: DeepSeekRouter,
    prefix: str,
) -> dict:
    vision = maybe_vision_notes(router, prefix, cluster)
    if vision:
        cluster.setdefault("gate", {}).setdefault("source_spans", []).append(
            {
                "url": "",
                "title": "Bildauswertung",
                "publisher": "deepseek-flash",
                "span": vision[:600],
            }
        )
    if router.available:
        last_error = ""
        for attempt in ("synthesize", "draft"):
            try:
                if attempt == "synthesize":
                    draft = llm_draft(router, prefix, cluster, retrieved)
                else:
                    draft = llm_draft_flash(router, prefix, cluster, retrieved)
                errors = validate_draft(draft)
                if errors:
                    last_error = ",".join(errors)
                    continue
                return draft
            except (LLMError, json.JSONDecodeError, KeyError, TypeError, ValueError) as exc:
                last_error = str(exc)
                continue
        draft = fallback_draft(cluster, house_rules)
        draft["review_flags"] = sorted(set(draft.get("review_flags", []) + ["llm_failed", last_error[:120]]))
        return draft
    return fallback_draft(cluster, house_rules)
