import runpy
from pathlib import Path
from types import SimpleNamespace

probe = runpy.run_path(str(Path(__file__).resolve().parents[2]/'tools/g4/gateway.py'))['Probe']
state = SimpleNamespace(profile='fixture', article={'candidate':1,'source':{}}, run=None,
    brain={'policy':'','final_qa':''}, schemas={'final_qa':{}},layout={'slides':[]})
for count in (0,1,3,5,6,20,21):
    slides=[dict(index=i+1,title='Uji',body='Isi') for i in range(count)]
    data=dict(stage='final_qa',profile='fixture',copy=dict(slides=slides,caption='Uji',hashtags=[]))
    try:
        result=probe.studio(SimpleNamespace(),state,data)
        assert 1<=count<=20 and result['previous']['humanize']['slides']==slides
    except ValueError:
        assert count in (0,21)
print('Studio count OK')
