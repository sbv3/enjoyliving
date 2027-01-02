from __future__ import annotations

import argparse
import json
from pathlib import Path

from daily_author.job import run_daily
from daily_author.llm import key_status
from daily_author.paths import VAR_DIR
from daily_author.store import StagingStore


def main(argv: list[str] | None = None) -> int:
    parser = argparse.ArgumentParser(description="enjoyliving daily article author (dry-run only)")
    sub = parser.add_subparsers(dest="command", required=True)

    run_p = sub.add_parser("run", help="Run one daily job")
    run_p.add_argument("--dry-day", action="store_true", default=True, help="Required: never publishes")
    run_p.add_argument("--date", dest="run_date", default=None)
    run_p.add_argument("--force", action="store_true")
    run_p.add_argument("--sources", type=Path, default=None)

    sub.add_parser("status", help="Show DeepSeek key presence and last staging state")
    review_p = sub.add_parser("review", help="Print staged drafts for a date")
    review_p.add_argument("--date", dest="run_date", required=True)

    args = parser.parse_args(argv)
    if args.command == "run":
        if not args.dry_day:
            raise SystemExit("only --dry-day is allowed")
        summary = run_daily(run_date=args.run_date, force=args.force, sources_path=args.sources)
        print(json.dumps(summary, ensure_ascii=False, indent=2))
        return 0
    if args.command == "status":
        store = StagingStore(VAR_DIR / "staging.sqlite")
        print(json.dumps({"deepseek": key_status(), "weights": store.weights()}, ensure_ascii=False, indent=2))
        return 0
    if args.command == "review":
        store = StagingStore(VAR_DIR / "staging.sqlite")
        print(json.dumps(store.drafts_for(args.run_date), ensure_ascii=False, indent=2))
        return 0
    return 1
