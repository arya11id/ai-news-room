> **ADDENDUM V6.2 — keputusan terbaru (17 Desember 2026):** **8 role Hermes** (5 lama + Trend Research `last30days`, Instagram Strategist `instagram-agent-skill` yang diadaptasi, dan Humanizer ID sebagai agent tersendiri). Urutan pipeline mengacu pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`; instalasi skill dan keamanan `30_EXTERNAL_SKILLS_INTEGRATION.md`; skema dan uji `31_AGENT_CONTRACTS_AND_TESTS.md`. OAuth tetap G2/P2 wajib sebelum RSS/AI G3–G4; PostgreSQL+Redis sejak P1; Windows tanpa Horizon; master JPG 1080×1920 9:16; Python 3.12 adalah preferensi bersyarat dan harus lolos compatibility gate.

> **BASELINE V6.1 (17 Desember 2026):** Windows + EnvKit + **FrankenPHP**, Laravel 13/PHP 8.5, React 19/Inertia/Tailwind 4, PostgreSQL + Redis sejak P1; **native Windows: queue:work, tanpa Horizon** (Horizon hanya environment kompatibel Linux setelah verifikasi); **OAuth HTTPS sejak P0, OAuth koneksi G2/P2 wajib sebelum RSS G3/P3**; Hermes/Laya **prefer Python 3.12 dengan compatibility gate (Hermes terbaru mungkin mensyaratkan Python 3.14)**; master JPG **1080x1920 (9:16)**, publish variant per-platform; storage lokal Laravel PC Windows; 8 agent, 18 fitur, 4 provider OAuth. Baca `24_DATABASE_MIGRATION_BLUEPRINT.md`, `25_HTTPS_OAUTH_WINDOWS.md`, `26_RENDERER_9x16.md`, `27_PYTHON_HERMES_LAYA_COMPATIBILITY.md`, dan `28_AUDIT_PASCA_REVISI.md`.

# Eight-Agent Operating Model — Hermes, 9Router, Laya & Humanizer ID

## Role catalog — authoritative v6.2 (8 total)

| Role ID | Responsibility | Output contract |
|---|---|---|
| `news-intelligence` | shortlist RSS/Trends | `news_analysis.v2` |
| `trend-research` | last30days social trends (source provenance required) | `trend_brief.v1` |
| `fact-editorial` | preflight and final QA, invoked twice | `fact_report.v2` / `editorial_gate.v2` |
| `instagram-strategist` | ported IG research, carousel/caption/plan | `instagram_strategy.v1` |
| `content-creative` | creative hook, copy and 5 slides | `carousel_draft.v2` |
| `humanizer-id` | polish Indonesian, fact invariants | `humanized_draft.v1` |
| `publishing` | strategy recommendation only | `publication_plan.v1` |
| `performance-learning` | measurement and experiments | `learning_recommendations.v1` |

The detailed content-production order is in `29_EIGHT_AGENT_CONTENT_PIPELINE.md`. The registry is eight logical roles, not necessarily eight daemons. `fact-editorial` is reused preflight and final QA; `publishing` and `performance-learning` activate only at G5/G6.

## Skill layout

Eight role templates are in `hermes_profiles/<role>/SKILL.md`; these are project design templates, **not installed upstream dependencies**. Source instructions are `30_EXTERNAL_SKILLS_INTEGRATION.md`. Do not deploy legacy 13 profiles as separate agents.

## Role access & tool permission

Use exact role allowlists in `30_EXTERNAL_SKILLS_INTEGRATION.md`. Laravel enforces ACL, budgets and tool call provenance. No role receives raw OAuth tokens or direct publishing ability. Community skills require a pinned revision and approval before installation.

## Laya integration

Laya routes/classifies candidates as auxiliary signal. Run **shadow → assisted → calibrated selective auto**. Persist version, routing recommendation (`auto/review` if available), `abstain`, `prediction_set`, and compare to reviewer outcome. Never equate `route=auto` with permission to publish. No unsupported confidence heuristics. Fallback on unavailable Laya = mark for review or continue deterministic policy without automated publish.

## Brain policy precedence

Backend safety policy & constraints > active Brain release > role-specific skill > article/source data. Brain publish creates immutable release; running job uses snapshot. A new release only impacts future agent jobs. Dedicated Humanizer ID preserves facts, dates, quotes and sources; final Fact Editorial re-verifies substantive edits.

## Run lifecycle

1. Laravel workflow starts run and locks quotas/idempotency.
2. Resolve agent profile, Brain release, tool allowlist, compatible model in 9Router and budget.
3. Hermes executes tools and requests model via 9Router; structured output produced.
4. Laravel validates output schema, source evidence, cost, duration; fails closed on malformed result.
5. Store run events/metrics and dispatch next state; errors to review/queue alert.

## Structured 5-slide output example

```json
{
 "schema":"carousel_draft.v2",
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

Eight role registry visible, no 13 active role defaults; disable individual role succeeds safely; agent input/output schemas versioned; per-run model/Brain/skills trace; no agent directly posts or receives social OAuth token; failure doesn't corrupt source candidates; Laya shadow feedback measured.

## Python compatibility & orchestration v6.1
Laya memilih Python 3.12 isolated venv. Hermes *preferred* Python 3.12 by product owner, tetapi release 2026 terbaru dapat mengharuskan 3.14: pin versi kompatibel dan security review atau gunakan 3.14 untuk Hermes setelah izin. Jangan mengubah Python sistem EnvKit. Total delapan role sesuai v6.2. Semua hasil AI divalidasi oleh Laravel dan tidak mengakses social OAuth tokens.


## Supersession v6.2 — eight-agent orchestration

**Seluruh label "Five-Agent" dan registry 5 role pada bagian historis di atas adalah superseded** oleh `29_EIGHT_AGENT_CONTENT_PIPELINE.md`. Effective registry: `news-intelligence`, `trend-research`, `fact-editorial`, `instagram-strategist`, `content-creative`, `humanizer-id`, `publishing`, `performance-learning`. Skill Humanizer tidak lagi dieksekusi sebagai langkah internal `content-creative`.

Last30days ≠ official fact verification; IG subskills ≠ 13 Hermes agents. Fact Editorial dipanggil preflight dan final; Laravel orchestrates and validates stage handoffs. Lihat `30_EXTERNAL_SKILLS_INTEGRATION.md` dan `31_AGENT_CONTRACTS_AND_TESTS.md`.

