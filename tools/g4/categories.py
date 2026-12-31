"""Dedicated Hermes profile. Execute in a disposable home with no tool or session history."""
import json
import os
import runpy
import sys
from pathlib import Path

ROOT = Path(__file__).resolve().parent
PROFILE = ROOT / 'home/.hermes/profiles/radar-kategori'

if __name__ == '__main__':
    titles = json.load(sys.stdin)
    if not isinstance(titles,list) or not 1 <= len(titles) <= 24 or not all(
            isinstance(t,str) and 1 <= len(t) <= 240 for t in titles):
        raise ValueError()
    # Snapshot only the agent instructions, never profile credentials or memory.
    session = Path(os.environ['HERMES_HOME'])/'radar-kategori'
    session.mkdir(mode=0o700)
    os.environ['HERMES_HOME'] = str(session)
    prompt = (PROFILE/'SOUL.md').read_text(encoding='utf-8')
    (session/'SOUL.md').write_text(prompt,encoding='utf-8')
    gateway = runpy.run_path(str(ROOT/'gateway.py'))
    gateway['infer'](prompt,json.dumps(dict(enumerate(titles,1)),ensure_ascii=False),news_only=False, role='radar-kategori', count=len(titles))
