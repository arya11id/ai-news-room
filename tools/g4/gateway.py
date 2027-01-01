"""Private G4 gateway. Only the server selects providers and models."""
import http.client
import json
import os
import re
from pathlib import Path
import socketserver
import sqlite3
import subprocess
import sys
import tempfile
import time
from http.server import BaseHTTPRequestHandler

ROOT = Path(__file__).resolve().parent
MODEL = "groq/openai/gpt-oss-120b"
MODELS = (MODEL, 'gemini/gemini-3.1-flash-lite', 'openrouter/openrouter/free')
SOCKET = ROOT / "probe.sock"
FIXTURE = json.dumps({"id": 1, "title": "Perpustakaan dibuka", "summary": "12 rak buku."})
SYSTEM = ('Role news-intelligence. Select the single synthetic article. Return only JSON '
          'with shortlist (array of integer article IDs) and rationale (one Indonesian sentence).')


def infer(system=SYSTEM, fixture=FIXTURE, *, news_only=True, role='news-intelligence', count=1, rotation=0):
    import runpy
    record = runpy.run_path(str(ROOT/'metrics.py'))['record']
    started = time.monotonic()
    meter = {'status': 'runtime', 'usage': None, 'model': None, 'rotation':rotation}
    try:
        _infer(system, fixture, news_only, meter)
        meter['status'] = 'ok'
    finally:
        record(role, started, meter['status'], meter['usage'], count, meter['model'])
        # Hermes may wrap transport exceptions. Signal quota only after metrics flush.
        if meter['status']=='limit' and not news_only:
            os._exit(75)
        if meter['status']=='invalid' and not news_only:
            os._exit(43)
        if meter['status']=='provider' and not news_only:
            os._exit(42)


def provider_status(status, db, started):
    if status == 429:
        return 'limit'
    # 9Router can wrap a Groq 429 in a proxy error. Only correlate a
    # fresh error for a single active Groq connection. Never read its body.
    if 500 <= status < 600:
        try:
            with sqlite3.connect(db.as_uri()+'?mode=ro', uri=True, timeout=.2) as conn:
                limited, = conn.execute("""
                    SELECT count(*) = 1 AND max(
                        CAST(json_extract(data,'$.errorCode') AS TEXT) = '429'
                        AND julianday(json_extract(data,'$.lastErrorAt'))
                            BETWEEN julianday(?, 'unixepoch') AND julianday('now'))
                    FROM providerConnections WHERE provider='groq' AND isActive=1
                """, (started,)).fetchone()
                if limited:
                    return 'limit'
        except sqlite3.Error:
            pass
    return 'provider'


def router_usage(db, started, usage, route=MODEL):
    """Use the recorded request, never assume a fixed adjustment."""
    if not isinstance(usage, dict) or type(usage.get('completion_tokens')) is not int:
        return None
    for delay in (0, .1, .3, .6):
        time.sleep(delay)
        try:
            with sqlite3.connect(db.as_uri()+'?mode=ro', uri=True, timeout=.2) as conn:
                rows = conn.execute("""SELECT promptTokens,completionTokens FROM usageHistory
                    WHERE provider=? AND model=? AND status='ok' AND completionTokens=?
                    AND julianday(timestamp) BETWEEN julianday(?, 'unixepoch') AND julianday('now')
                    LIMIT 2""", (*route.split('/',1), usage['completion_tokens'], started)).fetchall()
        except sqlite3.Error:
            return None
        if rows:
            if len(rows)==1:
                return dict(prompt_tokens=rows[0][0], completion_tokens=rows[0][1])
            return None
    return None


def available_routes(db):
    with sqlite3.connect(db.as_uri()+'?mode=ro', uri=True, timeout=.3) as conn:
        for route in MODELS:
            provider, model = route.split('/',1)
            if conn.execute('SELECT 1 FROM combos WHERE name=?', (route,)).fetchone():
                continue
            # Avoid a slow retry immediately after Groq returns 429.
            ready = conn.execute("""
                SELECT 1 FROM providerConnections WHERE provider=? AND isActive=1
                AND coalesce(julianday(json_extract(data,'$.rateLimitedUntil')),0)<=julianday('now')
                AND coalesce(julianday(json_extract(data,?)),0)<=julianday('now')
                AND NOT (provider='groq' AND coalesce(CAST(json_extract(data,'$.errorCode') AS TEXT),'')='429'
                    AND coalesce(julianday(json_extract(data,'$.lastErrorAt')),0)>julianday('now','-5 minutes'))
                LIMIT 1""",(provider,'$."modelLock_'+model+'"')).fetchone()
            if ready:
                yield route


