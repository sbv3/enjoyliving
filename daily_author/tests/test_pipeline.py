from __future__ import annotations

import json
import tempfile
import unittest
from pathlib import Path

from daily_author.cluster import cluster_items
from daily_author.cms import cms_payload
from daily_author.config_loader import load_settings
from daily_author.connectors import parse_feed
from daily_author.extract import strip_html
from daily_author.gate import draft_is_verbatim, evaluate_cluster
from daily_author.llm import DeepSeekRouter
from daily_author.safety import SafetyError, assert_dry_settings
from daily_author.schema import validate_draft
from daily_author.simhash import simhash64
from daily_author.store import StagingStore
from daily_author.urls import canonicalize
from daily_author.config_loader import load_sources
from daily_author.imagery import choose_image, licensed_reuse_allowed
from daily_author.slot_in import slot_draft_locally
from daily_author.writer import fallback_draft

FIXTURES = Path(__file__).resolve().parent / "fixtures"


class PipelineTests(unittest.TestCase):
    def test_canonicalize_strips_tracking_and_www(self) -> None:
        self.assertEqual(
            canonicalize("https://www.Example.org/vitamin-d-winter/?utm_source=rss&b=2&a=1"),
            "https://example.org/vitamin-d-winter?a=1&b=2",
        )

    def test_feed_and_cluster_dedup(self) -> None:
        source = {
            "id": "fixture",
            "name": "Fixture",
            "kind": "rss",
            "beat": "gesundheit",
            "authority": 0.9,
            "paywall": "open",
            "language": "de",
        }
        items = parse_feed((FIXTURES / "sample_rss.xml").read_text(encoding="utf-8"), source)
        self.assertEqual(len(items), 3)
        unique = {}
        for item in items:
            unique.setdefault(item["url"], item)
        self.assertEqual(len(unique), 2)
        clusters = cluster_items(list(unique.values()), max_distance=6)
        self.assertGreaterEqual(len(clusters), 2)

    def test_html_strips_boilerplate(self) -> None:
        extracted = strip_html((FIXTURES / "sample_article.html").read_text(encoding="utf-8"))
        self.assertIn("Vitamin-D-Werte", extracted["text"])
        self.assertNotIn("Impressum", extracted["text"])
        self.assertEqual(extracted["canonical"], "https://example.org/vitamin-d-winter")

    def test_verbatim_gate(self) -> None:
        source = "niedrige vitamin d werte in den wintermonaten häufiger vorkommen als im sommer fachleute raten den eigenen wert"
        copied = source + " " + source
        settings = load_settings()
        self.assertTrue(draft_is_verbatim(copied, source, settings))
        original = "Im Winter lohnt ein ruhiger Blick auf die eigenen Gewohnheiten und ein Gespräch in der Ordination."
        self.assertFalse(draft_is_verbatim(original, source, settings))

    def test_fallback_draft_matches_schema_and_cms_shape(self) -> None:
        cluster = {
            "id": "c001",
            "title": "Vitamin D im Winter",
            "beats": ["gesundheit"],
            "items": [
                {
                    "title": "Vitamin D im Winter",
                    "url": "https://example.org/vitamin-d-winter",
                    "source_name": "Fixture",
                    "text": "Eine Auswertung beschreibt niedrige Vitamin-D-Werte im Winter.",
                    "paywall": "open",
                }
            ],
        }
        evaluate_cluster(cluster, load_settings())
        draft = fallback_draft(cluster, {"banned_phrases": []})
        self.assertEqual(validate_draft(draft), [])
        payload = cms_payload(draft, load_settings())
        self.assertEqual(payload["menu"]["active"], "D")
        self.assertEqual(payload["menu"]["display"], "0")
        self.assertEqual(payload["menu"]["page_finished"], "0")
        self.assertEqual(payload["menu"]["parent_id"], 8029)
        self.assertNotIn("Eine Auswertung beschreibt niedrige Vitamin-D-Werte im Winter.", draft["body"])
        self.assertEqual(payload["elements"][0]["element_layout_id"], 1)
        self.assertEqual(payload["elements"][2]["element_layout_id"], 11)
        self.assertEqual(payload["elements"][2]["imgs"][0]["type"], "artikelbild")

    def test_router_and_safety(self) -> None:
        settings = load_settings()
        router = DeepSeekRouter(settings, token_cap=100)
        self.assertEqual(router.route("vision")["model"], "deepseek-flash")
        self.assertEqual(router.route("rank")["model"], "deepseek-v4-pro")
        self.assertTrue(router.route("rank")["thinking"])
        with self.assertRaises(SafetyError):
            assert_dry_settings({"publish_live": True, "write_production_db": False, "dry_run": True})

    def test_idempotent_store(self) -> None:
        with tempfile.TemporaryDirectory() as tmp:
            store = StagingStore(Path(tmp) / "staging.sqlite")
            store.start_run("2027-01-02")
            store.finish_run("2027-01-02", "completed", {"drafts": 2})
            existing = store.existing_run("2027-01-02")
            self.assertEqual(existing["status"], "completed")

    def test_local_slot_in_creates_unpublished_article_image_and_workflow(self) -> None:
        cluster = {
            "id": "c001",
            "title": "Vitamin D im Winter",
            "beats": ["gesundheit"],
            "items": [
                {
                    "title": "Vitamin D im Winter",
                    "url": "https://example.org/vitamin-d-winter",
                    "source_name": "Fixture",
                    "text": "Eine Auswertung beschreibt niedrige Vitamin-D-Werte im Winter.",
                    "paywall": "open",
                    "images": [],
                }
            ],
        }
        evaluate_cluster(cluster, load_settings())
        draft = fallback_draft(cluster, {"banned_phrases": []})
        settings = load_settings()
        row = {"draft": draft, "cms_payload": cms_payload(draft, settings)}
        result = slot_draft_locally(row, cluster, settings)
        self.assertEqual(result["active"], "D")
        self.assertEqual(result["display"], "0")
        self.assertFalse(result["published"])
        self.assertTrue(result["image"]["asset_id"])
        self.assertEqual(result["subject_type"], "menu")
        self.assertEqual(result["subject_id"], result["menu_id"])
        self.assertEqual(result["open_task"], "Akzeptanzentscheidung")
        self.assertEqual(result["open_task_group"], 8)
        self.assertEqual(result["workflow_status"], "offen")
        self.assertTrue(result["image_generated"])
        self.assertFalse(result["image_rights"]["downloaded_from_news_or_magazine_page"])
        self.assertEqual(result["image_rights"]["method"], "generated")

    def test_theme_sources_are_magazines_not_science_news(self) -> None:
        sources = load_sources()["sources"]
        ids = {row["id"] for row in sources}
        self.assertNotIn("orf-science-rss", ids)
        self.assertNotIn("orf-help-rss", ids)
        self.assertNotIn("who-news", ids)
        self.assertTrue(any(row.get("beat") == "schoenheit" for row in sources))
        self.assertTrue(any(row.get("beat") == "fitness" for row in sources))
        self.assertTrue(all(row.get("role") in {"theme", "facts"} for row in sources))

    def test_page_images_are_not_reused_without_license(self) -> None:
        cluster = {
            "id": "c001",
            "title": "Winterhaut pflegen",
            "beats": ["schoenheit"],
            "items": [
                {
                    "title": "Winterhaut pflegen",
                    "url": "https://example.org/winterhaut",
                    "images": ["https://example.org/photo.jpg"],
                    "image_reuse_allowed": False,
                }
            ],
        }
        self.assertFalse(licensed_reuse_allowed(cluster["items"][0]))
        image = choose_image(cluster, {"headline": "Winterhaut pflegen", "seo": {}}, load_settings())
        self.assertTrue(image["generated"])
        self.assertEqual(image["source_url"], "")
        self.assertFalse(image["rights"]["downloaded_from_news_or_magazine_page"])
        self.assertIn("generated", image["rights"]["license_or_generation"])

    def test_simhash_near_duplicates(self) -> None:
        long_a = (
            "Vitamin D im Winter Auswertung niedrige Werte in den Wintermonaten "
            "häufiger als im Sommer Fachleute raten zur ärztlichen Abklärung"
        )
        long_b = long_a + " heute in Österreich"
        c = simhash64("Reiseziele am Meer im Hochsommer mit Kindern und langen Strandtagen")
        a = simhash64(long_a)
        b = simhash64(long_b)
        self.assertLessEqual((a ^ b).bit_count(), 12)
        self.assertGreater((a ^ c).bit_count(), 8)


if __name__ == "__main__":
    unittest.main()
