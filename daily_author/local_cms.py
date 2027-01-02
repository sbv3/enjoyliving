from __future__ import annotations

import hashlib
import sqlite3
from datetime import datetime
from pathlib import Path

SCHEMA = """
CREATE TABLE IF NOT EXISTS menu (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  description TEXT NOT NULL,
  pagetype TEXT,
  search_type TEXT,
  parent_id INTEGER,
  master_site_id INTEGER,
  display TEXT,
  active TEXT,
  page_finished TEXT,
  metatag_title TEXT,
  metatag_keywords TEXT,
  metatag_description TEXT,
  createdate TEXT
);
CREATE TABLE IF NOT EXISTS menu_hierarchy (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  menu_id INTEGER,
  parent_id INTEGER,
  site_id INTEGER,
  display TEXT,
  active TEXT
);
CREATE TABLE IF NOT EXISTS element (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  menu_id INTEGER,
  element_layout_id INTEGER,
  sort INTEGER,
  site_id INTEGER
);
CREATE TABLE IF NOT EXISTS element_content_text (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  element_id INTEGER,
  text TEXT,
  editor TEXT,
  style_tag TEXT,
  sort INTEGER
);
CREATE TABLE IF NOT EXISTS element_content_img (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  element_id INTEGER,
  assets_ID INTEGER,
  type TEXT,
  sort INTEGER
);
CREATE TABLE IF NOT EXISTS assets (
  ID INTEGER PRIMARY KEY AUTOINCREMENT,
  alt_tag TEXT,
  breite INTEGER,
  hoehe INTEGER,
  jahr INTEGER,
  category TEXT,
  class TEXT,
  type TEXT,
  path TEXT,
  channel TEXT,
  filename TEXT,
  keywords TEXT,
  hash_sha256 TEXT,
  erstelldatum TEXT,
  site_id INTEGER
);
CREATE TABLE IF NOT EXISTS wfl_workflows_templates (
  id INTEGER PRIMARY KEY,
  title TEXT,
  description TEXT,
  site_id INTEGER,
  customer_start INTEGER DEFAULT 0
);
CREATE TABLE IF NOT EXISTS wfl_tasks_templates (
  id INTEGER PRIMARY KEY,
  wfl_id INTEGER,
  title TEXT,
  description TEXT,
  user_group_id INTEGER,
  due_date_distance INTEGER,
  task_type TEXT,
  decision_a_task INTEGER,
  decision_b_task INTEGER,
  is_menu_id INTEGER,
  money_value REAL,
  next_task_id INTEGER,
  comment_type INTEGER
);
CREATE TABLE IF NOT EXISTS wfl_transitions (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  wfl_id INTEGER,
  from_task_id INTEGER,
  outcome TEXT,
  to_task_id INTEGER,
  UNIQUE(from_task_id, outcome)
);
CREATE TABLE IF NOT EXISTS wfl_workflows (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  title TEXT,
  description TEXT,
  due_date TEXT,
  creation_date TEXT,
  template_id INTEGER,
  site_id INTEGER,
  status TEXT,
  starter_user_id INTEGER,
  visitor_credential_id INTEGER,
  pc_id INTEGER,
  subject_type TEXT,
  subject_id INTEGER,
  customer_input TEXT,
  customer_answer TEXT,
  finished_date TEXT
);
CREATE TABLE IF NOT EXISTS wfl_tasks (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  title TEXT,
  description TEXT,
  due_date TEXT,
  assign_date TEXT,
  accept_date TEXT,
  finish_date TEXT,
  result TEXT,
  user_id INTEGER,
  workflow_id INTEGER,
  template_task_id INTEGER,
  user_group_id INTEGER,
  status TEXT,
  outcome TEXT,
  comment TEXT,
  claimed_user_id INTEGER
);
CREATE TABLE IF NOT EXISTS wfl_events (
  id INTEGER PRIMARY KEY AUTOINCREMENT,
  workflow_id INTEGER,
  task_id INTEGER,
  user_id INTEGER,
  visitor_credential_id INTEGER,
  event_type TEXT,
  detail TEXT,
  created TEXT
);
CREATE TABLE IF NOT EXISTS user_users_x_groups (
  users_ID INTEGER,
  groups_ID INTEGER
);
"""

