from __future__ import annotations

from urllib.parse import urlsplit
from urllib.robotparser import RobotFileParser


class RobotsCache:
    def __init__(self, fetcher) -> None:
        self.fetcher = fetcher
        self._parsers: dict[str, RobotFileParser] = {}

    def allowed(self, url: str, user_agent: str) -> bool:
        parts = urlsplit(url)
        origin = f"{parts.scheme}://{parts.netloc}"
        parser = self._parsers.get(origin)
        if parser is None:
            parser = RobotFileParser()
            robots_url = origin + "/robots.txt"
            try:
                body = self.fetcher.get_text(robots_url, check_robots=False)
                parser.parse(body.splitlines())
            except Exception:
                parser.parse(["User-agent: *", "Allow: /"])
            self._parsers[origin] = parser
        try:
            return parser.can_fetch(user_agent, url)
        except Exception:
            return True
