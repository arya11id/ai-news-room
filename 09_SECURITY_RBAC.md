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
