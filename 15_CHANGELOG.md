# Changelog — Engineering Docs v3 vs v2.1

## Replaced decisions

| Previous v2.1 | Current v3 |
|---|---|
| 13 agent roles / 13 role skills | **5 agent roles**, specialized skills retained; publishing agent optional |
| Laravel pulls RSS then AI merely evaluates | News Intelligence can initiate adaptive source/tool research, but parser/fetch remains deterministic tool with Laravel orchestration |
| Generic RSS source manager | **Auto-detect/auto-mapping/preview** default, advanced mapping fallback, malformed XML diagnostics, article enrichment |
| Laravel 13 PHP 8.5 React Tailwind Codex | Unchanged, explicitly confirmed |
| Hermes/9Router/Laya/Humanizer fresh bootstrap | Unchanged, with only five Hermes role profiles |
| Basic review/editor | Preserved + revision consistency and source evidence/checkbox account target detail |
| 18 features | Preserved, with updated role counts and source workflow dependencies |

## Supersession

This v3 pack fully supersedes prior v2/v2.1 engineering docs and older Master v4.x where they conflict. Do **not** merge by concatenating old files, as old 13-agent deployment instructions are no longer valid. Source code and actual VPS remain unverified.


## v4.0 (9 Desember 2026) — Screenshot documentation

- Menambahkan 20 screenshot asli ke `assets/screenshots/` sebagai asset dokumentasi.
- Menautkan screenshot ke spesifikasi `08_UI_UX.md`.
- Menambahkan katalog dan panduan implementasi UI/visual acceptance.
- Mempertahankan Laravel 13, React 19/Inertia, Tailwind CSS 4, lima agent Hermes, RSS auto-mapping dan 18 fitur.
- Tidak mengubah status implementasi: spesifikasi saja; server belum diverifikasi.
