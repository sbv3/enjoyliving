from __future__ import annotations

import json
import sqlite3
from datetime import datetime, timezone
from pathlib import Path


def utcnow() -> str:
    return datetime.now(timezone.utc).isoformat()


class StagingStore:
    def __init__(self, db_path: Path) -> None:
        self.db_path = db_path
        self.db_path.parent.mkdir(parents=True, exist_ok=True)
        self.conn = sqlite3.connect(self.db_path)
        self.conn.row_factory = sqlite3.Row
        self._init()

    def _init(self) -> None:
        self.conn.executescript(
            """
            CREATE TABLE IF NOT EXISTS job_runs (
              run_date TEXT PRIMARY KEY,
              status TEXT NOT NULL,
              started_at TEXT,
              finished_at TEXT,
              detail TEXT
            );
            CREATE TABLE IF NOT EXISTS drafts (
              id TEXT PRIMARY KEY,
              run_date TEXT NOT NULL,
              status TEXT NOT NULL,
              headline TEXT,
              payload TEXT NOT NULL,
              created_at TEXT NOT NULL
            );
            CREATE TABLE IF NOT EXISTS provenance (
              id INTEGER PRIMARY KEY AUTOINCREMENT,
              draft_id TEXT,
              run_date TEXT,
              event TEXT NOT NULL,
              detail TEXT,
              created_at TEXT NOT NULL
            );
            CREATE TABLE IF NOT EXISTS dead_letter (
              id INTEGER PRIMARY KEY AUTOINCREMENT,
              run_date TEXT,
              stage TEXT,
              item TEXT,
              error TEXT,
              attempts INTEGER DEFAULT 1,
              created_at TEXT NOT NULL
            );
            CREATE TABLE IF NOT EXISTS telemetry (
              id INTEGER PRIMARY KEY AUTOINCREMENT,
              run_date TEXT,
              metric TEXT,
              value REAL,
              detail TEXT,
              created_at TEXT NOT NULL
            );
            CREATE TABLE IF NOT EXISTS topic_weights (
              beat TEXT PRIMARY KEY,
              weight REAL NOT NULL
            );
            """
        )
        self.conn.commit()

    def existing_run(self, run_date: str) -> dict | None:
        row = self.conn.execute("SELECT * FROM job_runs WHERE run_date = ?", (run_date,)).fetchone()
        return dict(row) if row else None

    def start_run(self, run_date: str, replace_drafts: bool = False) -> None:
        if replace_drafts:
            self.conn.execute("DELETE FROM drafts WHERE run_date = ?", (run_date,))
        self.conn.execute(
            "INSERT OR REPLACE INTO job_runs(run_date, status, started_at, detail) VALUES (?, ?, ?, ?)",
            (run_date, "running", utcnow(), ""),
        )
        self.conn.commit()

    def finish_run(self, run_date: str, status: str, detail: dict) -> None:
        self.conn.execute(
            "UPDATE job_runs SET status = ?, finished_at = ?, detail = ? WHERE run_date = ?",
            (status, utcnow(), json.dumps(detail, ensure_ascii=False), run_date),
        )
        self.conn.commit()

    def save_draft(self, draft_id: str, run_date: str, payload: dict) -> None:
        self.conn.execute(
            "INSERT OR REPLACE INTO drafts(id, run_date, status, headline, payload, created_at) VALUES (?, ?, ?, ?, ?, ?)",
            (
                draft_id,
                run_date,
                payload.get("status", "pending_review"),
                payload.get("draft", {}).get("headline"),
                json.dumps(payload, ensure_ascii=False),
                utcnow(),
            ),
        )
        self.conn.commit()

    def add_provenance(self, run_date: str, event: str, detail: dict, draft_id: str | None = None) -> None:
        self.conn.execute(
            "INSERT INTO provenance(draft_id, run_date, event, detail, created_at) VALUES (?, ?, ?, ?, ?)",
            (draft_id, run_date, event, json.dumps(detail, ensure_ascii=False), utcnow()),
        )
        self.conn.commit()

    def dead_letter(self, run_date: str, stage: str, item: dict, error: str) -> None:
        self.conn.execute(
            "INSERT INTO dead_letter(run_date, stage, item, error, attempts, created_at) VALUES (?, ?, ?, ?, ?, ?)",
            (run_date, stage, json.dumps(item, ensure_ascii=False), error, 1, utcnow()),
        )
        self.conn.commit()

    def metric(self, run_date: str, metric: str, value: float, detail: dict | None = None) -> None:
        self.conn.execute(
            "INSERT INTO telemetry(run_date, metric, value, detail, created_at) VALUES (?, ?, ?, ?, ?)",
            (run_date, metric, value, json.dumps(detail or {}, ensure_ascii=False), utcnow()),
        )
        self.conn.commit()

    def drafts_for(self, run_date: str) -> list[dict]:
        rows = self.conn.execute("SELECT payload FROM drafts WHERE run_date = ? ORDER BY id", (run_date,)).fetchall()
        return [json.loads(row["payload"]) for row in rows]

    def record_edit_distance(self, run_date: str, draft_id: str, distance: float) -> None:
        self.metric(run_date, "editor_edit_distance", distance, {"draft_id": draft_id})
        self._nudge_weights_from_edit(distance)

    def record_engagement(self, run_date: str, draft_id: str, score: float, beat: str) -> None:
        self.metric(run_date, "reader_engagement", score, {"draft_id": draft_id, "beat": beat})
        current = self.conn.execute("SELECT weight FROM topic_weights WHERE beat = ?", (beat,)).fetchone()
        weight = float(current["weight"]) if current else 1.0
        weight = max(0.3, min(1.6, weight + (0.05 if score >= 0.5 else -0.03)))
        self.conn.execute(
            "INSERT OR REPLACE INTO topic_weights(beat, weight) VALUES (?, ?)",
            (beat, weight),
        )
        self.conn.commit()

    def _nudge_weights_from_edit(self, distance: float) -> None:
        # Heavy edits mean tomorrow should be slightly more conservative on novelty.
        self.metric("weights", "edit_nudge", distance, {})

    def weights(self) -> dict:
        rows = self.conn.execute("SELECT beat, weight FROM topic_weights").fetchall()
        return {row["beat"]: row["weight"] for row in rows}
