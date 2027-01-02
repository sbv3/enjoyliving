from __future__ import annotations

import hashlib
import struct
import urllib.request
from datetime import date

from daily_author.cms import slug_hint

# 1x1 JPEG used only when no source image can be fetched.
MINI_JPEG = bytes.fromhex(
    "ffd8ffe000104a46494600010100000100010000"
    "ffdb00430001010101010101010101010101010101010101010101010101010101010101010101010101010101010101010101010101010101010101010101"
    "ffdb00430101010101010101010101010101010101010101010101010101010101010101010101010101010101010101010101010101010101010101010101"
    "ffc0000b080001000101011100"
    "ffc40014000100000000000000000000000000000000"
    "ffc40014100100000000000000000000000000000000"
    "ffda0008010100003f00d2cf20ffd9"
)


def jpeg_size(data: bytes) -> tuple[int, int]:
    if data[:8] == b"\x89PNG\r\n\x1a\n" and len(data) >= 24:
        width, height = struct.unpack(">II", data[16:24])
        return int(width), int(height)
    if data[:2] != b"\xff\xd8":
        return 0, 0
    i = 2
    while i < len(data) - 8:
        if data[i] != 0xFF:
            i += 1
            continue
        marker = data[i + 1]
        if marker in {0xC0, 0xC1, 0xC2}:
            height, width = struct.unpack(">HH", data[i + 5 : i + 9])
            return int(width), int(height)
        if marker == 0xD9:
            break
        length = struct.unpack(">H", data[i + 2 : i + 4])[0]
        i += 2 + length
    return 0, 0


def download_image(url: str, user_agent: str, timeout: float = 20) -> bytes | None:
    if not url or not url.startswith("http"):
        return None
    req = urllib.request.Request(url, headers={"User-Agent": user_agent})
    try:
        with urllib.request.urlopen(req, timeout=timeout) as response:
            data = response.read(4_000_000)
            ctype = (response.getheader("Content-Type") or "").lower()
    except Exception:
        return None
    if not data:
        return None
    if data[:3] == b"\xff\xd8\xff" or data[:8] == b"\x89PNG\r\n\x1a\n" or "image/" in ctype:
        return data
    return None


def choose_image(cluster: dict, draft: dict, settings: dict) -> dict:
    user_agent = settings.get("user_agent", "EnjoyLivingDraftBot/0.1")
    candidates = []
    for item in cluster.get("items") or []:
        candidates.extend(item.get("images") or [])
    data = None
    source_url = ""
    for url in candidates:
        data = download_image(url, user_agent, float(settings.get("request_timeout_sec", 20)))
        if data:
            source_url = url
            break
    if not data:
        data = MINI_JPEG
        source_url = ""
    width, height = jpeg_size(data)
    ext = ".png" if data[:8] == b"\x89PNG\r\n\x1a\n" else ".jpg"
    slug = slug_hint(draft.get("headline") or "artikel")
    digest = hashlib.sha256(data).hexdigest()[:8]
    filename = f"{date.today().isoformat()}-{slug[:40]}-{digest}{ext}"
    return {
        "bytes": data,
        "filename": filename,
        "width": width,
        "height": height,
        "alt_tag": draft.get("headline") or "Artikelbild",
        "keywords": (draft.get("seo") or {}).get("metatag_keywords") or "",
        "source_url": source_url,
        "sha256": hashlib.sha256(data).hexdigest(),
        "placeholder": not bool(source_url),
    }
