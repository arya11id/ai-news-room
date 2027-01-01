"""Provider fallback regression tests with no network, credentials or operator data."""
import json
from pathlib import Path
import runpy
import sqlite3
import tempfile
import time

gw = runpy.run_path(str(Path(__file__).resolve().parents[2]/'tools/g4/gateway.py'))['complete'].__globals__
routes = gw['MODELS']
assert routes == ('groq/openai/gpt-oss-120b','gemini/gemini-3.1-flash-lite','openrouter/openrouter/free')
with tempfile.TemporaryDirectory() as tmp:
    db = Path(tmp)/'routes.sqlite'
    with sqlite3.connect(db) as c:
        c.executescript("""
        CREATE TABLE providerConnections(provider TEXT,isActive INTEGER,data TEXT);
        CREATE TABLE combos(name TEXT);
        CREATE TABLE usageHistory(provider,model,status,timestamp,promptTokens,completionTokens);
        """)
        for provider in ['groq','gemini','gemini','openrouter','other']:
            c.execute("INSERT INTO providerConnections VALUES(?,1,'{}')",(provider,))
        c.commit()
        assert tuple(gw['available_routes'](db))==routes
        c.execute("UPDATE providerConnections SET data=json_object('errorCode',429,'lastErrorAt',datetime('now')) WHERE provider='groq'")
        c.execute('INSERT INTO combos VALUES(?)',(routes[2],))
        c.commit()
        assert list(gw['available_routes'](db))==[routes[1]]
        c.execute("UPDATE providerConnections SET data=json_object('modelLock_gemini-3.1-flash-lite',datetime('now','+1 hour')) WHERE provider='gemini'")
        c.commit()
        assert not list(gw['available_routes'](db))
        c.execute("UPDATE providerConnections SET data='{}'")
        c.execute('DELETE FROM combos')
        c.commit()
        def simulate(statuses, expected, code=0, rotation=0):
            calls=[]
            meter={'rotation':rotation}
            def fake(payload, key, timeout):
                route=payload['model']
                assert 0<timeout<=24 and key is None
                assert ('reasoning_effort' in payload)==(route==routes[0])
                status=statuses[len(calls)]
                calls.append(route)
                if status=='timeout':
                    raise TimeoutError()
                if status in (200,'length'):
                    c.execute("INSERT INTO usageHistory VALUES(?,?,'ok',datetime('now','+0.1 seconds','subsec'),33,12)",route.split('/',1))
                    c.commit()
                    return 200,dict(usage=dict(completion_tokens=12),choices=[dict(finish_reason='stop' if status==200 else status)])
                return status,None
            gw['request_model']=fake
            try:
                gw['complete'](db,None,dict(max_tokens=1536),meter)
                assert code==0
            except SystemExit as exc:
                assert exc.code==code
            assert calls==list((routes[rotation:]+routes[:rotation])[:expected]) and meter['model']==calls[-1]
            if code==0:
                assert meter['usage']==dict(prompt_tokens=33,completion_tokens=12)
            c.execute('DELETE FROM usageHistory')
            c.commit()
        simulate([200],1)
        simulate([200],1,rotation=1)
        simulate([200],1,rotation=2)
        simulate([429,200],2)
        simulate([503,429,200],3)
        simulate(['timeout',200],2)
        simulate([429,429,429],3,75)
        simulate([401],1,42)
        simulate(['length'],1,43)
print('Free routes, cooldown, reconciliation, exhaustion and truncation OK')
