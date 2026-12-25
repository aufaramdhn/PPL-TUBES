# Analisis *Code Smell*, Modification Request (Perfective), & Metrik Kualitas (Before vs After)

**Proyek**: FocusToday (`PPL-TUBES`)  
**Maintainer Perfective**: Ariel Wijaya  
**Baseline Referensi**: Tag `baseline` (`738a758`) / `dev` (`8f901cd`)  
**Kondisi Akhir Referensi**: Final `dev` (`v2.0-maintained`, seluruh 10 MR Corrective, Adaptive, & Perfective telah terintegrasi)

---

## 1. Perbandingan Metrik Kualitas Perangkat Lunak (Before vs After)

Audit statis dijalankan menggunakan **Laravel Pint**, **PHPStan / Larastan (Level 5)**, dan **PhpMetrics (`v3.0.0rc8`)**. Verifikasi `git diff 738a758..8f901cd -- app/ database/ routes/ resources/` menunjukkan **0 baris perubahan kode aplikasi** antara tag `baseline` (`738a758`) dan `dev` (`8f901cd`, yang hanya memperbarui dependensi Laravel 13/PHP 8.4), sehingga pengukuran awal merepresentasikan kode `baseline` secara identik pada toolchain yang seragam. Bukti ekspor mentah dan screenshot dashboard tersimpan di folder [`raw-metrics/`](./raw-metrics/).

| Metrik / Indikator | Before (Baseline `738a758` / `8f901cd`) | After Final (`v2.0-maintained` — seluruh 10 MR) | Keterangan / Perubahan |
| :--- | :--- | :--- | :--- |
| **Laravel Pint (`--test`)** | **FAIL**: **46 file** bermasalah style + **8 file** PHP Parse Error (`app/View/Components/*-*.php`) | **0 Parse Error**; **100% PASS di seluruh `app/`** (`0` file gagal di direktori aplikasi) | File gagal lintas seluruh repo turun **46 -> 21** (hanya menyisakan berkas bawaan di luar `app/`: `bootstrap/`, `config/`, `database/`, `routes/`, dan 3 test) |
| **PHPStan / Larastan (Level 5 — Raw `app/`)** | **ABORTED**: Terhenti oleh *syntax error* pada `app/View/Components/confirm-modal.php` | **TUNTAS** (**0 parse error**, scan seluruh `app/` berhasil) | Penghapusan 8 file komponen rusak membuka pemindaian statis penuh |
| **PHPStan / Larastan (Level 5 — Valid App)** | **48 errors** (saat `*-.php` dikecualikan) | **`0 errors` (`[OK] No errors`)** (**turun 100%**) | Seluruh 48 error baseline selesai setelah `MR-PRF-01..03`, migrasi `env()` ke `config/services.php` (`MR-ADP-01/02`), null-safe `YoutubeService`, dan PHPDoc `AbstractProvider` di `GoogleController` |
| **PhpMetrics — Raw `app/`** | **GAGAL PARSE** (`Syntax error, unexpected '-', expecting '{' on line 9`) | **TUNTAS** (**44** classes / **171** methods) | Analisis berjalan utuh tanpa perlu mengecualikan direktori mana pun |
| **PhpMetrics — Classes / Methods** | **30** classes / **105** methods (`--exclude="Components"`) | **40** classes / **163** methods (`--exclude="Components"`; **44 / 171** pada raw `app/`) | Bertambah class modular (`ArticleFormRequest`, `StoreArticleRequest`, `UpdateArticleRequest`, `ArticleService`, `CommentService`, `YoutubeService`, `Bookmark`, `BookmarkController`, `Filterable`, `IsEditor`, `ArticleContentSanitizer`) |
| **PhpMetrics — Lines of Code (LOC / LLOC)** | **1,225** LOC / **1,217** LLOC (Comment lines: **8**) | **1,791** LOC / **1,428** LLOC (Comment lines: **363**; raw `app/`: **1,863 LOC / 1,472 LLOC / 391 komentar**) | Duplikasi dihapus sambil menambah fitur (`Bookmark`, `YoutubeService`, sanitasi XSS) dan PHPDoc terstruktur (`Comment weight`: `2.26 -> 22.51`) |
| **PhpMetrics — Avg Cyclomatic Complexity (CCN)** | **7** (Max class CCN: **25** pada kedua controller artikel) | **4.70** raw `app/` (**5.08** excl. Components) | Turun **32,9%** secara rata-rata; max controller artikel turun dari **25 -> 1** (`Admin\ArticleController`) & **7** (`UserArticleController`) |
| **PhpMetrics — Avg Weighted Method Count (WMC)** | **9.5** (Max: **33** pada kedua controller artikel) | **7.55** raw `app/` (**8.10** excl. Components) | Beban method per class menurun signifikan setelah ekstraksi ke Service & FormRequest |
| **PhpMetrics — Avg Relative System Complexity** | **88.67** | **49.07** raw `app/` (**53.93** excl. Components) | Turun **44,7%** secara sistem |
| **PhpMetrics — Lack of Cohesion of Methods (LCOM)** | **3.27** (Max: **9** pada kedua controller artikel) | **2.66** raw `app/` (**2.73** excl. Components) | Kohesi meningkat; LCOM `Admin\ArticleController` turun **9 -> 3** dan `UserArticleController` turun **9 -> 2** |
| **PhpMetrics — Maintainability Index (MI) terendah** | **28.07** (`Admin\ArticleController`) & **28.06** (`UserArticleController`) | **59.67** (`Admin\ArticleController`) & **59.14** (`UserArticleController`) | MI kedua controller artikel **naik >2× lipat**; MI model naik dari `35–45` menjadi **83–109** |
| **PhpMetrics — Violations** | **0 Critical, 7 Errors, 3 Warnings** | **0 Critical, 1 Error, 4 Warnings** | **Error turun 7 -> 1** (**−85,7%**; hanya tersisa 1 Error di `GoogleController`, **0 Error** di seluruh Service, Model, Trait, dan Controller lainnya) |
| **Automated Test Suite (`Pest`)** | **2 passed** (skeleton bawaan Laravel) | **61 passed (224 assertions)**, **0 failed** | Mencakup seluruh 10 MR (`MR-COR-01..04`, `MR-ADP-01..03`, `MR-PRF-01..03`) |

