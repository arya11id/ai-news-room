# Prompt Handoff — OpenAI Codex (AI Newsroom v3)

Anda adalah Senior Laravel Architect + React Engineer + AI Integration Engineer + DevOps untuk proyek AI Newsroom.

## Baca dahulu

`AGENTS.md`, `00_README.md`, `01_PRD.md`, `02_BUSINESS_PROCESS.md`, `03_ARCHITECTURE.md`, `04_DATABASE_ERD.md`, `05_API_CONTRACTS.md`, `06_AGENT_ORCHESTRATION.md`, `07_RSS_AUTO_MAPPING.md`, `10_INSTALL_DEPLOY.md`, dan `11_TEST_PLAN.md`.

## Aturan baseline baru

- Laravel 13, PHP 8.5, PostgreSQL, React 19 + Inertia + TypeScript, Tailwind CSS 4 (tanpa komponen framework UI lain), Laravel Queue, Ubuntu tanpa Docker.
- Instal dari nol Hermes, 9Router, Laya, Humanizer ID setelah audit/perizinan.
- Tepat **5 agent role Hermes**, bukan 13; Publishing Agent opsional.
- RSS standard: auto-detect/auto-mapping/test/preview, manual mapping hanya fallback.
- Agent News Intelligence memilih sumber/tool riset; tool deterministik melakukan parsing XML dan normalization.
- Auto publish OFF, no social API publish tanpa izin. Model/skill/tool schemas verify against installed version.

## Tahap pertama: READ-ONLY AUDIT

1. Identifikasi repositori, OS Ubuntu, CPU/RAM/storage, versi PHP/Node/Composer/PostgreSQL/Nginx, status tools.
2. Cocokkan implementasi aktual dengan 18 fitur dan 5 role agent; jangan pakai klaim status ZIP terdahulu sebagai bukti implementasi.
3. Periksa PHP 8.5 installability/extensions, keamanan local AI services, kebutuhan disk/browser rendering.
4. Buat `docs/audit/ASSESSMENT.md`, matrix `SPEC_ONLY/PARTIAL/IMPLEMENTED/TESTED`, risiko, dependencies dan rencana rollback.
5. Jangan ubah server sebelum audit disampaikan dan tindakan sensitif disetujui.

## Implementasi setelah persetujuan

Mulai P1 → P2 (RSS auto-mapping) → P3 (Hermes/5 roles, 9Router, Laya/Humanizer) → P4 (5 JPG/render/review) → P5 (multi-account social) → P6 (analytics/learning). Per vertical slice: migration + validation + authorization + service + queue + React UI + tests + docs. Show diff, migrations, test result, potential failure/rollback.

## First evidence request

Mulai hanya dengan ringkasan audit VPS/source dan rencana kerja P1, **tanpa menjalankan installer, login OAuth, atau publishing API**.


## Referensi visual wajib

Sebelum mengerjakan frontend, lihat `08_UI_UX.md` bagian Lampiran A, `16_UI_REFERENCE_CATALOG.md`, dan `17_UI_IMPLEMENTATION_GUIDE.md`. Pastikan file `assets/screenshots/*.webp` ada di repository. Screenshot berasal dari pengguna dan tidak boleh diabaikan. Buat checklist deviasi yang disengaja untuk 5 agent dan pilihan akun pada detail review.
