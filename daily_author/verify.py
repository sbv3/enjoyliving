from __future__ import annotations

import re

from daily_author.extract import strip_html
from daily_author.simhash import tokenize

SENTENCE_RE = re.compile(r"(?<=[.!?])\s+")


def verify_claims(draft: dict, retrieved: list[dict], source_spans: list[dict]) -> dict:
    evidence = " ".join(
        [
            *(hit.get("title", "") + " " + hit.get("body", "") for hit in retrieved),
            *(span.get("span", "") + " " + (span.get("title") or "") for span in source_spans),
        ]
    )
    evidence_tokens = set(tokenize(evidence))
    unverified = list(draft.get("unverified_statements") or [])
    plain = strip_html(draft.get("body") or "")["text"] or (draft.get("body") or "")
    sentences = [part.strip() for part in SENTENCE_RE.split(plain) if part.strip()]
    checked = []
    for sentence in sentences:
        tokens = [tok for tok in tokenize(sentence) if len(tok) > 4]
        if len(tokens) < 4:
            continue
        overlap = len(set(tokens) & evidence_tokens) / len(set(tokens))
        supported = overlap >= 0.28
        checked.append({"sentence": sentence, "overlap": round(overlap, 3), "supported": supported})
        if not supported and sentence not in unverified:
            unverified.append(sentence)
    flags = list(draft.get("review_flags") or [])
    if unverified:
        flags.append("unverified_statements")
    draft["unverified_statements"] = unverified
    draft["review_flags"] = sorted(set(flags))
    draft["claim_checks"] = checked
    return draft
