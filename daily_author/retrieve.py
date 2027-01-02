from __future__ import annotations

import math
import re
import sqlite3
import zipfile
from pathlib import Path

from daily_author.simhash import tokenize

INSERT_TEXT_RE = re.compile(
    r"INSERT INTO `element_content_text`.*?VALUES\s*(.*);",
    re.S | re.I,
)
INSERT_MENU_RE = re.compile(
    r"INSERT INTO `menu`.*?VALUES\s*(.*);",
    re.S | re.I,
)


def _split_sql_values(blob: str) -> list[list[str]]:
    rows: list[list[str]] = []
    i = 0
    n = len(blob)
    while i < n:
        while i < n and blob[i] in " \n\r\t,":
            i += 1
        if i >= n:
            break
        if blob[i] != "(":
            i += 1
            continue
        i += 1
        fields: list[str] = []
        current: list[str] = []
        in_str = False
        escape = False
        while i < n:
            ch = blob[i]
            if in_str:
                if escape:
                    current.append(ch)
                    escape = False
                elif ch == "\\":
                    escape = True
                elif ch == "'":
                    if i + 1 < n and blob[i + 1] == "'":
                        current.append("'")
                        i += 1
                    else:
                        in_str = False
                else:
                    current.append(ch)
            else:
                if ch == "'":
                    in_str = True
                elif ch == ",":
                    fields.append("".join(current).strip())
                    current = []
                elif ch == ")":
                    fields.append("".join(current).strip())
                    rows.append(fields)
                    i += 1
                    break
                else:
                    current.append(ch)
            i += 1
    return rows


class HybridIndex:
    def __init__(self, db_path: Path) -> None:
        self.db_path = db_path
        self.db_path.parent.mkdir(parents=True, exist_ok=True)
        self.conn = sqlite3.connect(self.db_path)
        self.conn.row_factory = sqlite3.Row
        self._init()

    def _init(self) -> None:
        self.conn.executescript(
            """
            CREATE TABLE IF NOT EXISTS docs (
              id INTEGER PRIMARY KEY,
              kind TEXT NOT NULL,
              title TEXT,
              body TEXT,
              url TEXT
            );
            CREATE VIRTUAL TABLE IF NOT EXISTS docs_fts USING fts5(title, body, content='docs', content_rowid='id');
            """
        )
        self.conn.commit()

    def count(self) -> int:
        return int(self.conn.execute("SELECT COUNT(*) FROM docs").fetchone()[0])

    def add(self, kind: str, title: str, body: str, url: str = "") -> None:
        cur = self.conn.execute(
            "INSERT INTO docs(kind, title, body, url) VALUES (?, ?, ?, ?)",
            (kind, title, body, url),
        )
        rowid = cur.lastrowid
        self.conn.execute(
            "INSERT INTO docs_fts(rowid, title, body) VALUES (?, ?, ?)",
            (rowid, title, body),
        )

    def commit(self) -> None:
        self.conn.commit()

    def search(self, query: str, limit: int = 8) -> list[dict]:
        tokens = tokenize(query)
        if not tokens:
            return []
        match = " OR ".join(tokens[:12])
        rows = []
        try:
            rows = self.conn.execute(
                """
                SELECT docs.id, docs.kind, docs.title, docs.body, docs.url,
                       bm25(docs_fts) AS rank
                FROM docs_fts JOIN docs ON docs.id = docs_fts.rowid
                WHERE docs_fts MATCH ?
                ORDER BY rank
                LIMIT ?
                """,
                (match, limit),
            ).fetchall()
        except sqlite3.OperationalError:
            rows = []
        results = []
        qset = set(tokens)
        for row in rows:
            body_tokens = set(tokenize((row["title"] or "") + " " + (row["body"] or "")))
            overlap = len(qset & body_tokens) / max(1, len(qset))
            results.append(
                {
                    "id": row["id"],
                    "kind": row["kind"],
                    "title": row["title"],
                    "body": (row["body"] or "")[:800],
                    "url": row["url"],
                    "overlap": round(overlap, 4),
                    "rank": row["rank"],
                }
            )
        results.sort(key=lambda item: (-item["overlap"], item["rank"] if item["rank"] is not None else 0))
        return results[:limit]


def build_corpus(index: HybridIndex, dump_path: str, house_rules: dict) -> int:
    if index.count() > 0:
        return index.count()
    path = Path(dump_path)
    if path.exists():
        with zipfile.ZipFile(path) as archive:
            menu_sql = archive.read("usrdb_enjftfxb2/menu.sql").decode("utf-8", "replace")
            text_sql = archive.read("usrdb_enjftfxb2/element_content_text.sql").decode("latin1", "replace")
        menu_titles = {}
        for match in INSERT_MENU_RE.finditer(menu_sql):
            for row in _split_sql_values(match.group(1)):
                if len(row) >= 8:
                    menu_titles[row[0]] = row[2]
                    if row[7] == "Artikel" or (len(row) > 8 and row[8] == "Artikel"):
                        index.add("past_issue", row[2], row[2], "")
        texts_by_style = []
        for match in INSERT_TEXT_RE.finditer(text_sql):
            for row in _split_sql_values(match.group(1)):
                if len(row) >= 5 and row[2] and row[2] != "NULL":
                    style = row[4]
                    if style in {"titel", "einleitung", "artikeltext"}:
                        texts_by_style.append((style, row[2][:2000]))
        for style, text in texts_by_style[:4000]:
            index.add("past_issue", style, text, "")
    index.add("house_rule", "audience", house_rules.get("audience", ""), "")
    index.add("house_rule", "voice", house_rules.get("voice", ""), "")
    index.add("house_rule", "medical", house_rules.get("medical_caution", ""), "")
    for phrase in house_rules.get("banned_phrases", []):
        index.add("house_rule", "banned", phrase, "")
    for interview in house_rules.get("interviews", []):
        index.add("interview", interview.get("title", "interview"), interview.get("body", ""), interview.get("url", ""))
    index.commit()
    return index.count()


def coverage_hits(index: HybridIndex, title: str) -> int:
    hits = index.search(title, limit=8)
    return sum(1 for hit in hits if hit["kind"] == "past_issue" and hit["overlap"] >= 0.34)
