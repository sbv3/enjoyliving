from __future__ import annotations

import json
from pathlib import Path

from daily_author.paths import CONFIG_DIR, PROMPTS_DIR, REPO_ROOT
from daily_author.safety import assert_dry_settings


def load_json(path: Path) -> dict:
    with path.open(encoding="utf-8") as handle:
        return json.load(handle)


def load_settings(path: Path | None = None) -> dict:
    settings = load_json(path or (CONFIG_DIR / "settings.json"))
    assert_dry_settings(settings)
    dump = Path(settings["corpus_dump"])
    if not dump.is_absolute():
        settings["corpus_dump_path"] = str(REPO_ROOT / dump)
    else:
        settings["corpus_dump_path"] = str(dump)
    return settings


def load_sources(path: Path | None = None) -> dict:
    return load_json(path or (CONFIG_DIR / "sources.json"))


def load_house_rules(path: Path | None = None) -> dict:
    return load_json(path or (CONFIG_DIR / "house_rules.json"))


def load_stable_prefix() -> str:
    return (PROMPTS_DIR / "stable_prefix.txt").read_text(encoding="utf-8")
