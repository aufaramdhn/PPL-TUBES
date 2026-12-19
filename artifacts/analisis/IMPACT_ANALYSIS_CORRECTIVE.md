# Modification Request & Impact Analysis (Corrective)

**Proyek**: FocusToday (`PPL-TUBES`)  
**Maintainer Corrective**: Alfi (`alfimiftanur`)  
**QA**: Rafi  
**Baseline Referensi**: Tag `baseline` (`738a758`) / `dev` (`8f901cd`, Laravel 13.48 + PHP 8.4, tanpa perubahan kode aplikasi)  
**Kondisi Akhir**: `dev` (`133fadb`, setelah merge MR-COR-01..03 dan refactor MR-PRF-01..03)

---

## 1. Ringkasan

Tiga celah keamanan pada FocusToday ditangani sebagai pemeliharaan **Corrective**. Masing-masing dikerjakan pada branch terpisah dan masuk ke `dev` melalui Pull Request yang telah lolos QA:

| Kode MR | Celah | Prioritas | Issue | Branch | PR | Merge ke `dev` |
| :--- | :--- | :---: | :---: | :--- | :---: | :---: |
| **MR-COR-01** | Privilege escalation & inkonsistensi role | **Kritis** | #1 | `fix/MR-COR-01-role-escalation` | #14 | `aac9f2b` |
| **MR-COR-02** | IDOR artikel & hilangnya penulis asli | **Tinggi** | #2 | `fix/MR-COR-02-article-idor` | #16 | `a5d0c8f` |
| **MR-COR-03** | Stored XSS pada konten artikel | **Tinggi** | #3 | `fix/MR-COR-03-stored-xss` | #17 | `4bffd3d` |

Setiap MR mengikuti *Change Mini-Cycle*: **Change Request**, lalu **Analyze & Plan (Impact Analysis)**, **Implement**, **Verify & Validate** (test gagal di baseline dan lulus setelah patch), dan terakhir **Documentation** (dokumen ini).

---

## 2. Request Modification (Corrective)

### MR-COR-01: Privilege Escalation & Inkonsistensi Role

| Atribut | Isi |
| :--- | :--- |
| **Kategori** | Corrective (keamanan: kontrol akses) |
| **Prioritas** | Kritis |
| **Lokasi** | `app/Http/Controllers/Landing/ProfileController.php` (`update`), `routes/web.php`, `app/Http/Controllers/Auth/OnboardingController.php`, `resources/views/onboarding/setup.blade.php` |
| **Masalah** | (1) Validasi `role` di `ProfileController::update()` menerima `admin,editor,user` untuk siapa saja. Pembatasan hanya dilakukan di UI dengan menyembunyikan opsi Admin. (2) Route manajemen artikel `/profile/artikel/*` hanya dijaga `auth`, `verified`, dan `onboarded`, tanpa cek role. (3) Onboarding menyimpan role `viewer`, sedangkan bagian lain aplikasi memakai `user`. |
| **Skenario serangan** | User biasa mengirim `PATCH /profile/update` dengan `role=admin` (misalnya lewat DevTools atau curl). Role langsung tersimpan sebagai `admin` sehingga seluruh dashboard admin terbuka. User ber-role `user` juga bisa membuka `/profile/artikel/tambah` lewat URL langsung. |
| **Rencana perbaikan** | Batasi nilai role di backend (non-admin hanya `user`/`editor`), tambahkan middleware role editor pada route artikel, dan selaraskan `viewer` menjadi `user`. |

### MR-COR-02: IDOR Artikel & Preservasi `user_id` Penulis Asli

