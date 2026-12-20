# Raw Metrics Export & Screenshots (`artifacts/analisis/raw-metrics/`)

Folder ini menyimpan output mentah dan screenshot dari tools analisis kualitas kode sebelum (*Before*) dan sesudah (*After*) maintenance Perfective.

## Daftar Berkas *Before* (Baseline `738a758` / `8f901cd`)
- `pint-before.txt` & `pint-before.json` — Hasil `php vendor/bin/pint --test` (46 file bermasalah style, 8 file parse error pada `app/View/Components/*-*.php`).
- `phpstan-before-raw.txt` — Output PHPStan/Larastan Level 5 pada `app/` mentah (terhenti di parse error `confirm-modal.php`).
- `phpstan-before-excl-broken.txt` — Output PHPStan/Larastan Level 5 pada `app/` dengan mengecualikan `*-.php` (48 error).
- `phpmetrics-before-raw.txt` — Output PhpMetrics pada `app/` mentah (gagal parse pada file component bertanda `-`).
- `phpmetrics-before-valid.txt`, `phpmetrics-before-summary.json`, `phpmetrics-before-violations.xml` — Output PhpMetrics dengan `--exclude="Components"` (30 classes, 105 methods, 1,225 LOC, 7 Errors, 3 Warnings).
- `phpmetrics-overview-before.png`, `phpmetrics-violations-before.png`, `phpmetrics-complexity-before.png` — Screenshot laporan visual HTML PhpMetrics kondisi awal.

## Daftar Berkas *After* *(Kondisi Final `v2.0-maintained` — Seluruh 10 MR Terintegrasi di `dev`)*
- `pint-after.txt` — Hasil `php vendor/bin/pint --test` (**0 parse error**, **100% PASS di seluruh `app/`**; tersisa 21 berkas bawaan di luar `app/`).
- `phpstan-after.txt` — Output PHPStan/Larastan Level 5 penuh pada `app/` tanpa pengecualian (**`[OK] No errors`** — **0 errors**, turun 100% dari 48 errors baseline).
- `phpmetrics-after.txt`, `phpmetrics-after-valid.txt`, `phpmetrics-after-summary.json`, `phpmetrics-after-violations.xml` — Output PhpMetrics penuh pada `app/` (`44` classes, `171` methods, `1,863` LOC, `Avg CCN 4.70`, `Avg Relative System Complexity 49.07`, `0 Critical, 1 Error, 4 Warnings`).
- `phpmetrics-overview-after.png`, `phpmetrics-violations-after.png`, `phpmetrics-complexity-after.png` — Screenshot laporan visual HTML PhpMetrics kondisi final `v2.0-maintained`.