### Rincian Kelas Paling Kompleks & Modul Baru pada Kondisi *Before* vs *After* (PhpMetrics)

| Kelas | Before (`LLOC / CCN / WMC / LCOM / MI`) | After Final (`LLOC / CCN / WMC / LCOM / MI`) | Perubahan & Status Violations (`After`) |
| :--- | :---: | :---: | :--- |
| `App\Http\Controllers\Admin\ArticleController` | `118 / 25 / 33 / 9 / 28.07` | **`59 / 1 / 10 / 3 / 59.67`** | CCN **−96%**, MI **+31.60**, **0 Error / 0 Warning** *(Error & Warning hilang)* |
| `App\Http\Controllers\Landing\UserArticleController` | `118 / 25 / 33 / 9 / 28.06` | **`69 / 7 / 16 / 2 / 59.14`** | CCN **−72%**, MI **+31.08**, **0 Error / 0 Warning** *(Error & Warning hilang)* |
| `App\Models\Article` | `82 / 16 / 23 / 6 / 35.90` | **`72 / 8 / 19 / 8 / 83.24`** | CCN **−50%**, MI **+47.34**, Error *Too complex method code* hilang *(termasuk relasi Bookmark)* |
| `App\Models\User` | `55 / 14 / 16 / 3 / 40.21` | **`56 / 5 / 13 / 6 / 85.41`** | CCN **−64%**, MI **+45.20**, Error *Too complex method code* hilang *(termasuk relasi Bookmark & role helper)* |
| `App\Http\Controllers\Landing\ProfileController` | `78 / 13 / 20 / 8 / 36.83` | **`76 / 14 / 20 / 7 / 51.71`** | MI naik **+14.88**, LCOM `8 -> 7`, dead method `articleIndex()` dihapus |
| `App\Models\Category` | `40 / 11 / 12 / 2 / 45.44` | **`14 / 1 / 2 / 2 / 109.64`** | CCN **−91%**, LLOC **−65%**, MI **+64.20**, **0 Violations** |
| `App\Models\Tag` | `40 / 11 / 12 / 2 / 45.37` | **`14 / 1 / 2 / 2 / 108.78`** | CCN **−91%**, LLOC **−65%**, MI **+63.41**, **0 Violations** |
| `App\Http\Controllers\Landing\HomeController` | *(Memanggil `env()` & HTTP YouTube langsung)* | **`58 / 7 / 9 / 3 / 39.46`** | Delegasi ke `YoutubeService`, dead method `getArticlesByCategory()` dihapus, **0 Larastan error** |
| `App\Http\Controllers\Landing\VideoController` | *(Memanggil `env()` & HTTP YouTube langsung)* | **`21 / 2 / 2 / 1 / 55.82`** | Delegasi ke `YoutubeService`, **0 Violations**, **0 Larastan error** |
| `App\Http\Controllers\Landing\BookmarkController` *(Baru)* | — | **`26 / 2 / 4 / 3 / 89.32`** | Fitur Bookmark (`MR-PRF-03`), **0 Violations**, **0 Larastan error** |
| `App\Models\Bookmark` *(Baru)* | — | **`14 / 1 / 2 / 1 / 104.82`** | Entitas baru `bookmarks` (`MR-PRF-03`), **0 Violations** |
| `App\Services\ArticleService` *(Baru)* | — | **`117 / 31 / 44 / 6 / 65.52`** | Menyatukan logika CRUD artikel; MI `65.52` *(1 Warning Halstead; 0 Error)* |
| `App\Services\CommentService` *(Baru)* | — | **`25 / 4 / 6 / 3 / 90.32`** | Menyatukan logika komentar Admin & Landing; **0 Violations** |
| `App\Services\YoutubeService` *(Baru — `MR-ADP-02`)* | — | **`84 / 17 / 21 / 2 / 68.24`** | Integrasi YouTube resilient + null-safe config & pemisahan `fetchChannelVideos()`; **0 Violations**, **0 Larastan error** |
| `App\Traits\Filterable` *(Baru)* | — | **`62 / 14 / 20 / 1 / 80.01`** | Menghilangkan 4 salinan `scopeFilter()`; **0 Error** |
| `App\Http\Controllers\Auth\GoogleController` | `62 / 11 / 14 / 4 / 39.97` | **`64 / 11 / 14 / 4 / 55.57`** | MI naik **+15.60** setelah logging aman (`MR-ADP-02`) & PHPDoc `AbstractProvider` (**0 Larastan error**); tersisa 1 Error kompleksitas `callback()` |

