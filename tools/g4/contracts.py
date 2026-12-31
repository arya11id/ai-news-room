"""Generate the versioned contracts consumed by Laravel and the offline validator."""
import json
from pathlib import Path
root=Path(__file__).resolve().parents[2]/'app/Contracts/AgentOutputs'
def obj(**p):
    return dict(type='object',required=list(p),additionalProperties=False,properties=p)
def arr(item,low=0,high=64):
    return dict(type='array',items=item,minItems=low,maxItems=high)
def const(value):
    return {'const':value}
text=dict(type='string',minLength=1,maxLength=1200)
short=dict(text,maxLength=160)
num=dict(type='integer',minimum=1)
refs=arr(num,1,500)
slide=obj(index=dict(num,maximum=5),title=short,body=dict(text,maxLength=480))
draft=dict(slides=arr(slide,5,5),caption=text,hashtags=arr(short,0,10))
contracts={
 'news_analysis.v2':obj(shortlist=refs,rationale=text),
 'trend_brief.v1':obj(window_days=const(30),coverage={'enum':['partial','unavailable']},
    source_signals=arr(obj(url=dict(text,format='uri'),published_at=dict(text,format='date-time'),summary=text)),warnings=arr(text)),
 'fact_report.v2':obj(verdict={'enum':['PASS','REVISE','BLOCK']},claims=arr(obj(claim=text,evidence_id=num),1),risk_flags=arr(short)),
 'instagram_strategy.v1':obj(strategy_source={'enum':['internal','verified_adapter']},angle=text,
    hook_candidates=arr(obj(text=short,score={'type':'null'},score_method=const('not_available')),3,3),recommended_hook=short,slide_plan=arr(short,5,5)),
 'carousel_draft.v2':obj(**draft),
 'humanized_draft.v1':obj(**draft,substantive_change_detected={'type':'boolean'},diff_summary=arr(text)),
 'editorial_gate.v2':obj(verdict={'enum':['PASS','REVISE','BLOCK']},risk_flags=arr(short),reason=text),
 'publication_plan.v1':obj(recommendations=arr(text),publish=const(False)),
 'learning_recommendations.v1':obj(recommendations=arr(text),metrics_available=const(True)),
}
for name,schema in contracts.items():
    doc=obj(schema_version=const(name),id=short,correlation_id=dict(text,format='uuid'),event_time=dict(text,format='date-time'),
        content_revision=dict(type='integer',minimum=0),evidence_ids=refs,retry=const(0),output=schema)
    doc['$schema']='https://json-schema.org/draft/2020-12/schema'
    (root/(name+'.json')).write_text(json.dumps(doc,indent=2)+'\n')
