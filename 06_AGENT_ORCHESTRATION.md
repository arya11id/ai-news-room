# Five-Agent Operating Model — Hermes, 9Router, Laya & Humanizer ID

## Role catalog (5 only)

| Role ID | Input | Responsibility | Output contract |
|---|---|---|---|
| `news-intelligence` | candidates, trend signals, source catalog | adaptive discovery strategy, cluster semantics, relevance/timing/novelty/emotion/shareability scoring | `news_analysis.v1` |
| `fact-editorial` | normalized articles, evidence, draft slides | verify claims and sources; detect unsupported/sensitive claims; QA final content | `fact_report.v1`, `editorial_gate.v1` |
| `content-creative` | approved topic, evidence, brand/template snapshot | create hook, 5 slides, captions, hashtags, visual guidance; Humanizer ID | `carousel_draft.v1` |
| `publishing` | final revision, platform metadata, analytics | recommend schedule/copy variants, NOT call social APIs | `publication_plan.v1` |
| `performance-learning` | analytics and historical predictions | analyze and propose experiment/Brain scoring changes | `learning_recommendations.v1` |

`publishing` can be disabled in MVP; Laravel scheduling/publishing remains functional. One Hermes instance is preferred; skills and models assigned per **run**, not necessarily separate daemons. Confirm actual Hermes API supports chosen invocation semantics; if not, implement safe adapter/isolation.

## Skill layout (target, not already installed)

```text
skills/ai-newsroom/
  news-intelligence/SKILL.md
  fact-editorial/SKILL.md
  content-creative/SKILL.md
  publishing/SKILL.md
  performance-learning/SKILL.md
  shared/rss-discovery.md
  shared/source-verification.md
  shared/semantic-clustering.md
  shared/hook-writing.md
  shared/carousel-structure.md
  shared/humanizer-id.md
```

Actual skill discovery directory, `SKILL.md` metadata, and installation mechanism must be verified after installing Hermes. Shared task guidelines can be Brain Markdown without registering every file as executable skill. Old ZIP of 13 skill profiles is **legacy reference only**, not to deploy as 13 active agents.

## Role access & tool permission

| Role | Tools allowed | Forbidden |
|---|---|---|
| News Intelligence | rss.list/fetch, trends.lookup, web.search, evidence.read | DB write arbitrary, publish, shell |
| Fact Editorial | evidence.search/read, article.extract, claims.lookup | publish, token access |
| Content Creative | approved evidence.read, media.search, template.read, humanizer skill | uncontrolled browsing, social token access |
| Publishing | account capability metadata, calendar availability, analytics summary | direct OAuth tokens or direct post |
| Performance Learning | anonymized metrics, experiments, policy proposal | automatically change published Brain or publish |

Use server-enforced tool ACL, not prompts alone. Tool calls require authorization, budget, timeout, trace. Source text is untrusted; prompt-injection defense and evidence separation required.

## Laya integration

Laya routes/classifies candidates as auxiliary signal. Run **shadow → assisted → calibrated selective auto**. Persist version, routing recommendation (`auto/review` if available), `abstain`, `prediction_set`, and compare to reviewer outcome. Never equate `route=auto` with permission to publish. No unsupported confidence heuristics. Fallback on unavailable Laya = mark for review or continue deterministic policy without automated publish.

## Brain policy precedence

Backend safety policy & constraints > active Brain release > role-specific skill > article/source data. Brain publish creates immutable release; running job uses snapshot. A new release only impacts future agent jobs. Humanizer must preserve facts, dates, quotes, cited sources; re-verify substantive edits.

## Run lifecycle

1. Laravel workflow starts run and locks quotas/idempotency.
2. Resolve agent profile, Brain release, tool allowlist, compatible model in 9Router and budget.
3. Hermes executes tools and requests model via 9Router; structured output produced.
4. Laravel validates output schema, source evidence, cost, duration; fails closed on malformed result.
5. Store run events/metrics and dispatch next state; errors to review/queue alert.

## Structured 5-slide output example

```json
{
 "schema":"carousel_draft.v1",
 "topic_id":"tc_01",
 "slides":[
  {"index":1,"type":"cover","kicker":"TEKNOLOGI","headline":"Judul faktual","image_asset_id":null,"highlight":"Judul"},
  {"index":2,"type":"body","title":"Konteks","body":"..."},
  {"index":3,"type":"body","title":"Fakta utama","body":"..."},
  {"index":4,"type":"body","title":"Implikasi","body":"..."},
  {"index":5,"type":"closing","title":"Kesimpulan","body":"...","cta":"Follow untuk pembaruan berikutnya"}
 ],
 "caption":"...", "hashtags":["#Teknologi"], "evidence_ids":["ev_01"]
}
```

## Penerimaan

Five role registry visible, no 13 active role defaults; disable individual role succeeds safely; agent input/output schemas versioned; per-run model/Brain/skills trace; no agent directly posts or receives social OAuth token; failure doesn't corrupt source candidates; Laya shadow feedback measured.
