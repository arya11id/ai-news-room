# V6.2 — JSON Contracts, Handoff, Acceptance Tests, dan Database Mapping

## 1. Skema output kontrak antar agent

```json
{
 "schema": "trend_brief.v1", "topic_id": "topic-123", "window_days": 30,
 "observed_at": "2026-12-17T05:00:00Z", "coverage": "partial",
 "source_signals": [
   {"platform":"reddit","url":"https://example.com/source","published_at":"2026-12-14T12:00:00Z","observed_at":"2026-12-17T05:00:00Z","engagement":{"upvotes":50},"summary":"..."}
 ],
 "observations": ["..."], "unverified_claims": ["..."], "warnings": []
}
```

`source_signals[*].url` harus berisi URL aktual dari tool (contoh di atas dummy untuk schema), bukan hasil karangan; `null` hanya di field yang opsional dan diberi sebab. Window 30 hari dan cutoff deterministik dari tanggal sistem, bukan nama skill semata.

```json
{
 "schema":"instagram_strategy.v1", "topic_id":"topic-123",
 "audience":"publik umum", "angle":"apa dan mengapa", "source_refs":["ev-123"],
 "hook_candidates":[{"text":"...","score":null,"score_method":"not_available"}],
 "recommended_hook":"...", "slide_plan":[{"slide_index":1,"intent":"cover"},{"slide_index":2,"intent":"context"},{"slide_index":3,"intent":"facts"},{"slide_index":4,"intent":"implications"},{"slide_index":5,"intent":"closing_cta"}],
 "caption_guidance":"...", "hashtag_guidance":[], "format":"carousel", "platform":"instagram"
}
```

Skor hook `null` jika tool skor sebenarnya tidak tersedia; jangan mengarang angka. Jenis konten dikunci carousel sampai jenis lain disetujui.

```json
{
 "schema":"humanized_draft.v1", "content_revision_id":"rev-123",
 "slides":[{"slide_index":1,"headline":"...","body":null}],
 "caption":"...","hashtags":["#Topik"],
 "preserved_entities":{"names":["Contoh"],"numbers":[],"dates":[],"urls":[],"quotes":[]},
 "substantive_change_detected":false,
 "diff_summary":["Memperhalus struktur kalimat tanpa mengubah fakta"],
 "warnings":[]
}
```

Ketiga contoh di atas adalah **contoh payload parsial untuk kontrak**, bukan JSON Schema formal lengkap. Codex wajib membuat JSON Schema Draft 2020-12 di `app/Contracts/AgentOutputs/*.json` dan tests fixtures sesuai kontrak, dengan `additionalProperties:false` pada boundary yang stabil; `schema_version`, id, event time, content revision, `evidence_ids`, correlation_id dan retry metadata ditambahkan ke envelope yang tervalidasi.

## 2. Aturan persistensi pada 56 tabel yang telah ada

**Tidak ada tabel baru wajib**: `agent_definitions` menjadi delapan row registry, dengan `code` unik dan `skill_manifest JSONB` berisi `origin_url`, pinned commit, `skill_name`, `adapter_version`, keamanan, status dan dependencies. `agent_runs` menyimpan tiap invocation termasuk `fact-editorial:preflight` dan `fact-editorial:final_qa` sebagai dua record dengan `input_payload.stage`; `workflow_runs`/`workflow_events` menyimpan urutan per workflow. `brain_documents` dan `brain_releases` menjadi policy version lock. `candidate_evidence` menyimpan evidence terkurasi, `fact_claims`/`claim_evidence` dan `quality_gate_runs` mengikat hasil QA. `content_revisions` tetap immutable. Dengan demikian **12 reference migrations v6.1 tetap valid**, hanya seeder 8 agent, adapter, dan kontrak JSON yang diperbarui; jangan membuat migration duplikat hanya karena tambah role.

Saat implementasi, Codex harus memutuskan melalui ADR apakah menginginkan tabel `agent_skill_installs`/`stage_attempts` terpisah; ini **opsional**, bukan bagian dari baseline v6.2. Riwayat skill provenance saat runtime minimal tersedia di `agent_runs.input_payload.skill_manifest_snapshot` yang disanitasi dan `workflow_events`.

## 3. Idempotency dan data

- Ambil snapshot Brain dan skill pinned pada awal workflow; tool outputs untrusted dan punya hash.
- Stage key: HMAC/hash `(workflow.correlation_id, stage_name, input_hash, agent_manifest_version, brain_release_id)`; cek DB event + Redis lock; jangan pakai Redis sebagai satu-satunya ledger keberhasilan.
- Failure stage tidak boleh otomatis melewati A3 QA atau A6 Humanizer.
- Editor mengubah slide atau caption: buat revisi konten baru, evaluasi ulang final QA, render ulang jika visual berubah; approval lama tidak berlaku.
- Metadata sumber/tanggal trend disimpan tanpa cookie/token; `source_signals` yang dipakai sebagai bukti editorial harus ditandai `supporting` atau `public_sentiment`, bukan otomatis `verified_fact`.

## 4. Test matrix G4

| ID | Skenario | Expected |
|---|---|---|
| AG8-01 | registry seeder | tepat 8 role IDs dan tepat satu `humanizer-id` |
| AG8-02 | happy path | news -> trend -> fact preflight -> instagram -> creative -> humanizer -> fact final -> render -> review |
| AG8-03 | unavailable last30days | partial coverage + fallback policy dan audit; tidak mengarang bukti |
| AG8-04 | prompt injection pada hasil Reddit | teks sumber tidak mengubah tool ACL, model, atau system prompt |
| AG8-05 | Instagram adapter unavailable | gated fallback dengan `strategy_source=internal`, tidak klaim skill sukses |
| AG8-06 | Humanizer ubah angka 12% -> 21% | BLOCK dan rerun/manual review |
| AG8-07 | `fact-editorial` gagal pada final | tidak render/approve/publish |
| AG8-08 | editor mengubah konten setelah QA | invalidasi QA/approval dan rerun sesuai revision |
| AG8-09 | 1080x1920 master | lima JPG master, file checksum dan format variant platform |
| AG8-10 | script skill membaca browser cookies | ditolak pada policy default dan dicatat |
| AG8-11 | biaya/timeout skill membengkak | cancel, no unauthorized retries, token/account safe |
| AG8-12 | Windows EnvKit/native | queue:work redis, **no Horizon**, HTTPS OAuth gate tetap berlaku |
| AG8-13 | G2 belum lulus | G3/G4 tidak bisa ditandai PASS (kecuali approved external limitation sebagaimana v6.1) |
| AG8-14 | agent direct publish attempt | ditolak bahkan bila prompt mengarahkan |
| AG8-15 | last30days sources kosong | `coverage=unavailable`, provenance kosong, bukan fabricated summary |
| AG8-16 | stage-retry | handoff/side effects idempotent; tidak menduplikasi revision |

## 5. Manual acceptance evidence

Catat commit upstream, audit security, script command versi Windows, hasil `--diagnose`, screenshot/log yang disanitasi, fixtures output, hasil renderer pixel test, traces agent runs dan bukti persetujuan editor. **Status document revised tidak sama dengan runtime verified**.
