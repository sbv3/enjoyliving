from __future__ import annotations

from datetime import datetime, timezone

from daily_author.simhash import ngram_overlap

CORRECTION_MARKERS = ("korrektur", "berichtigung", "correction", "richtigstellung")
EMBARGO_MARKERS = ("embargo", "sperrfrist", "nicht vor")


def source_spans(cluster: dict) -> list[dict]:
    spans = []
    for item in cluster["items"]:
        text = (item.get("text") or item.get("summary") or item.get("title") or "").strip()
        snippet = text[:600]
        spans.append(
            {
                "url": item.get("url"),
                "title": item.get("title"),
                "publisher": item.get("source_name"),
                "published": item.get("published"),
                "span": snippet,
                "paywall": item.get("paywall"),
            }
        )
    return spans


def evaluate_cluster(cluster: dict, settings: dict) -> dict:
    flags: list[str] = []
    blocked = False
    reasons: list[str] = []
    texts = []
    paywalled_only = True
    for item in cluster["items"]:
        blob = " ".join(
            part for part in [item.get("title") or "", item.get("summary") or "", item.get("text") or ""] if part
        )
        texts.append(blob)
        lowered = blob.lower()
        if any(marker in lowered for marker in CORRECTION_MARKERS):
            flags.append("correction_present")
        if any(marker in lowered for marker in EMBARGO_MARKERS):
            flags.append("possible_embargo")
        published = item.get("published")
        if published:
            try:
                parsed = datetime.fromisoformat(published.replace("Z", "+00:00"))
                if parsed.tzinfo is None:
                    parsed = parsed.replace(tzinfo=timezone.utc)
                if parsed > datetime.now(timezone.utc):
                    blocked = True
                    reasons.append("embargo_future_publish")
            except Exception:
                pass
        if not item.get("paywalled_only") and item.get("paywall", "open") == "open":
            paywalled_only = False
        if item.get("paywalled_only"):
            flags.append("paywalled_only_recap")
    if paywalled_only and cluster["items"]:
        flags.append("paywalled_only_recap")
        reasons.append("paywalled_only_recap")

    combined = "\n".join(texts)
    # Intra-cluster copies are expected; verbatim check against a later draft happens after writing.
    cluster["gate"] = {
        "blocked": blocked,
        "flags": sorted(set(flags)),
        "reasons": reasons,
        "source_spans": source_spans(cluster),
        "source_chars": len(combined),
    }
    return cluster


def draft_is_verbatim(draft_text: str, source_text: str, settings: dict) -> bool:
    overlap = ngram_overlap(
        draft_text,
        source_text,
        int(settings.get("verbatim_ngram", 8)),
    )
    return overlap >= float(settings.get("verbatim_overlap", 0.12))


def draft_rewrites_source(draft_text: str, source_text: str) -> bool:
    """Flag close rewrites even when long n-grams do not match."""
    from daily_author.simhash import tokenize

    draft_tokens = set(tokenize(draft_text))
    source_tokens = set(tokenize(source_text))
    if len(draft_tokens) < 12 or len(source_tokens) < 12:
        return False
    shared = len(draft_tokens & source_tokens)
    jaccard = shared / len(draft_tokens | source_tokens)
    coverage = shared / len(draft_tokens)
    return jaccard >= 0.42 or coverage >= 0.72
