# Test Matrix — Pemeliharaan Perangkat Lunak FocusToday (PPL 2026)

**Penanggung Jawab:** Rafi (QA & Dokumentasi Pengujian)  
**Terakhir Diperbarui:** 20 Desember 2026 (seluruh 10 MR, PR #25, dan PR #26 merged ke `dev` @ `3a08b6b`; full regression suite 77 passed / 264 assertions)

---

## MR-COR-01 — Privilege Escalation & Role

**File Test:** `tests/Feature/RoleEscalationTest.php`  
**Branch:** `fix/MR-COR-01-role-escalation` → Merged ke `dev` (PR #14, commit aac9f2b)  
**Pembuat Patch:** Alfi  

| No | Skenario | Kondisi Baseline | Kondisi Setelah Patch |
|---|---|---|---|
| 1 | User tidak bisa eskalasi ke admin via update profil | Gagal (Session missing errors) | Passed |
| 2 | Editor tidak bisa eskalasi ke admin via update profil | Gagal (Session missing errors) | Passed |
| 3 | User bisa beralih ke editor | Passed | Passed |
| 4 | Editor bisa beralih kembali ke user | Passed | Passed |
| 5 | Admin tetap admin saat update profil | Passed | Passed |
| 6 | Admin tidak bisa demote diri sendiri | Gagal (`role` berubah jadi `user`) | Passed |
| 7 | Role user tidak bisa akses manajemen artikel | Gagal (200, seharusnya 403) | Passed |
| 8 | Role editor bisa akses manajemen artikel | Passed | Passed |
| 9 | Onboarding menyimpan pilihan reader sebagai role user | Gagal (validasi menolak `user`) | Passed |
| 10 | Onboarding menolak role viewer dan admin lama | Gagal (Session missing errors) | Passed |

**Hasil:** Baseline (`before-patch.txt`): **6 failed, 4 passed (15 assertions)** | Setelah patch: **10/10 passed (30 assertions)**  
**Bukti:** `evidence/MR-COR-01/before-fail.txt`, `evidence/MR-COR-01/before-patch.txt`, `evidence/MR-COR-01/after-pass.txt`, `evidence/MR-COR-01/after-patch.txt`, `evidence/MR-COR-01/after-merge-dev.txt`

---

## MR-COR-02 — IDOR Artikel & Preservasi Penulis Asli

**File Test:** `tests/Feature/ArticleOwnershipTest.php`  
**Branch:** `fix/MR-COR-02-article-idor` → Merged ke `dev` (PR #16, commit a5d0c8f)  
**Pembuat Patch:** Alfi  

| No | Skenario | Kondisi Baseline | Kondisi Setelah Patch |
|---|---|---|---|
| 1 | Editor tidak bisa melihat artikel milik penulis lain di area profil | Gagal (500 Undefined `$recommendations`) | Passed |
| 2 | Editor tidak bisa membuka form edit artikel milik penulis lain | Gagal (200, seharusnya 403) | Passed |
| 3 | Editor tidak bisa mengupdate artikel milik penulis lain | Gagal (302, seharusnya 403) | Passed |
| 4 | Editor tidak bisa menghapus artikel milik penulis lain | Gagal (302, seharusnya 403) | Passed |
| 5 | Editor tidak bisa mengarsipkan artikel milik penulis lain | Gagal (302, seharusnya 403) | Passed |
| 6 | Editor tidak bisa merestore artikel milik penulis lain | Gagal (302, seharusnya 403) | Passed |
| 7 | Pemilik bisa melihat, edit, dan update artikelnya sendiri | Gagal (500 Undefined `$recommendations`) | Passed |
| 8 | Archive oleh pemilik mengosongkan published_at seperti admin | Gagal | Passed |
| 9 | Pemilik bisa restore dan hapus artikelnya sendiri | Passed | Passed |
| 10 | Update oleh admin mempertahankan penulis asli | Gagal (`user_id` tertimpa) | Passed |

**Hasil:** Baseline (`before-patch.txt`): **9 failed, 1 passed (17 assertions)** | Setelah patch: **10/10 passed (28 assertions)**  
**Bukti:** `evidence/MR-COR-02/before-fail.txt`, `evidence/MR-COR-02/before-patch.txt`, `evidence/MR-COR-02/after-pass.txt`, `evidence/MR-COR-02/after-patch.txt`, `evidence/MR-COR-02/after-merge-dev.txt`

---

## MR-COR-03 — Sanitasi Stored XSS

**File Test:** `tests/Feature/ArticleXssSanitizationTest.php`  
**Branch:** `fix/MR-COR-03-stored-xss` → Merged ke `dev` (PR #17, commit 4bffd3d)  
**Pembuat Patch:** Alfi  

| No | Skenario | Kondisi Baseline | Kondisi Setelah Patch |
|---|---|---|---|
| 1 | Halaman artikel publik tidak merender payload XSS mentah | Gagal (payload XSS muncul mentah) | Passed |
| 2 | Halaman artikel admin tidak merender payload XSS mentah | Gagal (payload XSS muncul mentah) | Passed |
| 3 | Konten disanitasi sebelum disimpan dari form artikel user | Gagal (tidak disanitasi) | Passed |
| 4 | Konten disanitasi sebelum disimpan dari form admin | Gagal (tidak disanitasi) | Passed |
| 5 | Formatting Quill yang aman tetap dipertahankan | Passed | Passed |

**Hasil:** Baseline (`before-patch.txt`): **4 failed, 1 passed (14 assertions)** | Setelah patch: **5/5 passed (33 assertions)**. Full suite: **7/7 passed (35 assertions)**  
**Bukti:** `evidence/MR-COR-03/before-fail.txt`, `evidence/MR-COR-03/before-patch.txt`, `evidence/MR-COR-03/after-pass.txt`, `evidence/MR-COR-03/after-patch.txt`, `evidence/MR-COR-03/after-merge-dev.txt`

---

## MR-COR-04 — Blokir Akses Publik Artikel Draft & Broken Routes

**File Test:** `tests/Feature/PublicArticleAccessTest.php`  
**Branch:** `fix/MR-COR-04-draft-access-and-routes` → Merged ke `dev` (PR #13, commit 82dea3e)  
**Pembuat Patch:** Aufa  

| No | Skenario | Kondisi Baseline | Kondisi Setelah Patch |
|---|---|---|---|
| 1 | Artikel published bisa diakses publik dan menambah views | Passed | Passed |
| 2 | Artikel draft mengembalikan 404 dan tidak menambah views | Gagal (200, seharusnya 404) | Passed |
| 3 | Artikel archived mengembalikan 404 dan tidak menambah views | Gagal (200, seharusnya 404) | Passed |
| 4 | Broken routes sudah dihapus | Gagal (500 `DetailArtikelController::index()`) | Passed |
| 5 | Route google.callback tidak menggunakan middleware guest | Gagal (masih ada `guest`) | Passed |

**Hasil:** Baseline (`8f901cd`): **4 failed, 1 passed (7 assertions)** | Setelah patch: **5/5 passed (11 assertions)**  
**Bukti:** `evidence/MR-COR-04/before-fail.txt`, `evidence/MR-COR-04/after-pass.txt`

---

## MR-ADP-01 — Konfigurasi YouTube & Placeholder

**File Test:** `tests/Feature/YouTubeConfigAndPlaceholderTest.php`  
**Branch:** `adapt/MR-ADP-01-youtube-config-and-placeholder` → Merged ke `dev` (PR #23, commit `35e661a`)  
**Pembuat Patch:** Adit  
**Status:** QA verified & merged (**5/5 passed**)

| No | Skenario | Kondisi Baseline | Kondisi Setelah Patch |
|---|---|---|---|
| 1 | `config('services.youtube')` tersedia dengan semua key yang diperlukan | Gagal (`null`, blok youtube belum ada) | Passed |
| 2 | `article.thumbnail_url` fallback saat `thumbnail` null tidak memakai `via.placeholder.com` | Gagal (masih `via.placeholder.com`) | Passed |
| 3 | `article.thumbnail_url` fallback saat file storage tidak ada tidak memakai `via.placeholder.com` | Gagal (masih `via.placeholder.com`) | Passed |
| 4 | `articleblock.media_url` fallback saat `media_path` null tidak memakai `via.placeholder.com` | Gagal (masih `via.placeholder.com`) | Passed |
| 5 | `articleblock.media_url` fallback saat file storage tidak ada tidak memakai `via.placeholder.com` | Gagal (masih `via.placeholder.com`) | Passed |

**Bukti:** `evidence/MR-ADP-01/before-fail.txt`, `evidence/MR-ADP-01/after-pass.txt`

---

## MR-ADP-02 — Ketahanan API Eksternal & Error Handling

**File Test:** `tests/Feature/YoutubeResilienceAndOAuthLogTest.php`  
**Branch:** `adapt/MR-ADP-02-youtube-resilience-and-oauth-log` → Merged ke `dev` (PR #24, commit `d2fdf01`)  
**Pembuat Patch:** Adit  
**Status:** QA verified & merged (**7/7 passed**)

| No | Skenario | Kondisi Baseline | Kondisi Setelah Patch |
|---|---|---|---|
| 1 | `YoutubeService` dapat di-resolve dari service container | Gagal (class belum ada) | Passed |
| 2 | `getMixedChannelFeed` mengembalikan array kosong saat API key tidak dikonfigurasi | Gagal (`YoutubeService` not found) | Passed |
| 3 | `getMixedChannelFeed` mengembalikan array kosong saat YouTube API mengembalikan error 500 | Gagal (`YoutubeService` not found) | Passed |
| 4 | `getMixedChannelFeed` tidak menyimpan cache saat semua request API gagal | Gagal (`YoutubeService` not found) | Passed |
| 5 | `getVideoDetails` mengembalikan null saat API key tidak dikonfigurasi | Gagal (`YoutubeService` not found) | Passed |
| 6 | `getVideoDetails` mengembalikan null saat terjadi exception HTTP (timeout simulasi) | Gagal (`YoutubeService` not found) | Passed |
| 7 | `GoogleController` callback tidak menampilkan pesan exception mentah saat OAuth gagal | Passed (expected di baseline) | Passed |

**Bukti:** `evidence/MR-ADP-02/before-fail.txt`, `evidence/MR-ADP-02/after-pass.txt`

---

## MR-ADP-03 — Upgrade Stack & GitHub Actions CI

MR-ADP-03 diimplementasikan dalam dua sub-branch yang keduanya sudah merged ke `dev`:

**Sub-branch 1 — CI Workflow:**  
**Verifikasi:** Workflow `ci.yml` berjalan hijau pada PR #15  
**Branch:** `chore/MR-ADP-03-github-actions-ci` (commit 800117c) → Merged ke `dev` (PR #15, commit 8f5a924)  
**Pembuat Patch:** Aufa  
**Status:** CI passed  
**Bukti:** `evidence/MR-ADP-03/before-fail.txt`, `evidence/MR-ADP-03/after-pass.txt`

**Sub-branch 2 — Upgrade Laravel 13 / PHP 8.4 / NPM:**  
**Branch:** `adapt/MR-ADP-03-php-deps-and-ci` (commit 9caa783) → Merged ke `dev` (via PR #12, commit 8f901cd)  
**Pembuat Patch:** Aufa  
**Status:** Stack upgrade applied (Laravel 13.48.0, PHP ^8.4, Node.js 22)

---

## MR-PRF-01 — Optimasi Query & Pagination

**File Test:** `tests/Feature/QueryAndPaginationTest.php`  
**Branch:** `refactor/MR-PRF-01-pagination-and-query-opt` (@ 2bacc6d, base dev @ 4bffd3d) → Merged ke `dev` (PR #19, commit ec1ba88)  
**Pembuat Patch:** Ariel  
**Status:** QA verified & merged (PR #19, 7/7 passed, suite penuh 39 passed / 139 assertions)

| No | Skenario | Kondisi Baseline | Kondisi Setelah Patch |
|---|---|---|---|
| 1 | Detail kategori memakai paginate(10) + withQueryString; halaman 1 tampil hero/grid/list tanpa pesan "Belum ada artikel." palsu | Gagal (`count()` on null) | Passed |
| 2 | Halaman 2+ detail kategori tetap menampilkan artikel tanpa hero duplikat dan tanpa pesan kosong | Gagal (belum pagination) | Passed |
| 3 | Halaman terbaru memakai paginate(10) + withQueryString dan halaman 2 tampil benar | Gagal (`count()` on null) | Passed |
| 4 | Pagination admin user/kategori/tag mempertahankan query string filter (`search`) | Passed | Passed |
| 5 | Dashboard admin eager-load blocks artikel populer tanpa N+1 query `article_blocks` | Gagal (4 query, seharusnya 1) | Passed |
| 6 | Index artikel admin & penulis: eager-load blocks+tags, query `$articles_blocks` full-table hilang dari view | Gagal (`articles_blocks` masih dikirim) | Passed |
| 7 | show() artikel admin & penulis: relasi termuat (termasuk comments.user) tanpa query artikel redundan | Gagal (2 select artikel, seharusnya 1) | Passed |

**Hasil:** Baseline (`4bffd3d`): **6 failed, 1 passed (17 assertions)** | Setelah patch: **7/7 passed (35 assertions)**. Full suite: **39 passed (139 assertions)**, `npm run build` sukses (vite v7.3.8)  
**Bukti:** `evidence/MR-PRF-01/before-fail.txt`, `evidence/MR-PRF-01/after-pass.txt`

---

## MR-PRF-02 — Deduplikasi Controller & Service

**File Test:** `tests/Feature/ServiceAndFilterableRefactoringTest.php`  
**Branch:** `refactor/MR-PRF-02-service-and-dedup` (@ 6e21cca, base dev @ 4bffd3d) → Merged ke `dev` (PR #21, commit `bccacb4`)  
**Pembuat Patch:** Ariel  
**Status:** QA verified & merged (PR #21, 4/4 passed (38 assertions), suite penuh 36 passed / 142 assertions)

| No | Skenario | Kondisi Baseline | Kondisi Setelah Patch |
|---|---|---|---|
| 1 | Trait `Filterable` menyaring & mengurutkan Article, User, Category, Tag secara seragam (search/category/status/role + sort nama/tanggal) | Passed *(refactoring; `app/Traits/` belum ada)* | Passed |
| 2 | FormRequest artikel memvalidasi field wajib; admin bisa store & destroy artikel dengan cleanup media thumbnail + block image | Passed *(refactoring; `FormRequest` belum ada)* | Passed |
| 3 | `ArticleService` menangani archive/restore (status + `published_at`) dan mempertahankan `existing_media_path` saat update | Passed *(refactoring; `app/Services/` belum ada)* | Passed |
| 4 | `CommentService` mempertahankan otorisasi store/update/delete antara controller admin dan landing (bukan pemilik ditolak, admin boleh moderasi) | Passed *(refactoring; `app/Services/` belum ada)* | Passed |

**Hasil:** Baseline (`4bffd3d`): behavior-preserving refactoring — **4 passed (38 assertions)** (`app/Services/` & `app/Traits/` belum ada di baseline; peningkatan kualitas dibuktikan lewat metrik PHPStan/PhpMetrics/Pint) | Setelah patch: **4/4 passed (38 assertions)**. Full suite: **36 passed (142 assertions)** pada branch PR #21. Audit statis saat PR #21: PHPStan level 5 dari raw ABORTED/48 error menjadi 7 error (seluruhnya kemudian diselesaikan di `MR-ADP-01/02` & PR #25 menjadi **0 errors**); PhpMetrics tuntas (Avg CCN 7 → 4.71 saat PR #21, final **4.70** pasca PR #25).  
**Catatan QA (non-blocking):** `blocks.*.existing_media_path` pada `UpdateArticleRequest` divalidasi hanya sebagai string; disarankan batasi prefix `article-media/` pada iterasi berikutnya.  
**Bukti:** `evidence/MR-PRF-02/before-fail.txt`, `evidence/MR-PRF-02/after-pass.txt`

---

## MR-PRF-03 — Fitur Bookmark

**File Test:** `tests/Feature/BookmarkTest.php`  
**Branch:** `feat/MR-PRF-03-article-bookmark` (@ 100e010, base dev @ 4bffd3d) → Merged ke `dev` (PR #20, commit `133fadb`)  
**Pembuat Patch:** Ariel  
**Status:** QA verified & merged (PR #20, 6/6 passed, suite penuh 38 passed / 128 assertions)

| No | Skenario | Kondisi Baseline | Kondisi Setelah Patch |
|---|---|---|---|
| 1 | Guest tidak bisa akses daftar bookmark maupun toggle bookmark | Gagal (route `profile.bookmark.*` tidak terdefinisi) | Passed |
| 2 | User yang belum onboarding dialihkan ke onboarding saat akses bookmark | Gagal (route tidak terdefinisi) | Passed |
| 3 | User terautentikasi dan onboarded bisa toggle bookmark pada artikel published | Gagal (route `profile.bookmark.toggle` tidak terdefinisi) | Passed |
| 4 | User tidak bisa bookmark artikel draft atau archived | Gagal (route tidak terdefinisi) | Passed |
| 5 | User hanya melihat bookmark miliknya sendiri pada artikel published dan bisa menghapusnya | Gagal (`Class "App\Models\Bookmark" not found`) | Passed |
| 6 | Halaman detail artikel merefleksikan state tombol bookmark untuk user terautentikasi | Gagal (assertion `Simpan Artikel` tidak terpenuhi) | Passed |

**Hasil:** Baseline: BookmarkTest 6 failed (2 assertions, `RouteNotFoundException` / model `Bookmark` tidak ada) | Setelah patch: **6/6 passed**. Full suite: **38 passed (128 assertions)** — suite memuat BookmarkTest dan belum memuat QueryAndPaginationTest milik MR-PRF-01 (perbedaan 38 vs 39 test antar branch, sesuai cakupan masing-masing PR)  
**Bukti:** `evidence/MR-PRF-03/before-fail.txt`, `evidence/MR-PRF-03/after-pass.txt`

---

## Regression Final

**File Test:** `tests/Feature/RegressionSuiteTest.php` (16 test lintas modul: Auth, Onboarding, Komentar, Search, Admin Dashboard) + seluruh suite MR (61 test)  
**Branch:** `test/regression-suite` (di atas `origin/dev` @ `3a08b6b`)  
**Status:** Lulus penuh (**77 passed, 264 assertions, 0 failed, 0 skipped**, durasi `120.25s`)  

| Kode | Skenario Regression | Hasil |
|---|---|---|
| REG-AUTH-01 | User baru dapat mendaftar dengan data valid dan diarahkan ke login | Passed |
| REG-AUTH-02 | Register ditolak saat email sudah terdaftar | Passed |
| REG-AUTH-03 | Login berhasil dengan kredensial valid dan diarahkan ke home | Passed |
| REG-AUTH-04 | Login ditolak dengan password salah | Passed |
| REG-AUTH-05 | Logout berhasil dan session dihapus | Passed |
| REG-ONB-01 | User belum onboarding diarahkan ke onboarding saat akses profil | Passed |
| REG-ONB-02 | User dapat menyelesaikan onboarding dengan role `user` | Passed |
| REG-ONB-03 | User dapat menyelesaikan onboarding dengan role `editor` | Passed |
| REG-COM-01 | User login dapat menambahkan komentar pada artikel published | Passed |
| REG-COM-02 | Guest tidak dapat menambahkan komentar | Passed |
| REG-COM-03 | User hanya dapat menghapus komentar miliknya sendiri | Passed |
| REG-SRC-01 | Pencarian artikel mengembalikan hasil yang relevan | Passed |
| REG-SRC-02 | Pencarian tanpa keyword diarahkan ke halaman home | Passed |
| REG-ADM-01 | Non-admin tidak dapat mengakses dashboard admin | Passed |
| REG-ADM-02 | Admin dapat mengakses dashboard | Passed |
| REG-ADM-03 | Banned user di-logout dan diarahkan ke login saat akses dashboard admin | Passed |

**Bukti:** `evidence/regression-final/after-pass.txt` *(screenshot GitHub Actions CI hijau ditambahkan setelah PR `test/regression-suite` dibuka)*