| Atribut | Isi |
| :--- | :--- |
| **Kategori** | Corrective (keamanan: otorisasi objek / IDOR) |
| **Prioritas** | Tinggi |
| **Lokasi** | `app/Http/Controllers/Landing/UserArticleController.php`, `app/Http/Controllers/Admin/ArticleController.php` (`update`) |
| **Masalah** | (1) `show`, `edit`, `update`, `destroy`, `archive`, dan `restore` di area profil tidak memeriksa kepemilikan artikel. (2) `update()` di kedua controller menimpa `user_id` dengan `Auth::id()`. (3) `archive()` di profil tidak mengosongkan `published_at` seperti di admin. (4) *Temuan saat pengujian:* `UserArticleController::show()` selalu error 500 karena view `pages.detail-artikel` membutuhkan `$recommendations`. |
| **Skenario serangan** | Editor A mengganti ID/slug di URL `/profile/artikel/edit/{id}` menjadi milik editor B, lalu bisa mengedit, menghapus, mengarsipkan, memulihkan, atau melihat draft B. Setiap edit oleh admin memindahkan kepemilikan artikel ke admin, sehingga penulis asli kehilangan artikelnya. |
| **Rencana perbaikan** | Tambahkan otorisasi kepemilikan (respons 403) pada keenam aksi, pertahankan `user_id` asli saat update, dan selaraskan perilaku `archive()`/`show()`. |

### MR-COR-03: Stored XSS pada Konten Blok Artikel

| Atribut | Isi |
| :--- | :--- |
| **Kategori** | Corrective (keamanan: injeksi skrip) |
| **Prioritas** | Tinggi |
| **Lokasi** | `resources/views/pages/detail-artikel.blade.php`, `resources/views/admin/artikel/detail-artikel.blade.php`, jalur simpan konten di kedua controller artikel |
| **Masalah** | Konten blok dirender dengan `{!! $block->content !!}` tanpa sanitasi, dan disimpan apa adanya dari request (validasi hanya `nullable\|string`). Editor Quill hanya membatasi format di sisi browser. |
| **Skenario serangan** | Editor menyimpan konten berisi `<script>`, `<img src=x onerror=...>`, atau `<a href="javascript:...">` lewat request langsung. Skrip tereksekusi di browser setiap pembaca, **termasuk admin** saat membuka detail artikel di dashboard, sehingga berpotensi membajak sesi atau melakukan aksi atas nama admin. |
| **Rencana perbaikan** | Sanitasi HTML berbasis allowlist sebelum disimpan maupun sebelum dirender. |

---

## 3. Impact Analysis

### 3.1 MR-COR-01

**Keputusan desain: field `role` tetap dipertahankan di `ProfileController::update()`.**

Admin **tidak memiliki fitur edit user**. `Admin/UserController` hanya menyediakan tambah, hapus, ban, kirim ulang verifikasi, dan laporan PDF. Satu-satunya jalan bagi user untuk berpindah dari Viewer (`user`) ke Editor adalah form profilnya sendiri. Kalau field `role` dihapus dari `update()`, akun Viewer akan **terkunci selamanya** dan tidak pernah bisa menulis artikel, dan akun Editor tidak bisa kembali menjadi Viewer. Karena itu celahnya ditutup dengan **membatasi nilai yang boleh dikirim di backend**, bukan dengan menghapus field:

- User non-admin hanya boleh memilih `user` atau `editor` (`User::SELF_ASSIGNABLE_ROLES`). Kiriman `role=admin` ditolak dengan pesan validasi *"Role yang dipilih tidak diizinkan."*
- Admin hanya boleh mengirim `admin` (sesuai hidden input pada form), sehingga admin tidak bisa tanpa sengaja menurunkan role dirinya sendiri lewat form profil.

**Perubahan:**

