from __future__ import annotations

from datetime import date


def slug_hint(headline: str) -> str:
    table = str.maketrans(
        {
            "ä": "ae",
            "ö": "oe",
            "ü": "ue",
            "Ä": "ae",
            "Ö": "oe",
            "Ü": "ue",
            "ß": "ss",
            " ": "-",
        }
    )
    raw = headline.translate(table).lower()
    cleaned = "".join(ch if ch.isalnum() or ch == "-" else "" for ch in raw)
    while "--" in cleaned:
        cleaned = cleaned.replace("--", "-")
    return cleaned.strip("-")[:80] or "artikel"


def cms_payload(draft: dict, settings: dict, parent_id: int | None = None) -> dict:
    """Shape a draft like a CMS page. IDs stay empty until a later unpublished slot-in."""
    if parent_id is None:
        parent_id = settings.get("intern_parent_id")
    headline = draft["headline"]
    deck = draft["deck"]
    body = draft["body"]
    seo = draft.get("seo") or {}
    cms = draft.get("cms") or {}
    attribution = draft.get("attribution") or []
    source_line = "; ".join(
        f"{row.get('publisher') or ''} {row.get('url') or ''}".strip() for row in attribution
    )
    today = date.today().isoformat()
    pagetype = cms.get("pagetype") or settings.get("default_pagetype")
    return {
        "slot_in": "later_unpublished_only",
        "menu": {
            "description": headline,
            "pagetype": pagetype,
            "search_type": cms.get("search_type") or settings.get("default_search_type"),
            "parent_id": parent_id,
            "master_site_id": settings.get("site_id", 1),
            "display": "0",
            "active": "D",
            "page_finished": "0",
            "active_startdate": today,
            "metatag_title": seo.get("metatag_title") or headline,
            "metatag_keywords": seo.get("metatag_keywords") or "",
            "metatag_description": seo.get("metatag_description") or deck,
        },
        "menu_hierarchy": {
            "parent_id": parent_id,
            "site_id": settings.get("site_id", 1),
            "display": "0",
            "active": "D",
        },
        "googleurl_hint": "/" + (seo.get("slug_hint") or slug_hint(headline)) + ".html",
        "elements": [
            {
                "element_layout_id": 1,
                "description": "Titel",
                "sort": 10,
                "texts": [{"style_tag": "titel", "editor": "TXT", "sort": 10, "text": headline}],
            },
            {
                "element_layout_id": 2,
                "description": "Einleitung",
                "sort": 20,
                "texts": [{"style_tag": "einleitung", "editor": "TXT", "sort": 10, "text": deck}],
            },
            {
                "element_layout_id": 11,
                "description": "Artikel_mit_infobox_links",
                "sort": 30,
                "texts": [
                    {"style_tag": "infobox", "editor": "FCK", "sort": 10, "text": cms.get("infobox") or deck},
                    {
                        "style_tag": "artikeltext",
                        "editor": "TXT",
                        "sort": 20,
                        "text": cms.get("webtipps") or "",
                    },
                    {"style_tag": "artikeltext", "editor": "FCK", "sort": 30, "text": body},
                    {"style_tag": "infoboxzwischenheads", "editor": "TXT", "sort": 40, "text": ""},
                ],
                "imgs": [{"type": "artikelbild", "sort": 10, "assets_ID": None}],
            },
            {
                "element_layout_id": 4,
                "description": "Autor",
                "sort": 40,
                "texts": [
                    {"style_tag": "artikelbeschriftung", "editor": "TXT", "sort": 10, "text": source_line or "Redaktion"},
                    {"style_tag": "artikelbeschriftung", "editor": "TXT", "sort": 20, "text": "Quelle: "},
                ],
            },
        ],
        "notes": [
            "Do not insert this payload into production from this dry run.",
            "Local slot-in creates the article with active=D and display=0, attaches an artikelbild asset, then starts workflow template 1.",
            "Unpublished INTERN parent is menu 8029. Keep active D, display 0, page_finished 0.",
            "Do not download news or magazine photos. Attach a generated image or an explicitly licensed reuse, with a rights note.",
        ],
    }
