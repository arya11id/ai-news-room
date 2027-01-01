"""Build a constrained editorial plan using only corroborated sentences."""
import json
from pathlib import Path
import runpy
import subprocess
import sys
import tempfile

root = Path(__file__).resolve().parents[3] / 'g4-runtime'
data = json.load(sys.stdin)
state = runpy.run_path(str(root / 'stages.py'))['Stages'](True, data['job'])
facts = data['facts']
if state.profile != data['profile'] or not isinstance(facts, list) or not 1 <= len(facts) <= 20:
    raise ValueError()
if not all(isinstance(t, str) and 0 < len(t) <= 220 for t in facts):
    raise ValueError()
index = dict(type='integer',minimum=1,maximum=len(facts))
slide = dict(type='object', additionalProperties=False, required=['fact','title'],
             properties=dict(fact=index,title=dict(type='string',minLength=3,maxLength=60)))
schema = dict(type='object',additionalProperties=False, required=['slides','caption'],
              properties=dict(slides=dict(type='array',minItems=len(facts),maxItems=len(facts),items=slide),
                              caption=dict(type='array',minItems=1,maxItems=min(3,len(facts)),uniqueItems=True,items=index)))
task = ('Revisi carousel hanya dari source.facts. Susun semua fakta satu kali dari yang terpenting. '
        'Nomor fact mulai dari 1. Untuk fakta nomor N salin persis satu judul dari daftar '
        'source.headlines nomor N. Utamakan judul paling spesifik yang menyebut lokasi, angka dan dampak. '
        'Jangan tambahkan informasi. Pilih urutan nomor fakta untuk caption singkat. '
        'Sistem akan menyalin teks fakta, memberi atribusi dan menambahkan catatan verifikasi.')
request = dict(policy=state.brain['policy'],role='content-creative',task=task,source=dict(facts=facts,headlines=data['headlines']),
               previous={},layout=['fact']*len(facts),schema=schema)
with tempfile.TemporaryDirectory(dir=root) as home:
    result = subprocess.run([sys.executable,'-I','-B',str(root/'synthetic.py')],cwd=home,
        env=dict(HOME=home,HERMES_HOME=home,PATH='/usr/bin:/bin'),timeout=40,
        input=json.dumps(request).encode(),stdout=subprocess.PIPE,stderr=subprocess.DEVNULL)
    if result.returncode:
        sys.exit(result.returncode)
    line, = [v[7:] for v in result.stdout.splitlines() if v.startswith(b'RESULT ')]
    print(json.dumps(json.loads(line)))
