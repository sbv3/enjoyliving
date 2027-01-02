from __future__ import annotations

import hashlib
import struct
import urllib.request
import zlib
from datetime import date

from daily_author.cms import slug_hint

ALLOWED_REUSE_LICENSES = {
    "cc0",
    "cc-by",
    "cc-by-sa",
    "public-domain",
    "pd",
    "explicit-permission",
}

BEAT_PALETTES = {
    "gesundheit": ((46, 92, 78), (214, 196, 164), (232, 122, 98)),
    "fitness": ((38, 72, 96), (232, 168, 92), (244, 236, 220)),
    "schoenheit": ((122, 74, 92), (232, 196, 186), (248, 236, 228)),
    "leben": ((62, 86, 74), (196, 176, 132), (236, 228, 210)),
    "ernaehrung": ((78, 96, 52), (214, 176, 96), (244, 236, 214)),
}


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


def _png_chunk(tag: bytes, data: bytes) -> bytes:
    return struct.pack(">I", len(data)) + tag + data + struct.pack(">I", zlib.crc32(tag + data) & 0xFFFFFFFF)


def encode_png(width: int, height: int, pixels: bytes) -> bytes:
    raw = bytearray()
    stride = width * 3
    for y in range(height):
        raw.append(0)
        start = y * stride
        raw.extend(pixels[start : start + stride])
    ihdr = struct.pack(">IIBBBBB", width, height, 8, 2, 0, 0, 0)
    return (
        b"\x89PNG\r\n\x1a\n"
        + _png_chunk(b"IHDR", ihdr)
        + _png_chunk(b"IDAT", zlib.compress(bytes(raw), 9))
        + _png_chunk(b"IEND", b"")
    )


def _mix(a: tuple[int, int, int], b: tuple[int, int, int], t: float) -> tuple[int, int, int]:
    t = 0.0 if t < 0 else 1.0 if t > 1 else t
    return (
        int(a[0] + (b[0] - a[0]) * t),
        int(a[1] + (b[1] - a[1]) * t),
        int(a[2] + (b[2] - a[2]) * t),
    )


def generate_illustration(draft: dict, cluster: dict | None = None, width: int = 1200, height: int = 675) -> bytes:
    """Create an original magazine illustration. No third-party photo is copied."""
    beat = ((cluster or {}).get("beats") or ["gesundheit"])[0]
    dark, mid, light = BEAT_PALETTES.get(beat, BEAT_PALETTES["gesundheit"])
    seed = hashlib.sha256((draft.get("headline") or "artikel").encode("utf-8")).digest()
    cx = 280 + seed[0] * 2
    cy = 180 + seed[1]
    radius = 90 + seed[2] % 70
    pixels = bytearray(width * height * 3)
    for y in range(height):
        vertical = y / max(height - 1, 1)
        for x in range(width):
            horizontal = x / max(width - 1, 1)
            color = _mix(light, mid, vertical * 0.85 + horizontal * 0.15)
            dx = x - cx
            dy = y - cy
            dist = (dx * dx + dy * dy) ** 0.5
            if dist < radius:
                color = _mix(dark, mid, dist / max(radius, 1))
            band = abs((x * 0.35 + y) - (height * 0.62 + seed[3]))
            if band < 18:
                color = _mix(color, dark, 0.35)
            if y > height * 0.78:
                color = _mix(color, dark, 0.25 + (y - height * 0.78) / height)
            idx = (y * width + x) * 3
            pixels[idx : idx + 3] = bytes(color)
    return encode_png(width, height, bytes(pixels))


def licensed_reuse_allowed(item: dict) -> bool:
    license_name = str(item.get("image_license") or "").strip().lower()
    return bool(item.get("image_reuse_allowed")) and license_name in ALLOWED_REUSE_LICENSES


def download_licensed_image(url: str, user_agent: str, timeout: float = 20) -> bytes | None:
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


def rights_note(
    *,
    filename: str,
    method: str,
    source: str,
    license_or_generation: str,
    reuse_reason: str,
    downloaded_from_page: bool,
) -> dict:
    return {
        "filename": filename,
        "method": method,
        "source": source,
        "license_or_generation": license_or_generation,
        "reuse_allowed_because": reuse_reason,
        "downloaded_from_news_or_magazine_page": downloaded_from_page,
    }


def choose_image(cluster: dict, draft: dict, settings: dict) -> dict:
    """Attach a copyright-safe article image.

    Default path: generate an original illustration.
    Copy a source image only when the item records an explicit reuse license.
    Never download a news or magazine photo just because it appears on the page.
    """
    user_agent = settings.get("user_agent", "EnjoyLivingDraftBot/0.1")
    data = None
    source_url = ""
    license_name = ""
    method = "generated"
    reuse_reason = (
        "Original illustration generated for this draft. No news or magazine photo was copied."
    )
    downloaded = False

    if settings.get("allow_licensed_image_reuse"):
        for item in cluster.get("items") or []:
            if not licensed_reuse_allowed(item):
                continue
            for url in item.get("images") or []:
                fetched = download_licensed_image(
                    url, user_agent, float(settings.get("request_timeout_sec", 20))
                )
                if fetched:
                    data = fetched
                    source_url = url
                    license_name = str(item.get("image_license") or "")
                    method = "licensed_reuse"
                    reuse_reason = (
                        f"Source terms explicitly allow reuse under {license_name}."
                    )
                    downloaded = True
                    break
            if data:
                break

    if not data:
        data = generate_illustration(draft, cluster)
        source_url = ""
        license_name = "generated original"
        method = "generated"
        downloaded = False

    width, height = jpeg_size(data)
    ext = ".png" if data[:8] == b"\x89PNG\r\n\x1a\n" else ".jpg"
    slug = slug_hint(draft.get("headline") or "artikel")
    digest = hashlib.sha256(data).hexdigest()[:8]
    filename = f"{date.today().isoformat()}-{slug[:40]}-{digest}{ext}"
    rights = rights_note(
        filename=filename,
        method=method,
        source=source_url or "enjoyliving daily author generator",
        license_or_generation=license_name or "generated original PNG illustration",
        reuse_reason=reuse_reason,
        downloaded_from_page=downloaded,
    )
    return {
        "bytes": data,
        "filename": filename,
        "width": width,
        "height": height,
        "alt_tag": draft.get("headline") or "Artikelbild",
        "keywords": (draft.get("seo") or {}).get("metatag_keywords") or "",
        "source_url": source_url,
        "sha256": hashlib.sha256(data).hexdigest(),
        "placeholder": False,
        "generated": method == "generated",
        "rights": rights,
    }
