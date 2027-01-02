from __future__ import annotations

from daily_author.simhash import hamming, simhash64, tokenize


def _jaccard(a: set[str], b: set[str]) -> float:
    if not a or not b:
        return 0.0
    return len(a & b) / len(a | b)


def cluster_items(items: list[dict], max_distance: int = 6) -> list[dict]:
    clusters: list[dict] = []
    for item in items:
        text = " ".join(
            part for part in [item.get("title") or "", item.get("summary") or "", item.get("text") or ""] if part
        )
        fingerprint = simhash64(text)
        tokens = set(tokenize(text))
        item["simhash"] = fingerprint
        placed = False
        for cluster in clusters:
            urls = {row.get("url") for row in cluster["items"]}
            similar = hamming(fingerprint, cluster["simhash"]) <= max_distance
            overlap = _jaccard(tokens, set(cluster.get("tokens") or [])) >= 0.55
            same_url = bool(item.get("url") and item.get("url") in urls)
            if similar or overlap or same_url:
                cluster["items"].append(item)
                cluster["tokens"] = sorted(set(cluster.get("tokens") or []) | tokens)
                placed = True
                break
        if not placed:
            clusters.append(
                {
                    "id": f"c{len(clusters)+1:03d}",
                    "simhash": fingerprint,
                    "items": [item],
                    "tokens": tokenize(text),
                }
            )
    for cluster in clusters:
        titles = [row.get("title") or "" for row in cluster["items"] if row.get("title")]
        cluster["title"] = max(titles, key=len) if titles else (cluster["items"][0].get("url") or cluster["id"])
        cluster["beats"] = sorted({row.get("beat") or "aktuell" for row in cluster["items"]})
        cluster["roles"] = sorted({row.get("role") or "theme" for row in cluster["items"]})
        cluster["urls"] = [row.get("url") for row in cluster["items"] if row.get("url")]
    return clusters
