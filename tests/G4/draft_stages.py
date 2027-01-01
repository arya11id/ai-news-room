import json
import runpy
import tempfile
from pathlib import Path

root = Path(__file__).resolve().parents[2]
Stages = runpy.run_path(str(root / 'tools/g4/stages.py'))['Stages']
with tempfile.TemporaryDirectory() as directory:
    release = Path(directory) / 'release'
    release.symlink_to(root)
    Stages.__init__.__globals__['RELEASE'] = release
    jobs = release.parent / 'g4-runtime/jobs'
    jobs.mkdir(parents=True)
    job = 'a' * 32
    for n in (None, 1, 7, 20, 0, 21, True):
        manifest = {'run': job,'source':{'reference':{'summary':'Fixture'}}}
        if n is not None:
            manifest['slide_count'] = n
        (jobs / (job + '.json')).write_text(json.dumps(manifest))
        try:
            state = Stages(True, job)
        except ValueError:
            assert n is True or n in (0, 21)
            continue
        assert n is not True and n not in (0, 21)
        count = n or 5
        if n==7:
            data = dict(run=job,profile=state.profile,stage='news')
            state.prepare(data)
            state.finish('news',dict(shortlist=[1]))
            checkpoint = jobs / (job+'.resume')
            checkpoint.write_text(json.dumps(dict(profile=state.profile,stage='trend',prior=state.prior,rotation=2)))
            restarted = Stages(True, job)
            request = restarted.prepare(dict(data,stage='trend'))
            assert request['rotation']==2
            assert 'reference' not in request['source'] and 'reference' in restarted.article['source']
            assert request['schema']['properties']['coverage']=={'const':'unavailable'}
            assert request['schema']['properties']['source_signals']['maxItems']==0
            assert request['previous']=={'news':{'shortlist':[1]}} and not checkpoint.exists()
            try:
                Stages(True, job).prepare(dict(data,stage='trend'))
                raise AssertionError('replayed')
            except ValueError:
                pass
        assert len(state.layout['slides']) == state.patch['properties']['index']['maximum'] == count
        for stage in ('strategy', 'creative', 'humanize'):
            spec = state.schemas[stage]['properties']['slide_plan' if stage == 'strategy' else 'slides']
            assert spec['minItems'] == spec['maxItems'] == count
print('Hermes draft sizes OK')
