# Test Plan & Acceptance Matrix

## Levels

Unit for source parser, dedup, score, auth, state machine; integration for Laravel↔Hermes/Laya/tools/social providers; browser E2E for editor/render; contract tests agent JSON schemas; security SSRF/token/XSS; performance concurrency and disk/CPU. Use fixture feeds locally and mock providers during CI. Production posting requires explicit approval, not part of unattended tests.

## Critical acceptance IDs

| ID | Scenario | Pass condition |
|---|---|---|
| AC01 | Add multiple linked social accounts | linked list per platform, encrypted token, granular connection status |
| AC02 | Manual/Semi/Full + autopilot | correct jobs dispatched, auto_publish OFF default |
| AC03 | Brand edits | snapshots retained on rendered revisions |
| AC04 | Team RBAC | unauthorized mutation 403, audit entries and session revoke |
| AC05A | RSS auto detect | RSS2/Atom fields mapped without user manual mapping |
| AC05B | RSS partial/malformed | diagnostics and partial/failure status, other sources continue |
| AC05C | RSS security | private/local URL and redirects blocked, parser sanitization |
| AC06 | Brain publish/rollback | new runs use release, in-flight run keeps old snapshot |
| AC07A | Agent creates draft | exactly five slide JSON, structured captions and evidence refs |
| AC07B | Auto JPG first render | exactly 5 valid JPG assets ready before needs_review |
| AC07C | Slide edit & re-render | new revision -> stale -> five JPG regenerated |
| AC07D | Fact checklist/source panel | claim status, evidence/score visible; unsupported flagged |
| AC07E | Multi account checkbox | per destination target with separate status, incompatible platform disabled |
| AC08 | Activity logs | 5 agent roles, real job statuses, detailed RSS errors, run_id trace |
| AC09 | Calendar | each account destination independent, UTC/WIB correct |
| AC10 | Analytics | supported metrics correctly surfaced; unsupported is n/a not zero |
| AC11 | Radar | source cluster, scored explanation, manually create draft |
| AC12 | Template Studio | versioned render consistent and editable layers |
| AC13 | Media Library | rights provenance and safe fetching/crop |
| AC14 | Quality Gate | high-risk fails auto-publish despite high viral score |
| AC15 | Agent Control | exactly five roles and skills, tool ACL, budget, timeouts, disabled Publishing safe |
| AC16 | AI Assistant | diff-based revisions; no silent overwrite of facts |
| AC17 | Learning | measured feedback and proposed-only policy changes |
| AC18 | Health | queue lag/token expiry/render fail/usage metrics and alert |
| AC19 | Hermes integration | can run A1, A2, A3, A4, A5 and validate schema/Brain release |
| AC20 | Laya degradation | unavailable/abstain goes human review; no unsafe publish |
| AC21 | Humanizer | natural Indonesian text but facts preserved |
| AC22 | Publishing idempotency | timeout after remote success does not duplicate post |
| AC23 | Revision guard | cannot publish revision other than approved/rendered revision |
| AC24 | Fallback discovery | Hermes down, feed candidates saved awaiting analysis; no auto post |

## Test fixtures

Create and version fixtures for valid RSS2, Atom, namespaced media, GUID-only case, CDATA content, invalid XML, missing date/image, duplicate item, 304 Not Modified, oversized XML, malicious HTML, localhost redirect, a paywalled article. Include deterministic field expectation and UI preview snapshots.

## Release gates

- G0: readonly audit and backup.
- G1: app stack + auth/DB/queue healthy.
- G2: feed ingest auto-map & source error isolation passing.
- G3: Hermes 5 roles + Laya shadow + Humanizer verified.
- G4: JPG five-slide and review/approval no live posts.
- G5: OAuth and per-account idempotent publishing controlled manual approvals.
- G6: analytics, Learning, monitoring and controlled optional automation.

A test is not passed without command, environment, fixture IDs, actual result, logs/screenshots and reviewer sign-off. No AI services may claim success without end-to-end response validation.
