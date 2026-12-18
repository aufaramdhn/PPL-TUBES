# Raw Metrics Export & Screenshots (`artifacts/analisis/raw-metrics/`)

Folder ini menyimpan output mentah dan screenshot dari tools analisis kualitas kode sebelum (*Before*) dan sesudah (*After*) maintenance Perfective.

## Daftar Berkas *Before* (Baseline `738a758` / `8f901cd`)
- `pint-before.txt` & `pint-before.json` — Hasil `php vendor/bin/pint --test` (46 file bermasalah style, 8 file parse error pada `app/View/Components/*-*.php`).
- `phpstan-before-raw.txt` — Output PHPStan/Larastan Level 5 pada `app/` mentah (terhenti di parse error `confirm-modal.php`).
- `phpstan-before-excl-broken.txt` — Output PHPStan/Larastan Level 5 pada `app/` dengan mengecualikan `*-.php` (48 error).
- `phpmetrics-before-raw.txt` — Output PhpMetrics pada `app/` mentah (gagal parse pada file component bertanda `-`).
- `phpmetrics-before-valid.txt`, `phpmetrics-before-summary.json`, `phpmetrics-before-violations.xml` — Output PhpMetrics dengan `--exclude="Components"` (30 classes, 105 methods, 1,225 LOC, 7 Errors, 3 Warnings).
- `phpmetrics-overview-before.png`, `phpmetrics-violations-before.png`, `phpmetrics-complexity-before.png` — Screenshot laporan visual HTML PhpMetrics kondisi awal.

## Daftar Berkas *After* *(Sesudah `MR-PRF-02` di atas `dev` `4bffd3d`)*
- `pint-after.txt` — Hasil `php vendor/bin/pint --test` (**0 parse error**; semua berkas `MR-PRF-02` PASS).
- `phpstan-after.txt` — Output PHPStan/Larastan Level 5 penuh pada `app/` tanpa pengecualian (**7 errors**, seluruhnya pada kode `MR-ADP-01/02`; 0 error di kode Ariel/Alfi).
- `phpmetrics-after.txt`, `phpmetrics-after-valid.txt`, `phpmetrics-after-summary.json`, `phpmetrics-after-violations.xml` — Output PhpMetrics penuh pada `app/` (`41` classes, `154` methods, `Avg CCN 4.71`, `0 Critical, 1 Error, 4 Warnings`).
- `phpmetrics-overview-after.png`, `phpmetrics-violations-after.png`, `phpmetrics-complexity-after.png` — Screenshot laporan visual HTML PhpMetrics sesudah `MR-PRF-02`.
