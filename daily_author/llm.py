from __future__ import annotations

import json
import os
import urllib.error
import urllib.request

from daily_author.safety import redact


class LLMError(RuntimeError):
    pass


def resolve_api_key() -> str | None:
    for name in ("DEEPSEEK_API_KEY", "deepseek_api_key"):
        value = os.environ.get(name)
        if value and value.strip():
            return value.strip()
    return None


def key_status() -> dict:
    key = resolve_api_key()
    return {
        "configured": bool(key),
        "env_names_checked": ["DEEPSEEK_API_KEY", "deepseek_api_key"],
        "length": len(key) if key else 0,
    }


class DeepSeekRouter:
    """Routes work to Flash (vision/extraction) or Pro/thinking (ranking, synthesis, edits)."""

    def __init__(self, settings: dict, token_cap: int) -> None:
        self.settings = settings
        self.token_cap = token_cap
        self.tokens_used = 0
        self.calls: list[dict] = []
        self.api_key = resolve_api_key()
        self.base_url = settings.get("deepseek_base_url", "https://api.deepseek.com").rstrip("/")
        self.models = settings.get("models", {"flash": "deepseek-flash", "pro": "deepseek-v4-pro"})

    @property
    def available(self) -> bool:
        return bool(self.api_key)

    def route(self, task: str) -> dict:
        if task in {"vision", "extract", "pdf", "chart", "screenshot"}:
            return {"model": self.models["flash"], "thinking": False, "task": task}
        if task in {"rank", "synthesize", "copy_edit"}:
            return {"model": self.models["pro"], "thinking": True, "task": task}
        if task in {"draft"}:
            return {"model": self.models["flash"], "thinking": False, "task": task}
        return {"model": self.models["flash"], "thinking": False, "task": task}

    def complete(
        self,
        task: str,
        messages: list[dict],
        *,
        json_mode: bool = False,
        max_tokens: int = 2500,
    ) -> str:
        if not self.api_key:
            raise LLMError("DeepSeek API key is not configured")
        if self.tokens_used >= self.token_cap:
            raise LLMError("token cap reached")
        choice = self.route(task)
        payload: dict = {
            "model": choice["model"],
            "messages": messages,
            "max_tokens": max_tokens,
            "thinking": {"type": "enabled" if choice["thinking"] else "disabled"},
        }
        if json_mode and not choice["thinking"]:
            payload["response_format"] = {"type": "json_object"}
        body = json.dumps(payload).encode("utf-8")
        req = urllib.request.Request(
            self.base_url + "/chat/completions",
            data=body,
            headers={
                "Content-Type": "application/json",
                "Authorization": f"Bearer {self.api_key}",
            },
            method="POST",
        )
        try:
            with urllib.request.urlopen(req, timeout=90) as response:
                raw = json.loads(response.read().decode("utf-8"))
        except urllib.error.HTTPError as exc:
            detail = exc.read().decode("utf-8", "replace")[:400]
            raise LLMError(f"DeepSeek HTTP {exc.code}: {redact(detail)}") from exc
        except Exception as exc:
            raise LLMError(f"DeepSeek request failed: {exc}") from exc
        usage = raw.get("usage") or {}
        used = int(usage.get("total_tokens") or 0)
        self.tokens_used += used
        self.calls.append(
            {
                "task": task,
                "model": choice["model"],
                "thinking": choice["thinking"],
                "tokens": used,
            }
        )
        try:
            message = raw["choices"][0]["message"]
            content = (message.get("content") or "").strip()
        except Exception as exc:
            raise LLMError("DeepSeek response missing content") from exc
        if not content:
            raise LLMError("DeepSeek returned empty content")
        return content
