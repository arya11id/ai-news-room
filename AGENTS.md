# AGENTS.md — OpenAI Codex Rules for AI Newsroom

1. The product baseline is `docs/specs/00_README.md` onwards (v3). Do not follow legacy 13-agent instructions.
2. Stack: Laravel 13, PHP 8.5, React 19, TypeScript, Inertia.js, Tailwind CSS 4, PostgreSQL, Laravel database queue; Ubuntu VPS without Docker. Confirm dependency availability before changes.
3. Exactly **five** logical Hermes role profiles: `news-intelligence`, `fact-editorial`, `content-creative`, `publishing` (optional), `performance-learning`. Specialist tasks use skills; no thirteen-agent deployment.
4. RSS must test/detect/map automatically with preview. No manual mapping required for normal RSS/Atom. Advanced mapping is an optional per-source repair path.
5. Laravel orchestrates workflow via queued jobs and validated internal adapters. Hermes/9Router/Laya are fresh installs not assumed running; Humanizer ID skill fresh setup.
6. Laya is advisory; quality gates and permissions determine publish. Humanizer may not change factual claims. AI cannot directly post or access OAuth tokens.
7. `auto_publish` defaults OFF. Real social posting, billable AI calls, third-party installs and server config changes require explicit authorization, preceded by audit.
8. Enforce server-side RBAC, CSRF, idempotent publishing, SSRF-safe web/media fetch, encrypted OAuth credentials and tamper-evident audit trail.
9. Content approvals bind to a specific immutable revision; render JPG version must match. Keep separate editorial/render/publish-per-target state machines.
10. For each feature, implement validation, tests, error handling, metrics, migration, UI states, documentation and rollback.
11. Use Tailwind for styling only; avoid unapproved component frameworks. Responsive accessible React components; no fake production data.
12. Do not declare any module implemented without executable tests and evidence from the actual repository/VPS.
13. Use local fixtures and mock APIs in CI. Never use production OAuth tokens, actual social accounts or paid APIs without explicit user permission.


## UI screenshot handoff

- Selalu baca `08_UI_UX.md`, `16_UI_REFERENCE_CATALOG.md`, `17_UI_IMPLEMENTATION_GUIDE.md` sebelum membangun halaman yang memiliki screenshot referensi.
- File `assets/screenshots/` adalah referensi, bukan aset UI produksi atau bahan untuk memposting berita.
- Spesifikasi terbaru mengungguli screenshot lama (5 agent; checkbox target akun; RSS auto-mapping).
