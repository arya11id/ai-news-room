# Architecture Decision Records & Unresolved Risks

| ADR | Decision | Reason / Tradeoff |
|---|---|---|
| ADR-001 | Laravel 13 + PHP 8.5 | Current chosen backend; must verify availability on VPS |
| ADR-002 | React 19 + Inertia + TypeScript + Tailwind 4 only | Editor UI ecosystem, no separate Next.js process, one styling system |
| ADR-003 | PostgreSQL + Laravel DB queue initially | fewer services; monitor growth before Redis move |
| ADR-004 | Ubuntu VPS without Docker | user requirement, managed systemd/Nginx |
| ADR-005 | **Five Hermes agent roles** replacing thirteen | reduce prompt/tool orchestration overhead while retaining specialist skills |
| ADR-006 | A4 Publishing Agent optional | publishing itself deterministic Laravel job |
| ADR-007 | Agent-driven discovery with deterministic fetch tools | intelligent tool selection without LLM parsing XML |
| ADR-008 | RSS Auto-Detect & Auto-Mapping | lower setup friction, manual override for atypical feeds only |
| ADR-009 | Laya shadow→assisted, never final publish authority | calibration/accuracy evidence not yet established |
| ADR-010 | Humanizer ID in creative stage | improve Indonesian copy, preserve claims and require QA |
| ADR-011 | Separate editorial/render/publish states | supports partial per-account publication and rerender |
| ADR-012 | Immutable content+Brain revision snapshots | reproducible approval and safety |
| ADR-013 | Live autopublish OFF by default | prevent unintended external actions |
| ADR-014 | Agents cannot access OAuth tokens or social publish API | least privilege |
| ADR-015 | Source media must have usage rights metadata | prevent inappropriate reuse |
| ADR-016 | One installation private/team, not SaaS | simpler auth and data model |
| ADR-017 | Codex repo `AGENTS.md` + documentation | consistent autonomous coding boundaries |

## Open risks

- PHP 8.5 packages/extensions on actual Ubuntu release; requires audit.
- Hermes integration/API/skill discovery semantics can change per version; adapter required.
- 9Router vendor releases/models/provider authentication uncertain until installed.
- Laya runtime/API and RAM footprint unknown until benchmark; no assumption service exposes final route fields.
- Humanizer skill install path must be verified; don't install unsafe scripts unreviewed.
- Social platform permissions vary by account type/app review, TikTok photo posting and insights require capability checks.
- Copyright/licensing of source news photos requires explicit decision.
- RSS source restriction, robots/access policies, malformed XML errors and SSRF require dedicated tests.
- AI usage, token billing, render image storage and backups may exceed planned VPS resource.

## Product defaults awaiting confirmation

Five-slide fixed carousel, example score cutoff 70/85, RSS 30-min poll, 15 auto drafts/day, 07–22 Asia/Jakarta active window, manual approval before live post. These are design defaults from discussed screenshots and remain configurable.
