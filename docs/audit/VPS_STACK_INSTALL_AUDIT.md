# VPS runtime stack installation audit

**Tanggal:** 2026-12-25  
**Host:** Ubuntu 24.04.4 LTS, amd64; 2 vCPU, 7.4 GiB RAM, root filesystem 79 GiB (68 GiB available before installation).  
**Cakupan:** operator requested PostgreSQL 18, PHP 8.5, Redis, FrankenPHP and Node.js. No firewall, DNS, credentials, OAuth settings, app database/users, or repository content were changed.

## Installed

- PostgreSQL `18.7-1.pgdg24.04+5` from the official PostgreSQL APT repository. Its signing key matched the fingerprint published on the PostgreSQL download page. Package setup created a fresh `18/main` cluster with local peer auth and host SCRAM auth, and started the service. The server reports `listen_addresses=localhost` and `pg_isready` reports accepting connections. No application DB or role was created.
- Redis `7.0.15-1ubuntu0.24.04.6` and tools from the Ubuntu 24.04 security/update repositories. Service is active, local `redis-cli ping` returned `PONG`, and listeners are loopback-only (`127.0.0.1`, `::1`). No Redis configuration or credentials were changed.
- Node.js `v26.15.1` LTS and npm `11.21.3` from nodejs.org’s official Linux x64 archive. The release signing key fingerprint was checked against the Node release keys; GPG verified the signed `SHASUMS256.txt`, then the archive SHA-256 passed. Installed under `/opt/node-v26.15.1-linux-x64`; `/usr/local/bin` links select it. Ubuntu’s existing Node 18 package remains installed but is shadowed by PATH.
- GitHub CLI `2.45.0-1ubuntu0.3` from Ubuntu was installed as a release-verification helper. This version lacks `gh attestation verify`, so it did not verify a FrankenPHP release.
- FrankenPHP `1.14.3+php85-1` and PHP ZTS CLI/runtime `8.5.14` were installed from the PHP 8.5 package repository linked by FrankenPHP’s official docs. Operator explicitly approved this repository. Its key from that exact URL had primary fingerprint `71531E1582BE72B3E0479B8BC290E47D98B7D254`; the signed repository `InRelease` verified with that key. PHP extensions installed include PDO/PostgreSQL, Redis, intl, curl, fileinfo and zip.

## Service handling

The FrankenPHP package post-install enabled and started its systemd service, which briefly listened on `*:80`. It was detected during immediate verification, then stopped and disabled; ports 80/443 are now not listening. No app was configured or served, and the response content was not inspected. Because UFW is inactive and the host INPUT policy was ACCEPT in the preceding audit, external reachability during that brief interval cannot be ruled out. The binary/runtime remain installed. Do not start the service until its approved HTTPS/reverse-proxy configuration is ready.

`frankenphp version` reports PHP 8.5. `php-zts --version`/`php --version` reports PHP 8.5.14. The package’s `frankenphp php-cli` subcommand reports that it is unavailable below PHP 8.6; this did not prevent the separate PHP CLI or server runtime from working. A temporary HTTP smoke check bound only to `127.0.0.1:18080` returned HTTP 200, PHP 8.5.14 and all checked modules (`pdo_pgsql`, `pgsql`, `redis`, `openssl`, `mbstring`, `fileinfo`, `intl`, `curl`, `zip`); the process terminated after the check.

## Verification and limits

Verified locally: PostgreSQL package version, `pg_isready`, server version/listen address; Redis service state, `redis-cli ping`, listening sockets; Node/npm versions and signed checksum; PHP CLI and embedded FrankenPHP runtime versions; PHP extension list; loopback-only FrankenPHP HTTP smoke check. No application tests, Laravel migration, app database/user, storage, queue worker, scheduler, HTTPS, `/up`, or OAuth callback tests were run. No firewall rules or DNS were changed. PostgreSQL/Redis availability from Laravel remains unverified.

An initial Node checksum command used the archive’s temporary filename against the original manifest filename and failed. The checksum was then checked against the renamed archive using the manifest digest and passed; no package install occurred before that verification.

## Rollback and downtime

The new PostgreSQL cluster is fresh and has no application data. Before any rollback, confirm no operator has created data since this install. A package rollback would require stopping/removing only the newly installed PostgreSQL 18/Redis/FrankenPHP/PHP packages and cluster, restoring the prior `/usr/local/bin` Node links (Ubuntu Node 18 is still installed), and removing both added APT sources/keyrings. Do not remove package data until data absence is reconfirmed. No rollback was performed. PostgreSQL and Redis were started by package installation; there was no existing DB/Redis service to interrupt. FrankenPHP is installed but stopped/disabled.

## Commands run (grouped)

- Read-only: `hostname`, `id`, `/etc/os-release`, `df -h /`, `free -h`, `systemctl show`, `dpkg-query`, `ss -lnt`, `apt-cache policy`.
- APT: `sudo apt-get update`; simulations for PostgreSQL/Redis/helpers and PHP/FrankenPHP/extensions; package installation commands for PostgreSQL 18, Redis, GitHub CLI, FrankenPHP and PHP 8.5 extensions.
- Repository trust: PostgreSQL key fingerprint checked against the official PostgreSQL page; PHP repository `InRelease` signature verified using the key from the URL linked by FrankenPHP docs after operator approval.
- Node verification/install: downloaded `SHASUMS256.txt` and `.sig` from nodejs.org, imported the Node releaser public key after fingerprint check, ran `gpg --verify`, verified archive SHA-256 with `sha256sum -c`, extracted to `/opt`, linked Node/npm/npx/corepack in `/usr/local/bin`.
- Smoke checks: `pg_isready`; `redis-cli ping`; read-only `psql` for server version/listen address; Node/npm version checks.

## Next step

Prepare a separate approved HTTPS/reverse-proxy Caddy configuration before enabling FrankenPHP. Composer is still absent. Do not proceed to app database creation, migration, storage configuration, Redis exposure, worker/scheduler, HTTPS, OAuth, or cutover without their respective approved plan.
