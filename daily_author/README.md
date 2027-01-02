# Daily article author

Dry-run pipeline that drafts German enjoyliving articles, creates each one as an unpublished CMS article with imagery, and starts the existing review workflow.

It does not publish to the live magazine, does not write the production database, does not start live workflow instances, and does not change production pages, `/vorschau/`, `/vorschau3/`, or liabgmocht.at.

## How articles sit in the CMS

An article is a `menu` page on site 1, placed by `menu_hierarchy`, with a public path in `googleurl`. Content is a stack of `element` rows: layout 1 Titel, 2 Einleitung, then a body layout such as 11 `Artikel_mit_infobox_links` (one `artikelbild` in `element_content_img` → `assets`), plus layout 4 Autor. Text is in `element_content_text`. New pages are created by `newmenu()` in the admin.

Each local draft is stored as `active=D`, `display=0`, `page_finished=0`.

## Review workflow

Review uses template **1**, `Artikelidetails`, on site 1. The engine is `Connections/workflow.php` from PR 3, not the older master-only `wf_mgt_*.php` screens. Local runs execute a copy at `daily_author/engine/workflow.php` against SQLite.

Start call: `wfl_start(1, 1, ..., 'menu', menu_id, headline)`. After start, the open task is `Akzeptanzentscheidung` for group 8 (`EL_Redakteur`). The engine does not publish the article.

## Run one dry day

```bash
cd /path/to/enjoyliving
python3 -m daily_author run --dry-day
python3 -m daily_author review --date YYYY-MM-DD
```

Output lands in `daily_author/var/YYYY-MM-DD/`, `daily_author/var/staging.sqlite`, `daily_author/var/local_cms.sqlite`, and `daily_author/var/cms_assets/`.

The job is idempotent for a given date. Re-run with `--force` to replace that day's staging.

## DeepSeek

Set `DEEPSEEK_API_KEY` (or the injected `deepseek_api_key`). The router uses:

- `deepseek-flash` for extraction, screenshots, charts, PDFs, and first drafts
- `deepseek-v4-pro` with thinking for topic ranking and synthesis

If no key is present, routing still runs and the fallback writer stages review drafts. A key is never invented.

## Sources

Edit `daily_author/config/sources.json`. The starter list is public RSS/press-wire feeds and still needs Bela's confirmation, including paywall rules and any paid wires.

## Tests

```bash
python3 -m unittest daily_author.tests.test_pipeline
```
