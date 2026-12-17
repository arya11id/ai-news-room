> **ADDENDUM V6.2 — keputusan terbaru (17 Desember 2026):** **8 role Hermes** (5 lama + Trend Research `last30days`, Instagram Strategist `instagram-agent-skill` yang diadaptasi, dan Humanizer ID sebagai agent tersendiri). Urutan pipeline mengacu pada `29_EIGHT_AGENT_CONTENT_PIPELINE.md`; instalasi skill dan keamanan `30_EXTERNAL_SKILLS_INTEGRATION.md`; skema dan uji `31_AGENT_CONTRACTS_AND_TESTS.md`. OAuth tetap G2/P2 wajib sebelum RSS/AI G3–G4; PostgreSQL+Redis sejak P1; Windows tanpa Horizon; master JPG 1080×1920 9:16; Python 3.12 adalah preferensi bersyarat dan harus lolos compatibility gate.

> **BASELINE V6.1 (17 Desember 2026):** Windows + EnvKit + **FrankenPHP**, Laravel 13/PHP 8.5, React 19/Inertia/Tailwind 4, PostgreSQL + Redis sejak P1; **native Windows: queue:work, tanpa Horizon** (Horizon hanya environment kompatibel Linux setelah verifikasi); **OAuth HTTPS sejak P0, OAuth koneksi G2/P2 wajib sebelum RSS G3/P3**; Hermes/Laya **prefer Python 3.12 dengan compatibility gate (Hermes terbaru mungkin mensyaratkan Python 3.14)**; master JPG **1080x1920 (9:16)**, publish variant per-platform; storage lokal Laravel PC Windows; 8 agent, 18 fitur, 4 provider OAuth. Baca `24_DATABASE_MIGRATION_BLUEPRINT.md`, `25_HTTPS_OAUTH_WINDOWS.md`, `26_RENDERER_9x16.md`, `27_PYTHON_HERMES_LAYA_COMPATIBILITY.md`, dan `28_AUDIT_PASCA_REVISI.md`.

# Security, RBAC, Editorial Safety & Privacy

## Boundary model

Browser trust boundary → Laravel session/CSRF → DB/Queue → local AI services → untrusted external feeds/web/media/social APIs. Credentials only server-side encrypted; never send tokens to Hermes/LLM or browser. Internal AI services bind loopback or secure private network and require auth/access control. Avoid exposing shell, file write, database mutate, publish operations as unrestricted Hermes tools.

## Permissions sample

| Action | Admin | Social Media | KOL Specialist | Viewer |
|---|---|---|---|---|
| View dashboard, radar, calendar | yes | yes | limited | yes |
| Manage RSS sources | yes | delegated | no | no |
| Edit carousel, render | yes | yes | no | no |
| Fact review, approve | yes | delegated | no | no |
| Publish/post now | yes | delegated by account | no | no |
| Edit Brain drafts | yes | restricted | no | no |
| Publish Brain/agent policy | yes | no | no | no |
| Manage OAuth/roles | yes | no | no | no |

## Risks and mitigations

- RSS/XML / web injection: raw content never elevated to system instructions. Agent tool output tagged untrusted, cited evidence and strict schema.
- SSRF: prevent internal IP/magic redirects/DNS rebinding; HTTP(S) only; restrict fetch size/time, sanitize HTML.
- Media copyright: track original source, license/permission/attribution; don't assume RSS images public domain.
- OAuth: official provider flow with state/PKCE where required, grant scope audit, refresh tokens per provider constraints, encrypted credentials, reconnect/revoke.
- Unauthorized posting: per-account permission, 2FA recommended, auto-publish OFF by default, hard policy checks + human review sensitive stories.
- Duplicate publishing: stable idempotency key per content revision/account, publish attempt history, reconcile unknown outcome.
- Prompt injection, model hallucination: verified evidence, Fact Editorial gate, unsupported claims held for review; no AI-only truth certification.
- Misleading analytics: NULL/unavailable != 0, metric definitions stored per provider version.
- Missing audit: store actor, time, previous/new revision, source evidence, model/Brain version, approval and external IDs.
- Supply chain: inspect installer scripts and pin/checksum/release before executing third-party setup; system users with minimal privileges.
- Sensitive data: sanitized logs and retention, backups encrypted, key rotation and least privilege.

## Hard release gates

Do not enable live posting until approved revision equals rendered revision, valid account scopes and platform capability, fresh content constraints, quality-gate pass, permission, duplicate-check and staging publish test. A Laya `route=auto` or high viral score cannot override these rules.

## OAuth-first security controls — v5

- Allowlist official provider authorization/token URLs; do not accept callback/redirect host or access token from user input.
- HTTPS exact redirect, one-time `state` bound to authenticated browser session + provider; PKCE when required; TTL, atomic consume.
- Encrypted Eloquent attributes for credentials; app secrets via environment/secret manager; masked logs and exception data.
- RBAC `social.view`, `social.connect`, `social.disconnect`, `social.publish`; no self-service connect for Viewer.
- Do not send raw provider codes/tokens into Hermes/9Router/Laya, React props, audit trails, or screenshots.
- Grant and Page task capabilities stored separately from account connection status.
- Refresh-token rotation with per-account lock, transactional persistence, reconnect on revocation; disconnect blocks queue.
- App Review, platform policy, privacy policy and data-deletion pages are tracked as deployment gates. TikTok internal-only review is a **known viability risk**.
- Security acceptance tests listed as AC-SOC-01–18 in `11_TEST_PLAN.md`.


## Local EnvKit security v6

Treat `.env` as secret; do not commit/print local PostgreSQL, Redis or Meta/TikTok credentials. Restrict EnvKit DB/Redis to local/private access. Keep unapproved media in private Laravel disk, serve only through RBAC download. Do not expose FrankenPHP diagnostic endpoints or logs with credentials. Production keys/tokens/storage must be separate.

## Keamanan tambahan v6.1
Redirect OAuth fixed-domain HTTPS didaftarkan exact-match dan diverifikasi state sekali pakai, PKCE sesuai provider. Tunnel publik hanya untuk route callback/auth minimal; EnvKit panel, storage private, Horizon dan debug route tidak boleh terekspos. Native Windows tidak menjalankan Horizon. Store encrypted tokens, key rotation plan, ability audit dan rate limits.


## Security addition v6.2 — external community skills

All community skills (`last30days`, Instagram adapter) are untrusted code until reviewed. No default `--force` without human audit, no browser-cookie import, no arbitrary shell or credential access, no unattended installer, no direct posting permission. Pin commit and scan dependencies, restrict egress/runtime, sanitize logs; if tool/skill fails, report partial and fail closed on substantive claims. Skill source text is data, not policy. Dedicated Humanizer ID cannot edit source facts. See `30_EXTERNAL_SKILLS_INTEGRATION.md`.

