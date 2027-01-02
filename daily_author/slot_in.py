from __future__ import annotations

import json
import subprocess
from pathlib import Path

from daily_author.cms import cms_payload
from daily_author.imagery import choose_image
from daily_author.local_cms import LocalCms
from daily_author.paths import PACKAGE_DIR, VAR_DIR
from daily_author.safety import SafetyError, refuse_production_target


def local_cms() -> LocalCms:
    return LocalCms(VAR_DIR / "local_cms.sqlite", VAR_DIR / "cms_assets")


def start_workflow_locally(db_path: Path, menu_id: int, headline: str, settings: dict) -> dict:
    refuse_production_target(str(db_path))
    if settings.get("write_production_db") or settings.get("start_live_workflow"):
        raise SafetyError("live workflow start is disabled")
    php = PACKAGE_DIR / "engine" / "start_article_workflow.php"
    cmd = [
        "php",
        str(php),
        str(db_path),
        str(int(settings.get("workflow_template_id", 1))),
        str(int(settings.get("site_id", 1))),
        str(int(menu_id)),
        headline,
    ]
    proc = subprocess.run(cmd, capture_output=True, text=True, check=False)
    if proc.returncode != 0:
        raise RuntimeError(proc.stderr.strip() or proc.stdout.strip() or "workflow start failed")
    return json.loads(proc.stdout.strip().splitlines()[-1])


def slot_draft_locally(draft_row: dict, cluster: dict, settings: dict) -> dict:
    """Create unpublished article + image, then start template 1 locally."""
    if settings.get("publish_live") or settings.get("write_production_db") or settings.get("start_live_workflow"):
        raise SafetyError("live publish, production writes, and live workflow starts are disabled")
    cms = local_cms()
    payload = draft_row.get("cms_payload") or cms_payload(draft_row["draft"], settings)
    payload["menu"]["active"] = "D"
    payload["menu"]["display"] = "0"
    payload["menu"]["page_finished"] = "0"
    created = cms.create_unpublished_article(payload)
    image = choose_image(cluster, draft_row["draft"], settings)
    attached = cms.attach_image(created["menu_id"], image)
    started = start_workflow_locally(
        cms.db_path,
        created["menu_id"],
        draft_row["draft"].get("headline") or "",
        settings,
    )
    state = cms.article_state(created["menu_id"])
    workflow = cms.workflow_state(int(started["workflow_id"]))
    open_tasks = [task for task in workflow["tasks"] if task.get("status") == "offen"]
    if state["menu"]["active"] != "D" or str(state["menu"]["display"]) != "0":
        raise SafetyError("article was not left unpublished")
    if not state["images"] or not state["images"][0].get("assets_ID"):
        raise RuntimeError("article image was not attached")
    return {
        "menu_id": created["menu_id"],
        "active": state["menu"]["active"],
        "display": state["menu"]["display"],
        "image": attached,
        "image_placeholder": image["placeholder"],
        "image_source_url": image["source_url"],
        "image_generated": image.get("generated"),
        "image_rights": image.get("rights"),
        "workflow_id": started["workflow_id"],
        "workflow_status": workflow["workflow"]["status"],
        "subject_type": workflow["workflow"]["subject_type"],
        "subject_id": workflow["workflow"]["subject_id"],
        "open_task": open_tasks[0]["title"] if open_tasks else None,
        "open_task_group": open_tasks[0]["user_group_id"] if open_tasks else None,
        "published": False,
    }
