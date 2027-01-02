"""Hard stops so a dry day cannot publish or touch production."""

from __future__ import annotations

FORBIDDEN_WRITE_MARKERS = (
    "enjoyliving.at",
    "liabgmocht.at",
    "/vorschau/",
    "/vorschau3/",
)


class SafetyError(RuntimeError):
    pass


def assert_dry_settings(settings: dict) -> None:
    if settings.get("publish_live"):
        raise SafetyError("publish_live is disabled for this pipeline")
    if settings.get("write_production_db"):
        raise SafetyError("write_production_db is disabled for this pipeline")
    if settings.get("start_live_workflow"):
        raise SafetyError("start_live_workflow is disabled until a live unpublished slot-in is approved")
    if not settings.get("dry_run", True):
        raise SafetyError("only dry_run mode is implemented")


def refuse_production_target(target: str) -> None:
    lowered = (target or "").lower()
    for marker in FORBIDDEN_WRITE_MARKERS:
        if marker in lowered:
            raise SafetyError(f"refusing production or preview target: {target}")


def redact(text: str) -> str:
    if not text:
        return text
    # Never echo anything that looks like a bearer token or long secret.
    out = text
    for token in ("Bearer ", "api_key", "DEEPSEEK", "deepseek_api_key"):
        if token.lower() in out.lower() and len(out) > 24:
            return "[redacted]"
    return out
