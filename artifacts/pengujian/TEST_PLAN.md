# Test Plan — Pemeliharaan Perangkat Lunak FocusToday (PPL 2026)

**Penanggung Jawab:** Rafi (QA & Dokumentasi Pengujian)  
**Repositori:** https://github.com/aufaramdhn/PPL-TUBES  
**Branch Integrasi:** `dev`  
**Tanggal Dibuat:** 18 Desember 2026  
**Terakhir Diperbarui:** 20 Desember 2026 (seluruh 10 MR, PR #25, dan PR #26 merged ke `dev` @ `3a08b6b`; full regression suite 77 passed / 264 assertions)

---

## 1. Tujuan Pengujian

Memastikan setiap Modification Request (MR) yang diimplementasikan pada proyek FocusToday:
1. Memperbaiki masalah yang ditemukan di baseline tanpa merusak fitur yang sudah ada.
2. Memiliki bukti pengujian berupa test case yang gagal di baseline dan lulus setelah patch.
3. Seluruh suite regression lulus sebelum rilis `dev` → `main`.

---

## 2. Lingkup Pengujian

### Dalam Lingkup
- Pengujian fungsional dan keamanan untuk seluruh MR (Corrective, Adaptive, Perfective).
- Regression test lintas modul setelah semua MR merged ke `dev`.
- Verifikasi CI GitHub Actions (workflow `ci.yml`) berjalan hijau.

### Di Luar Lingkup
- Pengujian performa (load testing, stress testing).
- Pengujian UI manual (browser testing).
- Pengujian integrasi API eksternal (YouTube Data API, Google OAuth, Resend) secara live.

---

## 3. Strategi Pengujian

### 3.1 Per-MR Testing (Gelombang 1 & 2)
Setiap PR yang masuk ke `dev` wajib disertai automated test Pest yang:
- **Gagal di baseline** (branch `dev` sebelum patch diterapkan).
- **Lulus setelah patch** (branch MR setelah patch diterapkan).

Bukti disimpan di `artifacts/pengujian/evidence/<KODE-MR>/`:
- `before-fail.txt` — output test sebelum patch (gagal atau not found).
- `after-pass.txt` — output test setelah patch (semua passed).

Konvensi format bukti (berlaku sejak 19 Desember 2026):
- Simpan sebagai teks polos UTF-8/ASCII — jangan menangkap output lewat redirect PowerShell (hasilnya UTF-16 penuh kode ANSI).
- Awali file dengan header ringkas: branch + commit HEAD, filter/suite yang dijalankan, dan tanggal eksekusi.
- Untuk output kegagalan yang memuat diff HTML panjang, boleh dipangkas oleh QA asalkan penyebab kegagalan dan baris ringkasan (`Tests: ... failed`) tetap dicantumkan.
- Eksekusi per-MR dilakukan pada branch PR masing-masing; jumlah test antar branch boleh berbeda karena tiap PR membawa test-nya sendiri (contoh PR Perfective: 39 / 36 / 38 test).

### 3.2 Regression Testing (Gelombang 3)
Setelah semua PR Gelombang 1 dan 2 merged ke `dev`, dijalankan full regression suite pada branch `test/regression-suite`:
- `php artisan test` — seluruh suite harus passed tanpa ada yang gagal atau di-skip.
- Bukti disimpan di `artifacts/pengujian/evidence/regression-final/`.

### 3.3 CI Verification
Setiap PR ke `dev` otomatis memicu workflow `ci.yml` (GitHub Actions) yang menjalankan:
- `npm run build`
- `php artisan test`
- `php vendor/bin/pint --test` (advisory, tidak memblokir)

---

## 4. Tools & Environment

| Komponen | Versi |
|---|---|
| PHP | ^8.4 |
| Laravel | 13.48.0 |
| Pest | ^4.1 |
| pest-plugin-laravel | ^4.0 |
| Database (test) | SQLite (in-memory) |
| CI | GitHub Actions (`ubuntu-latest`) |
| Node.js | 22 |

---

## 5. Kategori MR & Penanggung Jawab Test

| Kode MR | Kategori | Pembuat Patch | Status Test |
|---|---|---|---|
| MR-COR-01 | Corrective | Alfi | Merged ke `dev` (PR #14 — RoleEscalationTest, 10/10 passed) |
| MR-COR-02 | Corrective | Alfi | Merged ke `dev` (PR #16 — ArticleOwnershipTest, 10/10 passed) |
| MR-COR-03 | Corrective | Alfi | Merged ke `dev` (PR #17 — ArticleXssSanitizationTest, 5/5 passed) |
| MR-COR-04 | Corrective | Aufa | Merged ke `dev` (PR #13 — PublicArticleAccessTest, 5/5 passed) |
| MR-ADP-01 | Adaptive | Adit | Merged ke `dev` (PR #23 — YouTubeConfigAndPlaceholderTest, 5/5 passed) |
| MR-ADP-02 | Adaptive | Adit | Merged ke `dev` (PR #24 — YoutubeResilienceAndOAuthLogTest, 7/7 passed) |
| MR-ADP-03 | Adaptive | Aufa | Dua sub-branch merged: CI workflow (PR #15) + upgrade stack (PR #12) |
| MR-PRF-01 | Perfective | Ariel | Merged ke `dev` (PR #19 — QueryAndPaginationTest, 7/7 passed) |
| MR-PRF-02 | Perfective | Ariel | Merged ke `dev` (PR #21 — ServiceAndFilterableRefactoringTest, 4/4 passed) |
| MR-PRF-03 | Perfective | Ariel | Merged ke `dev` (PR #20 — BookmarkTest, 6/6 passed) |

---

## 6. Kriteria Lulus (Pass Criteria)

- Seluruh test case pada file test MR yang bersangkutan **passed**.
- Tidak ada test yang **failed** atau **skipped** pada full regression suite.
- CI GitHub Actions berstatus **hijau** pada PR ke `dev`.

---

## 7. Alur QA Sign-off

1. Maintainer membuka PR ke `dev` dengan test sudah disertakan.
2. Rafi (QA) menarik branch PR ke lokal dan menjalankan `php artisan test`.
3. Rafi menyimpan bukti output ke `artifacts/pengujian/evidence/<KODE-MR>/after-pass.txt`.
4. Rafi memberikan review **Approve** di GitHub dengan komentar QA sign-off.
5. Aufa (Lead) melakukan merge ke `dev` setelah QA sign-off (kecuali PR milik Aufa, Rafi yang merge).

   **Status per 20 Desember 2026:** Seluruh PR Gelombang 1 & 2 (`MR-COR-01..04`, `MR-ADP-01..03`, `MR-PRF-01..03`) serta PR dokumentasi/metrik akhir (`PR #25` dan `PR #26`) sudah merged ke `dev` (`3a08b6b`). Gelombang 3 (`test/regression-suite`) sudah lulus penuh (**77 passed, 264 assertions, 0 failed, 0 skipped**) dan siap dibuka PR ke `dev`.