TEMPLATE_1_STEPS = [
    (1, 1, "Vorschlag unterbreiten", "Artikelidee einreichen", 13, 7, "Start", 2, 2, 0, 0, 2, 2),
    (2, 1, "Akzeptanzentscheidung", "Der EL Redakteur entscheidet ob er den Artikel anlegen will, oder nicht.", 8, 7, "Entscheidung", 9, 3, 0, 0, 0, 1),
    (3, 1, "Vorschlag abgelehnt", "Der User sieht das Feedback, dass der Artikel abgelehnt wurde.", 13, 7, "Ende", 1, 0, 0, 0, 0, 0),
    (9, 1, "Artikel schreiben", "Der Nutzer schreibt den Artikel", 13, 7, "Aktion", 2, 2, 1, 0, 10, 0),
    (11, 1, "Artikel Abnahme", "Der Redakteur entscheidet über die Artikel Abnahme.", 8, 7, "Entscheidung", 12, 9, 0, 0, 2, 2),
    (10, 1, "Artikel zum review", "Der Nutzer schickt den geschriebenen Artikel an die Redaktion zur Abnahme", 13, 7, "Aktion", 2, 2, 1, 0, 11, 0),
    (12, 1, "Artikel wurde publiziert", "Der Artikel wurde publiziert.", 8, 7, "Ende", 2, 2, 0, 20, 2, 1),
]

TEMPLATE_1_TRANSITIONS = [
    (1, 1, "weiter", 2),
    (1, 2, "ja", 9),
    (1, 2, "nein", 3),
    (1, 9, "weiter", 10),
    (1, 10, "weiter", 11),
    (1, 11, "ja", 12),
    (1, 11, "nein", 9),
]


