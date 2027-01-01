import runpy
import sqlite3
import tempfile
import time
import subprocess
import sys
from pathlib import Path

status = runpy.run_path(str(Path(__file__).resolve().parents[2]/'tools/g4/gateway.py'))['provider_status']
with tempfile.TemporaryDirectory() as tmp:
    db = Path(tmp)/'fixture.sqlite'
    start = time.time() - 2
    assert status(429, db, start) == 'limit'
    assert status(502, db, start) == 'provider'
    with sqlite3.connect(db) as c:
        c.execute('CREATE TABLE providerConnections(provider TEXT,isActive INTEGER,data TEXT)')
        c.execute("""INSERT INTO providerConnections VALUES('groq',1,
            json_object('errorCode',429,'lastErrorAt',datetime('now')))""")
        c.commit()
        assert status(503, db, start) == 'limit'
        assert status(401, db, start) == 'provider'
        assert status(503, db, time.time()+1) == 'provider'
        c.execute('INSERT INTO providerConnections SELECT * FROM providerConnections')
        c.commit()
        assert status(503, db, start) == 'provider'
print('6 checks passed')
usage = runpy.run_path(str(Path(__file__).resolve().parents[2]/'tools/g4/gateway.py'))['router_usage']
with tempfile.TemporaryDirectory() as tmp:
    db = Path(tmp)/'usage.sqlite'
    with sqlite3.connect(db) as c:
        c.execute('CREATE TABLE usageHistory(provider,model,status,timestamp,promptTokens,completionTokens)')
        c.execute("INSERT INTO usageHistory VALUES('groq','openai/gpt-oss-120b','ok',datetime('now'),454,132)")
        c.commit()
        response = dict(prompt_tokens=2454,completion_tokens=132)
        assert usage(db,time.time()-5,response)==dict(prompt_tokens=454,completion_tokens=132)
        c.execute('INSERT INTO usageHistory SELECT * FROM usageHistory')
        c.commit()
        assert usage(db,time.time()-5,response) is None
print('usage reconciliation OK')

# Transport wrappers can convert SystemExit into another exception.
probe = subprocess.run([sys.executable, '-I', '-B', '-c', """
import runpy, sys
infer = runpy.run_path(sys.argv[1])['infer']
def fail(system, fixture, news_only, meter):
    meter['status']='limit'
    raise RuntimeError()
infer.__globals__['_infer']=fail
runpy.run_path=lambda *_: {'record':lambda *args:None}
infer(news_only=False)
""", str(Path(__file__).resolve().parents[2]/'tools/g4/gateway.py')])
assert probe.returncode == 75
print('quota signal OK')
