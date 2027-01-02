from __future__ import annotations

import html
import re
from html.parser import HTMLParser

SKIP_TAGS = {
    "script",
    "style",
    "noscript",
    "svg",
    "iframe",
    "nav",
    "footer",
    "header",
    "form",
    "aside",
}
BLOCK_TAGS = {"p", "div", "br", "li", "h1", "h2", "h3", "h4", "tr", "section", "article"}


class _TextExtractor(HTMLParser):
    def __init__(self) -> None:
        super().__init__(convert_charrefs=True)
        self.parts: list[str] = []
        self.skip = 0
        self.title = ""
        self._in_title = False
        self.canonical = ""
        self.images: list[str] = []

    def handle_starttag(self, tag: str, attrs: list[tuple[str, str | None]]) -> None:
        tag = tag.lower()
        attr = {k.lower(): (v or "") for k, v in attrs}
        if tag in SKIP_TAGS:
            self.skip += 1
            return
        if self.skip:
            return
        if tag == "title":
            self._in_title = True
        if tag == "link" and "canonical" in attr.get("rel", "").lower():
            self.canonical = attr.get("href", "")
        if tag == "meta":
            prop = (attr.get("property") or attr.get("name") or "").lower()
            if prop == "og:url" and not self.canonical:
                self.canonical = attr.get("content", "")
            if prop in {"og:image", "twitter:image"}:
                image = attr.get("content", "")
                if image:
                    self.images.append(image)
        if tag == "img":
            src = attr.get("src") or attr.get("data-src") or ""
            if not src and attr.get("srcset"):
                srcset = attr.get("srcset")
                match = re.search(r"https?://[^\s]+", srcset)
                src = match.group(0).rstrip(",") if match else srcset.split(" ")[0]
            if src and not src.lower().endswith(".svg"):
                self.images.append(src)
        if tag in BLOCK_TAGS:
            self.parts.append("\n")

    def handle_endtag(self, tag: str) -> None:
        tag = tag.lower()
        if tag in SKIP_TAGS and self.skip:
            self.skip -= 1
            return
        if tag == "title":
            self._in_title = False
        if tag in BLOCK_TAGS:
            self.parts.append("\n")

    def handle_data(self, data: str) -> None:
        if self.skip:
            return
        if self._in_title:
            self.title += data
            return
        text = data.strip()
        if text:
            self.parts.append(text + " ")


BOILERPLATE_RE = re.compile(
    r"(cookie|newsletter|anzeige|werbung|alle rechte|impressum|datenschutz|"
    r"jetzt lesen|mehr zum thema|teilen sie|kommentar)",
    re.I,
)


def strip_html(raw: str) -> dict:
    parser = _TextExtractor()
    try:
        parser.feed(raw or "")
    except Exception:
        pass
    lines = []
    for line in "".join(parser.parts).splitlines():
        cleaned = re.sub(r"\s+", " ", html.unescape(line)).strip()
        if len(cleaned) < 40:
            continue
        if BOILERPLATE_RE.search(cleaned) and len(cleaned) < 120:
            continue
        lines.append(cleaned)
    # Drop repeated trailing boilerplate blocks.
    body = "\n\n".join(lines[:80])
    return {
        "title": re.sub(r"\s+", " ", parser.title).strip(),
        "canonical": parser.canonical.strip(),
        "text": body.strip(),
        "images": parser.images[:8],
    }


def pdf_text_stub(data: bytes) -> str:
    # Minimal literal-string extract; charts and scanned PDFs go to vision later.
    chunks = re.findall(rb"\((?:\\.|[^\\)]){4,}\)", data[:400000])
    texts = []
    for chunk in chunks[:400]:
        try:
            texts.append(chunk[1:-1].decode("latin1", "replace"))
        except Exception:
            continue
    return re.sub(r"\s+", " ", " ".join(texts)).strip()