def request_model(payload, key, timeout):
    client = http.client.HTTPConnection('127.0.0.1', 20128, timeout=timeout)
    try:
        client.request('POST', '/v1/chat/completions', json.dumps(payload),
                       {'Authorization': 'Bearer '+key, 'Content-Type': 'application/json'})
        response = client.getresponse()
        if response.status!=200:
            return response.status, None
        return 200, json.loads(response.read(131072))
    finally:
        client.close()


def complete(db, key, payload, meter):
    routes = list(available_routes(db))
    if routes:
        offset=meter.get('rotation',0)%len(routes)
        routes=routes[offset:]+routes[:offset]
    deadline = time.monotonic()+30
    for i,route in enumerate(routes):
        remaining=deadline-time.monotonic()
        if remaining<1:
            break
        args=dict(payload,model=route)
        if route==MODEL:
            args['reasoning_effort']='low'
        elif route=='openrouter/openrouter/free':
            # The free router can select a reasoning model with a shared output budget.
            args['max_tokens']=max(args['max_tokens'],3072)
        # Reserve time for the next provider within the gateway's 40-second limit.
        timeout=min(remaining,12 if i+1<len(routes) else 24)
        meter['model']=route
        started=time.time()
        try:
            status,data=request_model(args,key,timeout)
        except TimeoutError:
            continue
        if status==200:
            meter['status']='invalid'
            meter['usage']=router_usage(db,started,data.get('usage'),route)
            if data['choices'][0].get('finish_reason')=='length':
                raise SystemExit(43)
            return data
        if status not in (429,500,502,503,504) and not (
                route==MODEL and provider_status(status,db,started)=='limit'):
            meter['status']='provider'
            raise SystemExit(42)
    # Preserve the existing checkpoint signal for temporary unavailability.
    meter['status']='limit'
    raise SystemExit(75)


def _infer(system, fixture, news_only, meter):
    import httpx

    def guard(event, args):
        if event == 'socket.connect' and args[1] != ('127.0.0.1', 20128):
            raise PermissionError()

    sys.addaudithook(guard)
    from run_agent import AIAgent
    sent = False

    def transport(self, req):
        nonlocal sent
        body = json.loads(req.content)
        if (sent or str(req.url) != 'http://127.0.0.1:20128/v1/chat/completions'
                or req.method != 'POST' or body.get('tools') or body['model'] != MODEL
                or body['messages'][-1]['content'] != fixture):
            raise PermissionError()
        sent = True
        # Forward only the isolated task, never Hermes environment or history.
        count=len(json.loads(fixture).get('layout',[])) if not news_only else 5
        budget=max(1536,min(4608,512+count*200)) if 'content-creative' in system else 1536
        payload = dict(stream=False, max_tokens=budget,
                       response_format={'type': 'json_object'},
                       messages=[dict(role='system', content=system), dict(role='user', content=fixture)])
        db = ROOT / 'home/.9router/db/data.sqlite'
        with sqlite3.connect(db.as_uri()+'?mode=ro', uri=True) as conn:
            key, = conn.execute("""SELECT a.key FROM apiKeys a JOIN usageHistory h ON h.apiKey=a.key
                WHERE a.isActive=1 AND h.provider='groq' AND h.status='ok' AND h.model=?
                ORDER BY h.timestamp DESC LIMIT 1""", (MODEL.split('/', 1)[1],)).fetchone()
        data = complete(db,key,payload,meter)
        choice = data['choices'][0]
        if choice['finish_reason'] != 'stop' or choice['message'].get('tool_calls'):
            raise SystemExit(43)
        text = choice['message']['content']
        if isinstance(text,str):
            fenced=re.fullmatch(r'\s*'+'```'+r'(?:json)?\s*(\{.*\})\s*'+'```'+r'\s*',text,re.S|re.I)
            if fenced:
                text=choice['message']['content']=fenced[1]
        if body.get('stream'):
            events = ''
            for delta, reason in [({'role':'assistant','content':text}, None), ({}, 'stop')]:
                chunk = dict(id=data['id'], created=int(time.time()), model=MODEL,
                             object='chat.completion.chunk', choices=[dict(index=0,delta=delta,finish_reason=reason)])
                events += 'data: '+json.dumps(chunk)+'\n\n'
            return httpx.Response(200, content=events+'data: [DONE]\n\n',
                                  headers={'content-type':'text/event-stream'}, request=req)
        return httpx.Response(200, json=data, request=req)

    httpx.HTTPTransport.handle_request = transport
    agent = AIAgent(base_url='http://127.0.0.1:20128/v1', provider='custom',
                    api_mode='chat_completions', api_key='unused', model=MODEL,
                    enabled_toolsets=[], skip_context_files=True, skip_memory=True,
                    quiet_mode=True, max_iterations=1)
    agent.tools = []
    result = agent.run_conversation(user_message=fixture, system_message=system)
    if not sent:
        sys.exit(44)
    output = json.loads(result['final_response'])
    if news_only and (set(output) != {'shortlist','rationale'} or output['shortlist'] != [1]):
        sys.exit(45)
    print('ROUTE '+meter['model'], flush=True)
    print('RESULT '+json.dumps(output), flush=True)


