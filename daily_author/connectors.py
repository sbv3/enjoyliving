from __future__ import annotations

import json
import xml.etree.ElementTree as ET
from datetime import datetime, timezone
from email.utils import parsedate_to_datetime
from urllib.parse import urljoin

from daily_author.extract import pdf_text_stub, strip_html
from daily_author.urls import canonicalize


def _local(tag: str) -> str:
    return tag.rsplit("}", 1)[-1].lower()


def _child_text(node: ET.Element, names: set[str]) -> str:
    for child in list(node):
        if _local(child.tag) in names:
            text = "".join(child.itertext()).strip()
            if text:
                return text
            href = child.attrib.get("href") or child.attrib.get("{http://www.w3.org/1999/02/22-rdf-syntax-ns#}resource")
            if href:
                return href
    return ""


def _parse_date(value: str) -> str | None:
    raw = (value or "").strip()
    if not raw:
        return None
    try:
        return parsedate_to_datetime(raw).astimezone(timezone.utc).isoformat()
    except Exception:
        pass
    for fmt in ("%Y-%m-%dT%H:%M:%S%z", "%Y-%m-%dT%H:%M:%SZ", "%Y-%m-%d", "%Y-%m-%dT%H:%M:%S"):
        try:
            parsed = datetime.strptime(raw.replace("Z", "+0000") if fmt.endswith("%z") else raw, fmt)
            if parsed.tzinfo is None:
                parsed = parsed.replace(tzinfo=timezone.utc)
            return parsed.astimezone(timezone.utc).isoformat()
        except Exception:
            continue
    return None


def parse_feed(xml_text: str, source: dict) -> list[dict]:
    items: list[dict] = []
    try:
        root = ET.fromstring(xml_text)
    except ET.ParseError:
        return items
    nodes = [node for node in root.iter() if _local(node.tag) in {"item", "entry"}]
    for node in nodes:
        title = _child_text(node, {"title"})
        link = _child_text(node, {"link", "id"})
        if not link:
            for child in list(node):
                if _local(child.tag) == "link" and child.attrib.get("href"):
                    link = child.attrib["href"]
                    break
        summary = _child_text(node, {"description", "summary", "content", "encoded"})
        published = _parse_date(_child_text(node, {"pubdate", "published", "updated", "date"}))
        if not (title or link):
            continue
        items.append(
            {
                "source_id": source["id"],
                "source_name": source["name"],
                "kind": source["kind"],
                "beat": source.get("beat", "aktuell"),
                "role": source.get("role", "theme"),
                "authority": float(source.get("authority", 0.5)),
                "paywall": source.get("paywall", "open"),
                "language": source.get("language", "de"),
                "title": title,
                "url": canonicalize(link),
                "summary": strip_html(summary)["text"] if "<" in summary else summary,
                "published": published,
            }
        )
    return items


def parse_sitemap(xml_text: str, source: dict, base_url: str) -> list[dict]:
    items: list[dict] = []
    try:
        root = ET.fromstring(xml_text)
    except ET.ParseError:
        return items
    for node in root.iter():
        if _local(node.tag) != "url":
            continue
        loc = _child_text(node, {"loc"})
        lastmod = _parse_date(_child_text(node, {"lastmod"}))
        if not loc:
            continue
        items.append(
            {
                "source_id": source["id"],
                "source_name": source["name"],
                "kind": "sitemap",
                "beat": source.get("beat", "aktuell"),
                "role": source.get("role", "theme"),
                "authority": float(source.get("authority", 0.5)),
                "paywall": source.get("paywall", "open"),
                "language": source.get("language", "de"),
                "title": "",
                "url": canonicalize(urljoin(base_url, loc)),
                "summary": "",
                "published": lastmod,
            }
        )
    return items[:40]


def parse_api_payload(payload: str, source: dict) -> list[dict]:
    items: list[dict] = []
    try:
        data = json.loads(payload)
    except json.JSONDecodeError:
        return items
    path = source.get("items_path", "items")
    cursor = data
    for part in path.split("."):
        if isinstance(cursor, dict):
            cursor = cursor.get(part, [])
        else:
            cursor = []
    if not isinstance(cursor, list):
        return items
    for row in cursor:
        if not isinstance(row, dict):
            continue
        url = row.get(source.get("url_field", "url") or "url") or row.get("link") or ""
        title = row.get(source.get("title_field", "title") or "title") or ""
        items.append(
            {
                "source_id": source["id"],
                "source_name": source["name"],
                "kind": "api",
                "beat": source.get("beat", "aktuell"),
                "role": source.get("role", "theme"),
                "authority": float(source.get("authority", 0.5)),
                "paywall": source.get("paywall", "open"),
                "language": source.get("language", "de"),
                "title": title,
                "url": canonicalize(url),
                "summary": row.get("summary") or row.get("description") or "",
                "published": _parse_date(str(row.get("published") or row.get("date") or "")),
            }
        )
    return items


def discover_source(fetcher, source: dict) -> list[dict]:
    kind = source["kind"]
    body = fetcher.get_text(source["url"])
    if kind in {"rss", "atom", "press_wire"}:
        return parse_feed(body, source)
    if kind == "sitemap":
        return parse_sitemap(body, source, source["url"])
    if kind == "api":
        return parse_api_payload(body, source)
    return []


def enrich_item(fetcher, item: dict) -> dict:
    url = item.get("url") or ""
    if not url:
        return item
    try:
        data, content_type, final_url = fetcher.get(url)
    except Exception as exc:
        item["fetch_error"] = str(exc)
        item["text"] = item.get("summary") or item.get("title") or ""
        return item
    item["url"] = canonicalize(final_url or url)
    item["content_type"] = content_type
    lowered = content_type.lower()
    if "pdf" in lowered or url.lower().endswith(".pdf"):
        item["text"] = pdf_text_stub(data)
        item["media_kind"] = "pdf"
        item["needs_vision"] = True
        return item
    if lowered.startswith("image/"):
        item["text"] = item.get("summary") or item.get("title") or ""
        item["media_kind"] = "image"
        item["needs_vision"] = True
        item["image_bytes_len"] = len(data)
        return item
    html = data.decode("utf-8", "replace")
    extracted = strip_html(html)
    if extracted["canonical"]:
        item["url"] = canonicalize(extracted["canonical"])
    item["title"] = item.get("title") or extracted["title"]
    item["text"] = extracted["text"] or item.get("summary") or item.get("title") or ""
    # Keep discovered image URLs as metadata only. Do not download them unless
    # a later rights check records an explicit reuse license.
    item["images"] = [urljoin(item["url"], src) for src in extracted["images"] if src]
    item["media_kind"] = "html"
    item["needs_vision"] = False
    item["image_reuse_allowed"] = False
    if item.get("paywall") != "open" and len(item["text"]) < 280:
        item["paywalled_only"] = True
    return item