class LocalCms:
    def __init__(self, db_path: Path, asset_root: Path) -> None:
        self.db_path = db_path
        self.asset_root = asset_root
        self.db_path.parent.mkdir(parents=True, exist_ok=True)
        self.asset_root.mkdir(parents=True, exist_ok=True)
        self.conn = sqlite3.connect(self.db_path)
        self.conn.row_factory = sqlite3.Row
        self.conn.executescript(SCHEMA)
        self._seed()

    def _seed(self) -> None:
        row = self.conn.execute("SELECT id FROM wfl_workflows_templates WHERE id=1").fetchone()
        if not row:
            self.conn.execute(
                "INSERT INTO wfl_workflows_templates(id, title, description, site_id, customer_start) VALUES (1, ?, ?, 1, 0)",
                ("Artikelidetails", "Sie haben eine Artikelidee und möchten diese dem Redaktionsteam vorschlagen!"),
            )
            self.conn.executemany(
                """INSERT INTO wfl_tasks_templates
                (id, wfl_id, title, description, user_group_id, due_date_distance, task_type,
                 decision_a_task, decision_b_task, is_menu_id, money_value, next_task_id, comment_type)
                VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?)""",
                TEMPLATE_1_STEPS,
            )
            self.conn.executemany(
                "INSERT INTO wfl_transitions(wfl_id, from_task_id, outcome, to_task_id) VALUES (?, ?, ?, ?)",
                TEMPLATE_1_TRANSITIONS,
            )
        parent = self.conn.execute("SELECT id FROM menu WHERE description='Tagesentwürfe'").fetchone()
        if not parent:
            cur = self.conn.execute(
                """INSERT INTO menu(description, pagetype, search_type, parent_id, master_site_id, display, active, page_finished, createdate)
                   VALUES ('Tagesentwürfe', 'Übersichtsseite', 'Übersichtsseiten', 0, 1, '0', 'D', '0', ?)""",
                (datetime.now().isoformat(timespec="seconds"),),
            )
            self.conn.execute(
                "INSERT INTO menu_hierarchy(menu_id, parent_id, site_id, display, active) VALUES (?, 0, 1, '0', 'D')",
                (cur.lastrowid,),
            )
        self.conn.commit()

    def parent_id(self) -> int:
        row = self.conn.execute("SELECT id FROM menu WHERE description='Tagesentwürfe'").fetchone()
        return int(row["id"])

    def create_unpublished_article(self, payload: dict) -> dict:
        menu = payload["menu"]
        parent_id = menu.get("parent_id") or self.parent_id()
        now = datetime.now().isoformat(timespec="seconds")
        cur = self.conn.execute(
            """INSERT INTO menu(description, pagetype, search_type, parent_id, master_site_id, display, active,
               page_finished, metatag_title, metatag_keywords, metatag_description, createdate)
               VALUES (?, ?, ?, ?, 1, '0', 'D', '0', ?, ?, ?, ?)""",
            (
                menu["description"],
                menu["pagetype"],
                menu["search_type"],
                parent_id,
                menu.get("metatag_title"),
                menu.get("metatag_keywords"),
                menu.get("metatag_description"),
                now,
            ),
        )
        menu_id = int(cur.lastrowid)
        self.conn.execute(
            "INSERT INTO menu_hierarchy(menu_id, parent_id, site_id, display, active) VALUES (?, ?, 1, '0', 'D')",
            (menu_id, parent_id),
        )
        elements = {}
        for element in payload["elements"]:
            ecur = self.conn.execute(
                "INSERT INTO element(menu_id, element_layout_id, sort, site_id) VALUES (?, ?, ?, 1)",
                (menu_id, element["element_layout_id"], element["sort"]),
            )
            element_id = int(ecur.lastrowid)
            elements[element["element_layout_id"]] = element_id
            for text in element.get("texts") or []:
                self.conn.execute(
                    "INSERT INTO element_content_text(element_id, text, editor, style_tag, sort) VALUES (?, ?, ?, ?, ?)",
                    (element_id, text.get("text") or "", text.get("editor") or "TXT", text.get("style_tag") or "", text.get("sort") or 10),
                )
            if element["element_layout_id"] == 11:
                self.conn.execute(
                    "INSERT INTO element_content_img(element_id, assets_ID, type, sort) VALUES (?, 0, 'artikelbild', 10)",
                    (element_id,),
                )
        self.conn.commit()
        return {"menu_id": menu_id, "elements": elements, "active": "D", "display": "0"}

    def attach_image(self, menu_id: int, image: dict) -> dict:
        element = self.conn.execute(
            "SELECT id FROM element WHERE menu_id=? AND element_layout_id=11",
            (menu_id,),
        ).fetchone()
        if not element:
            raise RuntimeError("article has no layout 11 image element")
        year = datetime.now().year
        rel_dir = f"/1/artikelbild/{year}/daily/"
        dest_dir = self.asset_root / "contentimages" / "1" / "artikelbild" / str(year) / "daily"
        dest_dir.mkdir(parents=True, exist_ok=True)
        filename = image["filename"]
        dest = dest_dir / filename
        dest.write_bytes(image["bytes"])
        digest = hashlib.sha256(image["bytes"]).hexdigest()
        cur = self.conn.execute(
            """INSERT INTO assets(alt_tag, breite, hoehe, jahr, category, class, type, path, channel, filename, keywords, hash_sha256, erstelldatum, site_id)
               VALUES (?, ?, ?, ?, 'img', '/contentimages', 'artikelbild', ?, '', ?, ?, ?, ?, 1)""",
            (
                image.get("alt_tag") or filename,
                image.get("width") or 0,
                image.get("height") or 0,
                year,
                rel_dir,
                filename,
                image.get("keywords") or "",
                digest,
                datetime.now().strftime("%Y-%m-%d %H:%M"),
            ),
        )
        asset_id = int(cur.lastrowid)
        self.conn.execute(
            "UPDATE element_content_img SET assets_ID=? WHERE element_id=? AND type='artikelbild'",
            (asset_id, int(element["id"])),
        )
        self.conn.commit()
        return {
            "asset_id": asset_id,
            "element_id": int(element["id"]),
            "filename": filename,
            "path": rel_dir,
            "local_file": str(dest),
            "sha256": digest,
        }

    def article_state(self, menu_id: int) -> dict:
        menu = dict(self.conn.execute("SELECT * FROM menu WHERE id=?", (menu_id,)).fetchone())
        images = [
            dict(row)
            for row in self.conn.execute(
                """SELECT element_content_img.*, assets.filename, assets.path, assets.type AS asset_type
                   FROM element
                   JOIN element_content_img ON element_content_img.element_id = element.id
                   LEFT JOIN assets ON assets.ID = element_content_img.assets_ID
                   WHERE element.menu_id=?""",
                (menu_id,),
            )
        ]
        return {"menu": menu, "images": images}

    def workflow_state(self, workflow_id: int) -> dict:
        workflow = dict(self.conn.execute("SELECT * FROM wfl_workflows WHERE id=?", (workflow_id,)).fetchone())
        tasks = [dict(row) for row in self.conn.execute("SELECT * FROM wfl_tasks WHERE workflow_id=? ORDER BY id", (workflow_id,))]
        return {"workflow": workflow, "tasks": tasks}
