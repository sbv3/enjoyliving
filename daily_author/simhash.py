from __future__ import annotations

import hashlib
import re

TOKEN_RE = re.compile(r"[a-zA-ZäöüÄÖÜß0-9]{3,}")


def tokenize(text: str) -> list[str]:
    return [tok.lower() for tok in TOKEN_RE.findall(text or "")]


def simhash64(text: str) -> int:
    weights = [0] * 64
    tokens = tokenize(text)
    if not tokens:
        return 0
    for token in tokens:
        digest = hashlib.md5(token.encode("utf-8")).digest()
        value = int.from_bytes(digest[:8], "big")
        for bit in range(64):
            if value & (1 << bit):
                weights[bit] += 1
            else:
                weights[bit] -= 1
    fingerprint = 0
    for bit, weight in enumerate(weights):
        if weight > 0:
            fingerprint |= 1 << bit
    return fingerprint


def hamming(a: int, b: int) -> int:
    return (a ^ b).bit_count()


def ngrams(text: str, n: int) -> set[tuple[str, ...]]:
    tokens = tokenize(text)
    if len(tokens) < n:
        return set()
    return {tuple(tokens[i : i + n]) for i in range(len(tokens) - n + 1)}


def ngram_overlap(draft: str, source: str, n: int) -> float:
    draft_grams = ngrams(draft, n)
    if not draft_grams:
        return 0.0
    source_grams = ngrams(source, n)
    if not source_grams:
        return 0.0
    return len(draft_grams & source_grams) / len(draft_grams)