| File | Perubahan |
| :--- | :--- |
| `app/Models/User.php` | Konstanta `ROLE_ADMIN`, `ROLE_EDITOR`, `ROLE_USER`, `SELF_ASSIGNABLE_ROLES`, dan helper `canManageArticles()` |
| `app/Http/Controllers/Landing/ProfileController.php` | Validasi `role` dengan `Rule::in()` sesuai role saat ini |
| `app/Http/Middleware/IsEditor.php` *(baru)* | Tolak 403 jika role bukan `editor`/`admin` |
| `bootstrap/app.php` | Alias middleware `editor` |
| `routes/web.php` | Grup `profile/artikel` diberi middleware `editor` |
| `app/Http/Controllers/Auth/OnboardingController.php` | Validasi `Rule::in(User::SELF_ASSIGNABLE_ROLES)` (sebelumnya `editor,viewer`) |
| `resources/views/onboarding/setup.blade.php` | Opsi "Pembaca" mengirim `user` |
| `database/migrations/2026_12_18_151608_normalize_viewer_role_to_user_in_users_table.php` *(baru)* | Normalisasi data lama `viewer` menjadi `user` |

**Dampak tidak langsung & risiko:**
- Editor yang beralih ke `user` langsung kehilangan akses ke `/profile/artikel` (403). Ini perilaku yang diharapkan.
- Admin tetap bisa membuka `/profile/artikel`, konsisten dengan menu sidebar yang memang tampil untuk admin.
- Migrasi data **tidak dapat dibalik** (`down()` kosong) karena setelah dinormalisasi, `viewer` tidak bisa dibedakan dari `user`. Risikonya rendah karena maknanya sama.
- Tidak ada perubahan skema tabel. Deployment wajib menjalankan `php artisan migrate`.

### 3.2 MR-COR-02

**Keputusan desain:**
- Satu titik otorisasi kepemilikan, `authorizeOwnership()` (`abort_unless($article->user_id === Auth::id(), 403)`), dipanggil di awal keenam aksi. Perbandingan memakai cast `(int)` agar aman terhadap perbedaan tipe data dari driver database.
- Area `/profile/artikel` bersifat **owner-only, termasuk untuk admin**. Admin tetap mengelola artikel siapa pun melalui `/dashboard/artikel` yang dijaga middleware `admin`.
- `user_id` dihapus dari data `update()` di kedua controller. `store()` tetap mengisi `user_id = Auth::id()` karena pembuat artikel memang penulisnya.
- `show()` di profil diperlakukan sebagai pratinjau penulis: rekomendasi dan artikel terkait dikirim sebagai koleksi kosong, dan `views` tidak bertambah.

**Perubahan:**

| File | Perubahan |
| :--- | :--- |
| `app/Http/Controllers/Landing/UserArticleController.php` | `authorizeOwnership()` di 6 aksi, hapus penimpaan `user_id`, `archive()` mengosongkan `published_at`, `show()` mengirim variabel yang dibutuhkan view |
| `app/Http/Controllers/Admin/ArticleController.php` | Hapus penimpaan `user_id` di `update()` |

**Dampak tidak langsung & risiko:**
- Tidak ada perubahan route, skema, maupun view.
- Artikel yang **sudah terlanjur** berpindah pemilik di baseline tidak bisa dipulihkan otomatis karena riwayat penulis asli tidak tersimpan.
- Bersama MR-COR-01, kontrol akses artikel menjadi **dua lapis**: lapis role (middleware `editor`) dan lapis objek (kepemilikan).

### 3.3 MR-COR-03

**Keputusan desain:**
- Memakai library **`symfony/html-sanitizer`** (^8.2), bukan regex buatan sendiri. Library ini dirawat tim Symfony, berbasis parser HTML5, dan selaras dengan paket Symfony 8 yang sudah dipakai Laravel 13.
- **Allowlist** mengikuti toolbar Quill pada form artikel: `p`, `br`, `strong`/`b`, `em`/`i`, `u`, `s`, `ol`/`ul`/`li[data-list]`, dan `a[href,target]`, ditambah `h2`, `h3`, `blockquote`. Skema link hanya `http`, `https`, dan `mailto`. Semua `<a>` dipaksa memakai `rel="noopener noreferrer"`. Elemen dan atribut lain (`<script>`, `<iframe>`, `on*`, `style`, `javascript:`) dibuang.
- **Dua lapis** sesuai kriteria issue:
  1. *Sebelum simpan:* mutator `ArticleBlock::setContentAttribute()`. Satu titik yang mencakup semua jalur (form user, form admin, seeder) tanpa mengubah controller.
  2. *Sebelum render:* accessor `safe_content`, dan view memakai `{!! $block->safe_content !!}`. Lapis ini melindungi data lama yang tersimpan sebelum patch tanpa perlu migrasi data.
