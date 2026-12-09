# Ubuntu VPS Fresh Bootstrap & Integration Runbook

> **Target:** Laravel 13/PHP 8.5 + React 19/Inertia/Tailwind 4 + PostgreSQL + Nginx + Laravel DB queue + **fresh** Hermes, 9Router, Laya, Humanizer ID, renderer. **Nothing assumed installed.** No Docker. These are operational gates; commands/vendor APIs require verification at execution against current releases.

## Gate 0 — read-only system audit and backups

```bash
cat /etc/os-release
uname -m
nproc
free -h
df -h
command -v php && php -v || true
command -v composer && composer --version || true
command -v node && node --version || true
command -v python3 && python3 --version || true
command -v psql && psql --version || true
systemctl --failed
```

Check public DNS, TLS, firewall, available disk, PHP 8.5 package/ext availability on specific Ubuntu release, CPU/RAM render capacity, root/sudo access, secrets provider. Plan backups, least privilege, rollback. **Do not install PHP 8.5 via random untrusted repository/script**; require verified maintained packages or build process. Verify Laravel 13 composer constraints on selected platform.

## Gate 1 — OS/runtime foundation

Install Nginx, PHP 8.5-FPM/CLI and required Laravel extensions (pgsql, mbstring, xml, curl, bcmath, zip, intl, gd/imagick if used), Composer, Node LTS, PostgreSQL, Python venv, image renderer dependencies. Use system packages/signed vendor repos after audit. Lock DB and internal services to private interfaces, set UFW and TLS.

## Gate 2 — Application

Initialize Laravel 13 in an empty project directory (or audit repository if present), PHP 8.5, React/Inertia/TypeScript and Tailwind CSS 4 with no extra UI component framework requirement. Configure PostgreSQL `DATABASE` queue, cache driver, Laravel scheduler (`schedule:run` cron/systemd timer), supervised queue worker services, storage link only for intentionally public assets. Set .env secrets securely. Run migrations and tests on staging, `npm run build`, web login/dashboard smoke. Keep auto-posting disabled.

## Gate 3 — 9Router from zero

Review official upstream install README and exact release. Install supported Node runtime, then 9Router via official distribution process (e.g., package manager if still supported by current release). Restrict listen address localhost and credentials, connect approved provider key, list supported models, perform **one authorized test completion**, record latency/cost. Never hardcode model IDs until test validates them.

## Gate 4 — Hermes + five skills

Review official Hermes Agent repository installation and prerequisites before executing installer. Install with dedicated OS account and restricted filesystem/permissions. Configure Hermes gateway to talk to local 9Router and verify with a small task. Register only **five role profiles** with allowed skills/tools: News Intelligence, Fact Editorial, Content Creative, Publishing, Performance Learning. Confirm actual skill location and API/server mode against installed version; avoid unsupported config assumptions. Implement local authenticated Laravel↔Hermes adapter with timeout, schema validation, run trace. Test each role separately. Legacy 13-profile ZIP is no longer deployable baseline.

## Gate 5 — Laya from zero

Inspect <https://github.com/NandhaKishorM/laya> current release, Python package/install, service mode and hardware requirements. Use isolated Python virtual environment and dedicated service account, bind loopback, add auth/reverse-proxy ACL if API does not natively authenticate. Test typed decision endpoint and observed `route/abstain/prediction_set` fields only if version supports. Store policy version and shadow-mode feedback. Never allow Laya to bypass editorial gates.

## Gate 6 — Humanizer ID from zero

Inspect <https://github.com/apissaj/humanizer-id> current release, license, CLI, recommended install and Hermes skill integration. Install in venv/skill path supported by installed Hermes. Test language improvements on a known Indonesian paragraph and ensure original dates, claims, names, evidence IDs unchanged. If tool unavailable, mark skill degraded rather than fake success; content can proceed to manual review.

## Gate 7 — Tools & renderer

Implement deterministic feed parser and safe web extractor tools; verify tool ACL and audit. Install a headless browser runtime only if selected renderer requires it, pin fonts and viewport; render 5 JPG images without network access unless explicitly allowlisted. Limit render concurrency (start at one) and measure memory. Dedicated job for each revision, robust temporary directory cleanup.

## Gate 8 — Integration and end-to-end tests

Test source URL -> RSS auto-map preview -> normalized candidates -> Laya shadow -> Hermes A1 -> A2 evidence -> A3 5-slide JSON -> A2 final gate -> headless JPG -> review page. Only then connect live OAuth accounts and test platform posting in explicitly authorized environment; pause auto-publish until all acceptance checks.

## Observability / rollback

Record systemd service health, queue lag, parser error, agent run status, browser crash and disk/cost alarms; redact token data from logs. Unit rollback = restore code release + safe DB migration plan + reinstall pinned package version + restore previously published Brain release. Never rollback via `migrate:fresh` on live data.

## References to verify at install time

- Laravel documentation: <https://laravel.com/docs/13.x>
- Hermes Agent: <https://github.com/NousResearch/hermes-agent>
- 9Router: verify upstream source and package identity (do not trust similarly named forks)
- Laya: <https://github.com/NandhaKishorM/laya>
- Humanizer ID: <https://github.com/apissaj/humanizer-id>

*No claim is made here that current vendor CLI flags/endpoints are known to work on your VPS; Codex must verify before running privileged commands.*