---

## 2. Katalog *Code Smell* (Baselines & Temuan Alat)

| ID | Jenis *Code Smell* | Lokasi Kode di Baseline | Dampak & Penjelasan Masalah | MR Penyelesaian |
| :--- | :--- | :--- | :--- | :--- |
| **CS-01** | **Duplicate Code** *(Controller Artikel)* | `app/Http/Controllers/Admin/ArticleController.php` (236 baris) vs `app/Http/Controllers/Landing/UserArticleController.php` (236 baris) | Logika validasi `store`/`update`, transaksi DB, slug generator, upload & hapus thumbnail/media, `ArticleBlock`, `archive()`, dan `restore()` disalin identik (keduanya tercatat `LLOC 118, CCN 25, WMC 33, LCOM 9, MI ~28.07`). Memicu risiko *Shotgun Surgery* saat ada perbaikan bug. | `MR-PRF-02` |
| **CS-02** | **Duplicate Code** *(Controller Komentar)* | `app/Http/Controllers/Admin/CommentController.php` (62 baris) vs `app/Http/Controllers/Landing/DetailArtikelController.php` (68 baris) | Method `store()`, `update()`, dan `destroy()` untuk komentar digandakan hampir persis pada dua controller berbeda. | `MR-PRF-02` |
| **CS-03** | **Duplicate Code** *(Model `scopeFilter`)* | `app/Models/Article.php`, `User.php`, `Category.php`, dan `Tag.php` | Logika filter rentang tanggal (`start_date`, `end_date`) dan pengurutan `switch ($sort)` diulang identik di 4 model (`scopeFilter` menyumbang `CCN 12` dan menyebabkan seluruh 4 model terkena violation *Too complex method code*). | `MR-PRF-02` |
| **CS-04** | **Fat Controller & Long Method** *(Low Cohesion)* | `Admin\ArticleController::update()` (`CCN 13`), `UserArticleController::update()` (`CCN 13`), `ProfileController::update()` | Controller mencampur HTTP request validation, otorisasi, manipulasi `Storage::disk('public')`, dan transaksi DB. Nilai `LCOM = 9` menandakan rendahnya kohesi antar method di controller artikel. | `MR-PRF-02` |
| **CS-05** | **Dead Code & Broken Unused Classes** | 1) **8 file PHP component rusak sintaks**: `app/View/Components/{confirm-modal,filter-bar,layout-admin,layout-auth,layout-base,layout-user,sidebar-profile,table-action}.php`<br>2) `use Laravel\Sanctum\HasApiTokens;` di `app/Models/User.php` (`L5`)<br>3) `HomeController::getArticlesByCategory()` (`L173-182`)<br>4) `ProfileController::articleIndex()` (`L21-25`)<br>5) `app/Http/Middleware/CekVerifikasiEmail.php` | 8 file class dengan tanda `-` pada nama class (`class confirm-modal`) gagal di-parse PHP/Pint/PHPStan/PhpMetrics sementara Blade memakai *anonymous component*; import `HasApiTokens` tidak terpakai (Sanctum tidak terpasang); method `getArticlesByCategory()`, `ProfileController::articleIndex()`, dan middleware `CekVerifikasiEmail` tidak pernah dipanggil. | `MR-PRF-02` |
| **CS-06** | **Inefficient Query, Unbounded Fetch, & Missing Pagination** | 1) `DetailKategoriController::show()` & `terbaru()` memakai `->get()` tanpa `paginate()` & tanpa `with('blocks')`<br>2) `Admin\ArticleController::index()` (`L34`) & `UserArticleController::index()` (`L36`) memanggil `Article::with('blocks')->get()` tak terpakai<br>3) `show()` di kedua controller artikel memanggil `$article->load(...)->where('id', ...)->firstOrFail()`<br>4) `UserController`, `CategoryController`, `TagController` `paginate(10)` tanpa `->withQueryString()`<br>5) `DashboardController::index()` (`L25`) tidak eager-load `blocks` | Memuat seluruh isi tabel artikel/blok ke memori tanpa batas, membuang hasil `load()`, memicu N+1 query saat render ringkasan blok, serta berpotensi menghilangkan filter saat ganti halaman paginasi. | `MR-PRF-01` |
| **CS-07** | **Style Violations & Missing Type Hints** | 46 file Pint fail; 48 error Larastan Level 5; hanya 8 baris komentar (`avgCommentWeight: 2.26`) | Method relasi model belum punya return type hints (`BelongsTo`, `HasMany`, `BelongsToMany`), menyulitkan static analysis dan pemahaman kode oleh maintainer baru. | `MR-PRF-02` |