class Probe(BaseHTTPRequestHandler):
    def reply(self, data):
        self.send_response(200)
        self.send_header('Content-Type','application/json')
        self.end_headers()
        self.wfile.write(json.dumps(data).encode())

    def resolve_job(self):
        match = re.fullmatch(r'/jobs/([a-f0-9]{32})/(health|stage|cancel|studio)',self.path)
        if not match:
            return True
        job, action = match.groups()
        try:
            if action=='studio' or action=='health':
                self.job = self.server.factory(True, job)
            else:
                if self.server.current is None or self.server.current.article['run']!=job:
                    if self.server.current and self.server.current.run and time.monotonic()-self.server.current.started<480:
                        return False
                    self.server.current = self.server.factory(True,job)
                self.job = self.server.current
        except (OSError,ValueError,KeyError):
            return False
        self.path='/radar/'+action
        return True

    def do_GET(self):
        if not self.resolve_job():
            return self.send_error(403)
        if hasattr(self,'job') and self.path=='/radar/health':
            return self.reply(dict(scope='editorial_review',model=MODEL,stages=7,profile=self.job.profile))
        if self.path == '/radar/health' and self.server.radar:
            return self.reply(dict(scope='editorial_review',model=MODEL,stages=7,profile=self.server.radar.profile))
        if self.path != '/health':
            return self.send_error(404)
        self.reply(dict(scope='synthetic_only', model=MODEL, stages=7, profile=self.server.stages.profile))

    def studio(self, state, data):
        if (not isinstance(data,dict) or set(data)!={'stage','profile','copy'}
                or data['profile']!=state.profile or not state.article['candidate']
                or state.run or data['stage'] not in ('creative','final_qa')):
            raise ValueError()
        stage, copy = data['stage'], data['copy']
        previous = {}
        if stage=='creative':
            if copy != []:
                raise ValueError()
        else:
            if (not isinstance(copy,dict) or set(copy)!={'slides','caption','hashtags'}
                    or not isinstance(copy['slides'],list) or not 1<=len(copy['slides'])<=20
                    or not isinstance(copy['caption'],str) or not isinstance(copy['hashtags'],list)
                    or not all(isinstance(t,str) for t in copy['hashtags'])):
                raise ValueError()
            for i, slide in enumerate(copy['slides'],1):
                if (not isinstance(slide,dict) or set(slide)!={'index','title','body'} or slide['index']!=i
                        or not all(isinstance(slide[k],str) for k in ('title','body'))):
                    raise ValueError()
            previous = {'humanize':copy}
        rules = (' Draf satu sumber untuk review manusia. Gunakan judul informatif. '
                 'Jangan menyebut unit terkait, peluncuran, harga atau fakta tambahan. '
                 'Catatan redaksi bersifat internal. Jangan mengatribusikan '
                 'keterbatasan verifikasi kepada detikNews. Jangan menyebut detikNews pada slide penutup.')
        if hasattr(self,'job'):
            rules=' Jangan mengatribusikan catatan verifikasi internal kepada sumber.'
        if stage=='final_qa':
            rules+=' Periksa semua slide revisi sesuai urutan yang diberikan. Jumlah slide boleh 1 sampai 20.'
        return dict(policy=state.brain['policy'],role='content-creative' if stage=='creative' else 'fact-editorial',
                    task=state.brain[stage]+rules,schema=state.schemas[stage],layout=state.layout['slides'],
                    source=state.article['source'],previous=previous)

    def stage(self):
        studio = self.path=='/radar/studio'
        state = self.server.radar if self.path.startswith('/radar/') else self.server.stages
        state = getattr(self,'job',state)
        if not state:
            return self.send_error(403)
        try:
            size = int(self.headers.get('Content-Length',0))
            if self.headers.get('Transfer-Encoding') or not 0<size<=(131072 if studio else 256):
                raise ValueError()
            data = json.loads(self.rfile.read(size))
            if self.path.endswith('/cancel'):
                if set(data)!={'run'} or not state.run or data['run']!=state.run:
                    raise ValueError()
                state.clear()
                return self.reply(dict(cancelled=True))
            request = self.studio(state,data) if studio else state.prepare(data)
        except BlockingIOError:
            return self.send_error(429)
        except (ValueError,TypeError,KeyError):
            return self.send_error(403)
        try:
            with tempfile.TemporaryDirectory(dir=ROOT) as home:
                run = subprocess.run([sys.executable,'-I','-B',str(ROOT/'synthetic.py')],cwd=home,
                    env=dict(HOME=home,HERMES_HOME=home,PATH='/usr/bin:/bin'),
                    input=json.dumps(request).encode(),stdout=subprocess.PIPE,stderr=subprocess.DEVNULL,
                    timeout=40,check=False)
            if run.returncode == 75 and (studio or hasattr(self,'job')):
                if not studio:
                    state.clear()
                return self.reply(dict(error='groq_quota',profile=state.profile,stage=data['stage']))
            if run.returncode in (42,43):
                if not studio:
                    state.clear()
                if run.returncode==42:
                    return self.send_error(403)
                return self.reply(dict(error='incomplete' if studio else 'invalid_response',
                                       profile=state.profile,stage=data['stage']))
            run.check_returncode()
            route, = [v[6:].decode() for v in run.stdout.splitlines() if v.startswith(b'ROUTE ')]
            if route not in MODELS:
                raise ValueError()
            line, = [v[7:] for v in run.stdout.splitlines() if v.startswith(b'RESULT ')]
            output = json.loads(line)
            if not studio:
                if data['stage']=='humanize' and isinstance(output,dict) and output.get('action')=='REVISE':
                    state.clear()
                    return self.reply(dict(error='qa_revise',profile=state.profile,stage=data['stage']))
                output = state.finish(data['stage'],output)
            self.reply(dict(stage=data['stage'],model=route,profile=state.profile,output=output))
        except Exception:
            if not studio:
                state.clear()
            self.send_error(502)

    timeout = 3

    def log_message(self, *args):
        pass

    def do_POST(self):
        if not self.resolve_job():
            return self.send_error(403)
        if self.path in ('/stage','/cancel','/radar/stage','/radar/cancel','/radar/studio'):
            return self.stage()
        if (self.path != '/probe/news' or self.headers.get('Content-Length') != '2'
                or self.headers.get('Transfer-Encoding') or self.rfile.read(2) != b'{}'):
            return self.send_error(403)
        if time.monotonic() < self.server.next_call:
            return self.send_error(429)
        self.server.next_call = time.monotonic()+60
        with tempfile.TemporaryDirectory(dir=ROOT) as home:
            try:
                run = subprocess.run([sys.executable,'-I','-B',__file__,'infer'], cwd=home,
                    env=dict(HOME=home,HERMES_HOME=home,PATH='/usr/bin:/bin'),
                    stdout=subprocess.PIPE, stderr=subprocess.DEVNULL, timeout=40)
            except subprocess.TimeoutExpired:
                return self.send_error(504)
        lines = [line[7:] for line in run.stdout.splitlines() if line.startswith(b'RESULT ')]
        if run.returncode or len(lines) != 1:
            return self.send_error(502)
        self.send_response(200)
        self.send_header('Content-Type','application/json')
        self.end_headers()
        self.wfile.write(lines[0])


if __name__ == '__main__':
    os.umask(0o077)
    if sys.argv[1:] == ['infer']:
        infer()
    else:
        if SOCKET.is_socket():
            SOCKET.unlink()
        with socketserver.UnixStreamServer(str(SOCKET), Probe) as server:
            import runpy
            stages = runpy.run_path(str(ROOT/'stages.py'))['Stages']
            server.factory = stages
            server.current = None
            server.stages = stages()
            server.radar = stages(True) if (ROOT/'radar.json').is_file() else None
            server.next_call = 0
            server.serve_forever()