- Batas input sanitizer dinaikkan dari 20.000 byte (bawaan Symfony, yang **memotong input tanpa peringatan**) menjadi 1.000.000 byte. Sudah diuji dengan konten 65 KB dan hasilnya utuh.

**Perubahan:**

| File | Perubahan |
| :--- | :--- |
| `composer.json`, `composer.lock` | Tambah `symfony/html-sanitizer` (hanya paket ini, tanpa upgrade paket lain) |
| `app/Support/ArticleContentSanitizer.php` *(baru)* | Konfigurasi allowlist dan helper `clean()` |
| `app/Models/ArticleBlock.php` | Mutator `content` dan accessor `safe_content` |
| `resources/views/pages/detail-artikel.blade.php` | `{!! $block->safe_content !!}` |
| `resources/views/admin/artikel/detail-artikel.blade.php` | `{!! $block->safe_content !!}` |

**Dampak tidak langsung & risiko:**
- Format di luar allowlist (misalnya `style` inline atau HTML yang ditempel dari situs lain) dibuang saat artikel disimpan ulang. Teksnya tetap ada.
- Teks biasa (data seeder) di-escape ke entitas HTML (`'` menjadi `&#039;`), dan tampilannya di browser tetap sama.
- Ada sedikit overhead sanitasi saat render, hanya di halaman detail. Instance sanitizer dibuat sekali per request.
- Deployment wajib menjalankan `composer install`.

### 3.4 Keterkaitan dengan MR Lain (*Ripple Effect*)

| MR Lain | Keterkaitan | Status di `dev` |
| :--- | :--- | :--- |
| **MR-PRF-02** (refactor Service/FormRequest) | Logika kedua controller artikel dipindahkan ke `ArticleService`, `StoreArticleRequest`, dan `UpdateArticleRequest`. | Perilaku Corrective **tetap terjaga**: `ArticleService::authorizeOwnership()` dipakai di 6 aksi `UserArticleController`, `UpdateArticleRequest::authorize()` memeriksa `canManageArticles()` dan kepemilikan, `ArticleService::updateArticle()` tidak menimpa `user_id`, dan `archiveArticle()` mengosongkan `published_at`. Ketiga test Corrective tetap lulus. |
| **MR-PRF-01** (query & pagination) | Query ulang yang redundant di `show()` sengaja tidak diubah di MR-COR-02 agar tidak tumpang tindih. | Ditangani MR-PRF-01. |
| **MR-ADP-03** (upgrade stack) | `composer.json`/`composer.lock` juga disentuh MR-COR-03. | Merge tanpa konflik. |
| **MR-ADP-01** | `ArticleBlock.php` juga disentuh (`getMediaUrlAttribute`, URL placeholder), tetapi di method yang berbeda. | Tidak ada konflik dengan accessor `safe_content`. |

---

## 4. Kondisi Before vs After

### 4.1 Perilaku Sistem

