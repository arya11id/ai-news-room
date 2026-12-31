"""Offline single-use, profile and input-boundary tests for the Radar gateway."""
import json
from pathlib import Path
import runpy
import tempfile

repo = Path(__file__).resolve().parents[2]
Stages = runpy.run_path(str(repo/'tools/g4/stages.py'))['Stages']
with tempfile.TemporaryDirectory() as tmp:
    release = Path(tmp)/'release'
    (release/'tools').mkdir(parents=True)
    (release/'tools/g4').symlink_to(repo/'tools/g4')
    (release/'app').symlink_to(repo/'app')
    runtime = Path(tmp)/'g4-runtime'
    runtime.mkdir()
    Stages.__init__.__globals__['RELEASE'] = release
    source = dict(id=1,title='Judul uji',summary='Data uji')
    run = 'a'*32
    (runtime/'radar.json').write_text(json.dumps(dict(run=run,source=source)))
    state = Stages(True)
    request = dict(run=run,profile=state.profile,stage='news')

    def deny(s, data):
        try:
            s.prepare(data)
        except (ValueError, BlockingIOError):
            return
        raise RuntimeError('accepted invalid input')

    for change in [dict(stage='trend'),dict(stage='publishing'),dict(role='custom'),
                   dict(source='other'),dict(run='b'*32),dict(profile='mismatch')]:
        deny(state, request|change)
    assert state.prepare(request)['source']==source
    state.finish('news',dict(shortlist=[1],rationale='ok'))
    assert state.prepare(request|dict(stage='trend'))['source']==source
    deny(state,request)
    deny(Stages(True),request)
    assert 'source' not in Stages().prepare(request|dict(profile=Stages().profile))
    print('RADAR_BOUNDARY_OK')
    jobs=runtime/'jobs'
    jobs.mkdir()
    keys=['c'*32,'d'*32]
    profiles=[]
    for n,key in enumerate(keys):
        article=dict(run=key,candidate=n+1,source=source|dict(title='Test '+str(n),publisher='news.test'))
        (jobs/(key+'.json')).write_text(json.dumps(article))
        profiles.append(Stages(True,key))
    for i,s in enumerate(profiles):
        cmd=dict(stage='news',run=keys[i],profile=s.profile)
        deny(s,cmd|dict(profile=profiles[1-i].profile))
        deny(s,cmd|dict(run=keys[1-i]))
        assert s.prepare(cmd)['source']['title']=='Test '+str(i)
        deny(Stages(True,keys[i]),cmd)
    try:
        Stages(True,'../radar')
    except ValueError:
        print('ISOLATION_OK')
    else:
        raise AssertionError('invalid path accepted')