---

## 3. Daftar Modification Request (Perfective) & Taksonomi

| Kode MR | Branch | Klasifikasi Swanson (Intention) | Klasifikasi Chapin (Evidence-based) | Deskripsi Perubahan & Target |
| :--- | :--- | :--- | :--- | :--- |
| **MR-PRF-01** | `refactor/MR-PRF-01-pagination-and-query-opt` | **Perfective** | **Performance** (`C-3`), **Groomative** (`C-1`) | Menambahkan pagination pada kategori & terbaru (`paginate(10)->withQueryString()` + eager load `blocks`), memperbaiki tampilan halaman 2+ di `detail-kategori.blade.php`, menambah `withQueryString()` pada pagination admin, menambah `with('blocks')` di `DashboardController`, serta menghapus query mubazir `$articles_blocks` dan menyederhanakan `show()` pada kedua controller artikel. |
| **MR-PRF-02** | `refactor/MR-PRF-02-service-and-dedup` | **Perfective** | **Groomative** (`C-1`), **Preventive** (`C-2`), **Updative** (`B-2`) | Mengekstrak `StoreArticleRequest`, `UpdateArticleRequest`, `ArticleService`, `CommentService`, dan Trait `Filterable`; membersihkan dead code (8 component rusak, `HasApiTokens`, `getArticlesByCategory`, `CekVerifikasiEmail`); menambah return type relasi model agar bersih di Larastan; merapikan standar kode via Laravel Pint. |
| **MR-PRF-03** | `feat/MR-PRF-03-article-bookmark` | **Perfective** *(Enhancement)* | **Enhancive** (`D-3`), **Updative** (`B-2`) | Menambah fitur Bookmark Artikel untuk pengguna yang sudah terverifikasi & onboarded: migrasi tabel `bookmarks`, model `Bookmark`, relasi di `User` & `Article`, `BookmarkController`, routes `profile.bookmark.*`, tombol toggle di detail artikel, dan halaman daftar bookmark di profil. |

