"""Private, best-effort metrics. Never persist model inputs, responses or exceptions."""
import json
import os
import time
from datetime import datetime, timezone
from pathlib import Path

ROOT = Path(__file__).resolve().parent / 'monitor'


def record(role, started, status, usage, count, route=None):
    try:
        now = datetime.now(timezone.utc)
        def tokens(key):
            n = usage.get(key) if isinstance(usage, dict) else None
            return n if type(n) is int and 0 <= n <= 10000000 else None
        row = [role, int(now.timestamp()), status, tokens('prompt_tokens'),
               tokens('completion_tokens'), int((time.monotonic()-started)*1000), count]
        if route:
            row.append(route.split('/',1)[0])
        ROOT.mkdir(mode=0o700, exist_ok=True)
        path = ROOT / (now.date().isoformat()+'.jsonl')
        fd = os.open(path, os.O_APPEND | os.O_CREAT | os.O_WRONLY | os.O_NOFOLLOW, 0o600)
        try:
            os.write(fd, (json.dumps(row)+'\n').encode())
        finally:
            os.close(fd)
        for old in ROOT.glob('????-??-??.jsonl'):
            if now.timestamp()-old.stat().st_mtime > 8*86400:
                old.unlink()
    except Exception:
        pass
