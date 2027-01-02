from __future__ import annotations

import time
import urllib.error
import urllib.request
from collections import defaultdict
from urllib.parse import urlsplit

class FetchError(RuntimeError):
    pass


class PoliteFetcher:
    def __init__(self, settings: dict) -> None:
        self.settings = settings
        self.user_agent = settings["user_agent"]
        self.timeout = float(settings.get("request_timeout_sec", 20))
        self.interval = float(settings.get("per_host_interval_sec", 1.5))
        self.max_retries = int(settings.get("max_retries", 3))
        self._last_hit: dict[str, float] = defaultdict(float)
        self.fetches = 0
        self.robots = None

    def attach_robots(self, robots) -> None:
        self.robots = robots

    def _wait(self, host: str) -> None:
        elapsed = time.time() - self._last_hit[host]
        if elapsed < self.interval:
            time.sleep(self.interval - elapsed)

    def get(self, url: str, check_robots: bool = True) -> tuple[bytes, str, str]:
        if self.fetches >= int(self.settings.get("fetch_cap", 80)):
            raise FetchError("fetch cap reached")
        parts = urlsplit(url)
        if parts.scheme not in {"http", "https"}:
            raise FetchError(f"unsupported URL scheme: {url}")
        if check_robots and self.robots is not None:
            if not self.robots.allowed(url, self.user_agent):
                raise FetchError(f"robots.txt disallows {url}")
        host = parts.netloc.lower()
        last_error: Exception | None = None
        for attempt in range(self.max_retries):
            self._wait(host)
            req = urllib.request.Request(url, headers={"User-Agent": self.user_agent, "Accept": "*/*"})
            try:
                with urllib.request.urlopen(req, timeout=self.timeout) as response:
                    data = response.read(2_500_000)
                    content_type = response.getheader("Content-Type") or ""
                    final_url = response.geturl() or url
                    self._last_hit[host] = time.time()
                    self.fetches += 1
                    return data, content_type, final_url
            except urllib.error.HTTPError as exc:
                last_error = exc
                self._last_hit[host] = time.time()
                if exc.code in {404, 410, 451}:
                    break
                time.sleep(0.6 * (attempt + 1))
            except Exception as exc:
                last_error = exc
                self._last_hit[host] = time.time()
                time.sleep(0.6 * (attempt + 1))
        raise FetchError(f"fetch failed for {url}: {last_error}")

    def get_text(self, url: str, check_robots: bool = True) -> str:
        data, content_type, _final = self.get(url, check_robots=check_robots)
        charset = "utf-8"
        if "charset=" in content_type.lower():
            charset = content_type.lower().split("charset=", 1)[1].split(";")[0].strip() or "utf-8"
        return data.decode(charset, "replace")

    def get_article(self, url: str) -> tuple[bytes, str, str]:
        # Discovery may read public pages. Writing back to the magazine is refused elsewhere.
        return self.get(url, check_robots=True)