| Skenario | Before (Baseline) | After (`dev`) |
| :--- | :--- | :--- |
| User mengirim `role=admin` lewat form profil | Role berubah menjadi **admin** | Ditolak validasi, role tetap `user` |
| Editor mengirim `role=admin` lewat form profil | Role berubah menjadi **admin** | Ditolak validasi, role tetap `editor` |
| Admin mengirim `role=user` lewat form profil | Admin turun menjadi `user` | Ditolak, role tetap `admin` |
| Role `user` membuka `/profile/artikel` | **200**, bisa membuat artikel | **403** |
| Pilihan "Pembaca" saat onboarding | Tersimpan `viewer` | Tersimpan `user` (`viewer`/`admin` ditolak) |
| Editor A membuka/mengedit/menghapus/arsip/restore artikel editor B | **Berhasil** (200/302) | **403**, data tidak berubah |
| Admin mengedit artikel editor | `user_id` berubah menjadi admin | `user_id` penulis asli tetap |
| Pemilik mengarsipkan artikel di profil | `published_at` tetap terisi | `published_at` dikosongkan (sama dengan admin) |
| Pemilik membuka pratinjau artikel di profil | **Error 500** | 200 |
| Konten berisi `<script>`/`onerror`/`onclick`/`javascript:`/`<iframe>` | Tersimpan dan **tereksekusi** di halaman publik & admin | Dibuang saat simpan, dan data lama disanitasi saat render |
| Format Quill (bold, italic, underline, list, link) | Tampil | Tetap tampil |

### 4.2 Hasil Pengujian Otomatis (Fail-then-Pass)

| Kode MR | File Test | Jumlah Test | Before (baseline) | After (branch MR) | After (`dev` `133fadb`) |
| :--- | :--- | :---: | :---: | :---: | :---: |
| MR-COR-01 | `tests/Feature/RoleEscalationTest.php` | 10 | **6 gagal**, 4 lulus | 10 lulus | 10 lulus |
| MR-COR-02 | `tests/Feature/ArticleOwnershipTest.php` | 10 | **9 gagal**, 1 lulus | 10 lulus | 10 lulus |
| MR-COR-03 | `tests/Feature/ArticleXssSanitizationTest.php` | 5 | **4 gagal**, 1 lulus | 5 lulus | 5 lulus |

Regression seluruh suite pada `dev` `133fadb`: **49 test lulus (201 assertion), 0 gagal**.

Bukti log tersimpan di [`../pengujian/evidence/`](../pengujian/evidence/):

| Kode MR | Before | After (branch MR) | After (`dev`) |
| :--- | :--- | :--- | :--- |
| MR-COR-01 | [`before-patch.txt`](../pengujian/evidence/MR-COR-01/before-patch.txt) | [`after-patch.txt`](../pengujian/evidence/MR-COR-01/after-patch.txt) | [`after-merge-dev.txt`](../pengujian/evidence/MR-COR-01/after-merge-dev.txt) |
| MR-COR-02 | [`before-patch.txt`](../pengujian/evidence/MR-COR-02/before-patch.txt) | [`after-patch.txt`](../pengujian/evidence/MR-COR-02/after-patch.txt) | [`after-merge-dev.txt`](../pengujian/evidence/MR-COR-02/after-merge-dev.txt) |
| MR-COR-03 | [`before-patch.txt`](../pengujian/evidence/MR-COR-03/before-patch.txt) | [`after-patch.txt`](../pengujian/evidence/MR-COR-03/after-patch.txt) | [`after-merge-dev.txt`](../pengujian/evidence/MR-COR-03/after-merge-dev.txt) |

> Path absolut lokal pada log diganti menjadi `<project>`. Log *before* MR-COR-03 memuat dump HTML halaman sebagai bukti payload XSS muncul mentah.

---

## 5. Temuan di Luar Lingkup Corrective (Tindak Lanjut)

| Temuan | Lokasi | Rekomendasi | Diteruskan ke |
| :--- | :--- | :--- | :--- |
| Judul video YouTube dirender dengan `{!! !!}` | `resources/views/pages/home.blade.php` (182, 220), `resources/views/pages/detail-watch.blade.php` (63) | Ganti dengan `{{ }}`. Sumbernya API eksternal, bukan input user, jadi risikonya lebih rendah. | Adit (MR-ADP-01/02) |
| `ArticleFactory` memakai `fake()->realText()` yang kehabisan memori (128 MB) di test | `database/factories/ArticleFactory.php` | Ganti dengan `fake()->sentence()`. Test Corrective memakai `Article::forceCreate()` sebagai gantinya. | Rafi (regression suite) |
