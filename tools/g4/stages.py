"""One ordered, bounded synthetic G4 run. Caller supplies no model or article data."""
import hashlib
import json
import re
import time
from pathlib import Path

RELEASE = Path(__file__).resolve().parent.parent / 'release'
STAGES = {
    'news': ('news-intelligence','news_analysis.v2'),
    'trend': ('trend-research','trend_brief.v1'),
    'preflight': ('fact-editorial','fact_report.v2'),
    'strategy': ('instagram-strategist','instagram_strategy.v1'),
    'creative': ('content-creative','carousel_draft.v2'),
    'humanize': ('humanizer-id','humanized_draft.v1'),
    'final_qa': ('fact-editorial','editorial_gate.v2'),
}
PATCH = dict(type='object', additionalProperties=False, required=['action','index','body','reason'],
             properties=dict(action={'enum':['KEEP','EDIT','REVISE']},
                             index=dict(type='integer',minimum=1,maximum=5),
                             body=dict(type='string',maxLength=480),
                             reason=dict(type='string',minLength=1,maxLength=160)))


class Stages:
    def __init__(self, radar=False, job=None):
        self.radar = radar
        self.started = -1000
        self.run = None
        self.prior = {}
        names = ('production.json','master.json') if radar else ('brain.json','editorial.json')
        if job is not None:
            if not radar or not re.fullmatch('[0-9a-f]{32}',job):
                raise ValueError()
            names = ('radar-brain.json','radar-master.json')
        files = [(RELEASE/'tools/g4'/name).read_bytes() for name in names]
        self.brain, self.layout = map(json.loads, files)
        if any(x['scope'] != ('editorial_review' if radar else 'synthetic_only') for x in (self.brain,self.layout)):
            raise ValueError()
        if radar:
            self.manifest = RELEASE.parent/'g4-runtime/radar.json'
            if job:
                self.manifest = self.manifest.parent/'jobs'/(job+'.json')
            files.append(self.manifest.read_bytes())
            self.article = json.loads(files[-1])
            if job and self.article['run']!=job:
                raise ValueError()
        self.profile = hashlib.sha256(b''.join(files)).hexdigest()
        self.schemas = {stage:json.loads((RELEASE/'app/Contracts/AgentOutputs'/(schema+'.json')).read_bytes())
                        ['properties']['output'] for stage, (_,schema) in STAGES.items()}
        self.count = self.article.get('slide_count',5) if job else 5
        if type(self.count) is not int or not 1<=self.count<=20:
            raise ValueError()
        n=self.count
        self.patch=dict(PATCH, properties=dict(PATCH['properties'],index=dict(type='integer',minimum=1,maximum=n)))
        if n!=5:
            self.layout['slides']=['Inti berita'] + [f'Rincian {i}' for i in range(2,n)] + (['Catatan redaksi'] if n>1 else [])
            for stage in ('strategy','creative','humanize'):
                field='slide_plan' if stage=='strategy' else 'slides'
                spec=self.schemas[stage]['properties'][field]
                spec['minItems']=spec['maxItems']=n
                if field=='slides':
                    spec['items']['properties']['index']['maximum']=n
                self.brain[stage]=self.brain[stage].replace('lima slide',f'{n} slide').replace('index 1 sampai 5',f'index 1 sampai {n}')
            if n==1:
                self.brain['creative']=self.brain['creative'].replace('Slide terakhir khusus catatan redaksi internal, bukan pernyataan sumber.', 'Satu slide memuat inti berita dan atribusi. Catatan verifikasi cukup di caption.')
            self.brain['creative']+=' Jangan mengulang atau mengarang fakta untuk memenuhi panjang draf.'

    def prepare(self, data):
        if not isinstance(data,dict) or set(data) != {'run','stage','profile'} or data['profile'] != self.profile:
            raise ValueError()
        run, stage = data['run'], data['stage']
        if not re.fullmatch('[0-9a-f]{32}',run) or stage not in STAGES:
            raise ValueError()
        now = time.monotonic()
        checkpoint = self.manifest.with_suffix('.resume') if self.radar and hasattr(self,'manifest') else None
        rotation = 0
        if checkpoint and checkpoint.is_file() and not self.run:
            saved = json.loads(checkpoint.read_bytes())
            rotation = saved.get('rotation',0)
            if type(rotation) is not int or not 0 <= rotation <= 2:
                raise ValueError()
            if (saved['profile']!=self.profile or self.article['run']!=run or saved['stage']!=stage
                    or list(saved['prior'])!=list(STAGES)[:list(STAGES).index(stage)]
                    or not self.manifest.with_suffix('.used').is_file()):
                raise ValueError()
            checkpoint.unlink()
            self.run, self.started, self.prior = run, now, saved['prior']
        elif stage == 'news':
            if now-self.started < 60 or (self.run and now-self.started < 480):
                raise BlockingIOError()
            if self.radar:
                if self.article['run'] != run:
                    raise ValueError()
                try:
                    self.manifest.with_suffix('.used').touch(mode=0o600,exist_ok=False)
                except FileExistsError:
                    raise ValueError()
            self.run, self.started, self.prior = run, now, {}
        if run != self.run or now-self.started >= 480 or stage != list(STAGES)[len(self.prior)]:
            raise ValueError()
        prior = {'creative':self.prior['creative']} if stage=='humanize' else self.prior
        extra = {'source':self.article['source']} if self.radar else {}
        schema = self.patch if stage=='humanize' else self.schemas[stage]
        task = self.brain[stage]
        if self.radar and stage=='trend':
            # A comparison article is evidence for fact checking, not a trend feed.
            extra['source'] = {k:v for k,v in extra['source'].items() if k!='reference'}
            schema = json.loads(json.dumps(schema))
            schema['properties']['coverage'] = {'const':'unavailable'}
            schema['properties']['source_signals']['maxItems'] = 0
            task += ' Tidak ada data tren eksternal. Artikel RSS bukan sinyal tren. Gunakan source_signals: [].'
        return dict(**extra,rotation=rotation,policy=self.brain['policy'],role=STAGES[stage][0],task=task,
                    schema=schema,
                    layout=self.layout['slides'],previous=prior)

    def finish(self, stage, out):
        if not isinstance(out,dict):
            raise ValueError()
        if stage=='humanize':
            if (set(out) != set(PATCH['required']) or type(out['index']) is not int
                    or not 1<=out['index']<=self.count or out['action'] not in ('KEEP','EDIT')
                    or not isinstance(out['reason'],str) or not out['reason'].strip()
                    or len(out['reason'])>160 or not isinstance(out['body'],str)
                    or (out['action']=='KEEP') != (out['body']=='')):
                raise ValueError()
            patch = out
            out = json.loads(json.dumps(self.prior['creative']))
            edit = patch['action']=='EDIT'
            if edit:
                out['slides'][patch['index']-1]['body']=patch['body']
            out.update(substantive_change_detected=False,diff_summary=[patch['reason']] if edit else [])
        self.prior[stage] = out
        if stage=='final_qa' or out.get('risk_flags') or out.get('verdict','PASS')!='PASS':
            self.clear()
        return out

    def clear(self):
        self.run, self.prior = None, {}