---

## 4. Impact Analysis & Analisis Ketergantungan (*Sequential Dependency*)

1. **Ketergantungan Terhadap Gelombang 1 (`MR-COR-02` & `MR-COR-03` → `MR-PRF-02`)**:
   - `MR-COR-02` mengubah proteksi IDOR & mempertahankan `user_id` asli pada `UserArticleController` dan `Admin\ArticleController`.
   - `MR-COR-03` mengamankan sanitasi HTML terhadap Stored XSS pada blok konten artikel.
   - Sesuai prinsip *Sequential Dependency Analysis* (Materi Refactoring) dan *Behavior Preservation*, **`MR-PRF-02` wajib dimulai/di-rebase dari `dev` setelah `MR-COR-02` dan `MR-COR-03` merge**, sehingga ekstraksi ke `ArticleService` dan `FormRequest` tidak menghilangkan perbaikan keamanan Gelombang 1.
2. **Dampak `MR-PRF-01`**:
   - Perubahan tipe data di `DetailKategoriController` dari `Collection` menjadi `LengthAwarePaginator` mengharuskan `resources/views/pages/detail-kategori.blade.php` membedakan kondisi kosong (`$articles->isEmpty()`) dengan halaman 2+ (ketika `$heroArticle` bernilai `null`), serta merender `<x-pagination :paginator="$articles" />`.
3. **Dampak `MR-PRF-03`**:
   - Menambah entitas baru `bookmarks` (`unique(user_id, article_id)`, `cascadeOnDelete`), memperluas relasi model `User` & `Article`, menambah route di grup `auth -> verified -> onboarded` (`routes/web.php`), dan memperbarui UI `detail-artikel.blade.php` serta `sidebar-profile.blade.php`.
   - Dilindungi oleh `tests/Feature/BookmarkTest.php` (6 feature test), `tests/Feature/QueryAndPaginationTest.php` (7 feature test), dan `tests/Feature/ServiceAndFilterableRefactoringTest.php` (4 feature test), dengan keseluruhan suite **61 passed (224 assertions)** pada kondisi akhir `dev`.
4. **Penyelarasan Akhir Pasca-Adaptive (`MR-ADP-01` & `MR-ADP-02`)**:
   - Menambahkan pengaman *null-safe casting* di `YoutubeService::__construct()` (`(string) (config('services.youtube.api_key') ?? '')` dan validasi array `channels`) agar tidak melempar `TypeError` saat `YOUTUBE_API_KEY` belum disetel di `.env`.
   - Menghapus cabang dead check `empty($channelId)` (sudah terfilter `array_filter`), mengekstrak helper privat `fetchChannelVideos()` (menghilangkan violation *Too complex method code* pada `YoutubeService`), menambahkan PHPDoc `@var AbstractProvider` di `GoogleController::callback()`, serta merapikan gaya kode 4 berkas Adaptive lewat Laravel Pint sehingga **`app/` 100% lulus Pint** dan **Larastan Level 5 mencapai `0 errors` (`[OK] No errors`)**.
