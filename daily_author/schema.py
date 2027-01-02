from __future__ import annotations

REQUIRED_DRAFT_FIELDS = (
    "headline",
    "deck",
    "body",
    "pull_quotes",
    "attribution",
    "seo",
)


def validate_draft(draft: dict) -> list[str]:
    errors = []
    for field in REQUIRED_DRAFT_FIELDS:
        if field not in draft or draft[field] in (None, "", []):
            errors.append(f"missing {field}")
    seo = draft.get("seo") or {}
    for field in ("metatag_title", "metatag_description"):
        if not seo.get(field):
            errors.append(f"missing seo.{field}")
    if not isinstance(draft.get("pull_quotes"), list):
        errors.append("pull_quotes must be a list")
    if not isinstance(draft.get("attribution"), list) or not draft.get("attribution"):
        errors.append("attribution must be a non-empty list")
    body = draft.get("body") or ""
    if len(body) < 280:
        errors.append("body too short")
    return errors
