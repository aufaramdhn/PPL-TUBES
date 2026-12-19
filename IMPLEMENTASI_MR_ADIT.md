# Implementasi MR-ADP-01 dan MR-ADP-02 (Maintainer Adaptive - Adit)

## Ringkasan Perubahan

Dokumen ini merangkum implementasi dua Modification Request kategori Adaptive yang dikerjakan oleh Adit:
- **MR-ADP-01**: Migrasi konfigurasi YouTube dari env() ke config() dan penggantian placeholder eksternal
- **MR-ADP-02**: Peningkatan ketahanan API eksternal dan error handling

---

## MR-ADP-01: Konfigurasi env() dan Placeholder Eksternal

### Masalah yang Ditemukan (Baseline)

1. **Pemanggilan env() langsung di Controller**:
   - `env('YOUTUBE_API_KEY')` dipanggil langsung di `HomeController.php` dan `VideoController.php`
   - `env('YOUTUBE_CHANNEL_MALAKA')` dan `env('YOUTUBE_CHANNEL_NARASI')` juga dipanggil langsung
   - **Masalah**: Saat `php artisan config:cache` dijalankan di produksi, `env()` mengembalikan `null`

2. **Placeholder eksternal sudah tidak aktif**:
   - `https://via.placeholder.com/...` digunakan di `Article.php` dan `ArticleBlock.php`
   - Service via.placeholder.com sudah tidak reliable/aktif

3. **Template environment tidak lengkap**:
   - `.env.example` tidak memuat variabel Google OAuth, Resend, dan YouTube
   - Developer baru kesulitan setup environment

### Solusi yang Diimplementasikan

#### 1. Update `config/services.php`

Menambahkan konfigurasi YouTube yang mengambil nilai dari environment:

```php
'youtube' => [
    'api_key' => env('YOUTUBE_API_KEY'),
    'channels' => [
        'malaka' => env('YOUTUBE_CHANNEL_MALAKA'),
        'narasi' => env('YOUTUBE_CHANNEL_NARASI'),
    ],
],
```

**Benefit**: Konfigurasi dapat di-cache dengan aman menggunakan `config:cache`

#### 2. Update `.env.example`

Menambahkan dokumentasi lengkap variabel environment:

```env
# Google OAuth
GOOGLE_CLIENT_ID=
GOOGLE_CLIENT_SECRET=
GOOGLE_REDIRECT_URL="${APP_URL}/auth/google/callback"

# Resend Email Service
RESEND_API_KEY=

# YouTube Data API v3
YOUTUBE_API_KEY=
YOUTUBE_CHANNEL_MALAKA=
YOUTUBE_CHANNEL_NARASI=
```

**Benefit**: Developer baru dapat dengan mudah setup environment yang dibutuhkan

#### 3. Buat Placeholder Lokal

Membuat folder `public/images/placeholders/` dengan 4 file SVG:
- `no-image-400x200.svg` - untuk Article thumbnail kosong
- `image-not-found-400x200.svg` - untuk Article thumbnail tidak ditemukan
- `no-image-800x400.svg` - untuk ArticleBlock image kosong
- `image-not-found-800x400.svg` - untuk ArticleBlock image tidak ditemukan

**Benefit**: 
- Tidak bergantung pada service eksternal
- Loading lebih cepat (SVG ringan)
- Dapat dikustomisasi sesuai brand

#### 4. Update `app/Models/Article.php`

Mengubah method `getThumbnailUrlAttribute()`:

**Before**:
```php
return 'https://via.placeholder.com/400x200?text=No+Image';
return 'https://via.placeholder.com/400x200?text=Image+Not+Found';
```

**After**:
```php
return asset('images/placeholders/no-image-400x200.svg');
return asset('images/placeholders/image-not-found-400x200.svg');
```

#### 5. Update `app/Models/ArticleBlock.php`

Mengubah method `getMediaUrlAttribute()`:

**Before**:
```php
return 'https://via.placeholder.com/800x400?text=No+Image';
return 'https://via.placeholder.com/800x400?text=Image+Not+Found';
```

**After**:
```php
return asset('images/placeholders/no-image-800x400.svg');
return asset('images/placeholders/image-not-found-800x400.svg');
```

### Impact Analysis MR-ADP-01

| Aspek | Dampak | Tingkat Risiko |
|-------|--------|----------------|
| **Konfigurasi** | Aplikasi dapat di-deploy ke produksi dengan config:cache | ✅ Rendah |
| **Dependencies** | Tidak ada dependency eksternal untuk placeholder | ✅ Rendah |
| **Performance** | SVG lokal lebih cepat dari HTTP request ke via.placeholder.com | ✅ Rendah |
| **Maintenance** | Konfigurasi terpusat di config/services.php | ✅ Rendah |

### File yang Diubah (MR-ADP-01)

1. ✅ `config/services.php` - Tambah konfigurasi YouTube
2. ✅ `.env.example` - Tambah template environment variables
3. ✅ `app/Models/Article.php` - Ganti placeholder ke lokal
4. ✅ `app/Models/ArticleBlock.php` - Ganti placeholder ke lokal
5. ✅ `public/images/placeholders/` - Buat 4 file SVG placeholder

---

## MR-ADP-02: Ketahanan API Eksternal dan Error Handling

### Masalah yang Ditemukan (Baseline)

1. **Tidak ada timeout**:
   - `Http::get()` tidak memiliki timeout
   - Request bisa hang lama jika YouTube API lambat

2. **Error handling tidak ada**:
   - Tidak ada `try-catch` untuk YouTube API
   - Respons gagal tidak di-handle

3. **Respons gagal ter-cache**:
   - Jika API YouTube gagal, `null` atau error ter-cache selama 1 jam
   - User tidak bisa lihat video meski API sudah normal kembali

4. **Duplicate code**:
   - Logika fetch YouTube terduplikasi di `HomeController` dan `VideoController`
   - Maintenance sulit jika ada perubahan logika

5. **Error mentah di OAuth**:
   - `$e->getMessage()` mentah ditampilkan ke user di `GoogleController`
   - Bisa expose informasi sensitif

### Solusi yang Diimplementasikan

#### 1. Buat `app/Services/YoutubeService.php`

Service class dengan fitur lengkap:

**Features**:
- ✅ **Timeout 10 detik** pada setiap HTTP request
- ✅ **Try-catch** comprehensive dengan logging
- ✅ **Conditional caching**: hanya cache jika respons sukses
- ✅ **Error logging** menggunakan Laravel Log
- ✅ **Fallback graceful**: return empty array atau null jika API gagal
- ✅ **Reusable methods**:
  - `getVideoDetails($videoId)` - fetch detail video
  - `getMixedChannelFeed($totalVideos, $videosPerChannel)` - fetch feed dari multiple channels
  - `clearCache()` - clear cache YouTube

**Key Methods**:

```php
public function getVideoDetails(string $videoId): ?array
{
    // Validation
    if (empty($this->apiKey)) {
        Log::warning('YouTube API key not configured');
        return null;
    }

    // Caching dengan conditional
    return Cache::remember($cacheKey, $this->cacheMinutes * 60, function () use ($videoId) {
        try {
            // HTTP request dengan timeout
            $response = Http::timeout($this->timeout)
                ->get('https://www.googleapis.com/youtube/v3/videos', [...]);

            // Check response status
            if ($response->failed()) {
                Log::error('YouTube API failed', [...]);
                return null;
            }

            return $response->json()['items'][0] ?? null;

        } catch (\Exception $e) {
            // Logging error untuk debugging
            Log::error('YouTube API exception', [...]);
            return null;
        }
    });
}
```

**Benefit**:
- Code reusability
- Centralized error handling
- Easy to test
- Easy to maintain

#### 2. Update `app/Http/Controllers/Landing/HomeController.php`

**Changes**:
- Inject `YoutubeService` via constructor
- Replace duplicate YouTube fetch logic dengan service call
- Hapus import `Http` dan `Cache` yang tidak terpakai

**Before**:
```php
$youtubeVideos = Cache::remember('youtube_feed_mixed_home', 3600, function () {
    $apiKey = env('YOUTUBE_API_KEY');
    $channels = [...];
    // 30+ lines duplicate logic
});
```

**After**:
```php
protected YoutubeService $youtubeService;

public function __construct(YoutubeService $youtubeService)
{
    $this->youtubeService = $youtubeService;
}

public function index()
{
    // ... other code ...
    $youtubeVideos = $this->youtubeService->getMixedChannelFeed(10, 5);
    // ... other code ...
}
```

**Benefit**: Code jauh lebih clean dan maintainable

#### 3. Update `app/Http/Controllers/Landing/VideoController.php`

**Changes**:
- Inject `YoutubeService` via constructor
- Replace duplicate YouTube fetch logic
- Tambahkan user-friendly error message jika video tidak ditemukan

**Before**:
```php
$currentVideo = Cache::remember('video_' . $videoId, 3600, function () use ($apiKey, $videoId) {
    $response = Http::get(...);
    return $response->json()['items'][0] ?? null;
});

if (!$currentVideo) {
    return redirect('/');
}
```

**After**:
```php
protected YoutubeService $youtubeService;

public function __construct(YoutubeService $youtubeService)
{
    $this->youtubeService = $youtubeService;
}

public function show($videoId)
{
    $currentVideo = $this->youtubeService->getVideoDetails($videoId);

    if (!$currentVideo) {
        return redirect('/')
            ->with('error', 'Video tidak ditemukan atau YouTube API sedang tidak tersedia.');
    }
    // ... other code ...
}
```

**Benefit**: Error message lebih informatif untuk user

#### 4. Update `app/Http/Controllers/Auth/GoogleController.php`

**Changes**:
- Tambah import `Illuminate\Support\Facades\Log`
- Log error lengkap dengan trace untuk debugging
- Tampilkan pesan error yang aman ke user

**Before**:
```php
catch (\Exception $e) {
    return redirect('/login')->with('error', 'Error: ' . $e->getMessage());
}
```

**After**:
```php
catch (\Exception $e) {
    // Log the actual error for debugging
    Log::error('Google OAuth callback failed', [
        'error' => $e->getMessage(),
        'trace' => $e->getTraceAsString()
    ]);

    // Return user-friendly error message
    return redirect('/login')
        ->with('error', 'Terjadi kesalahan saat login dengan Google. Silakan coba lagi.');
}
```

**Benefit**:
- Developer bisa debug dari log
- User tidak melihat error teknis yang membingungkan
- Tidak expose informasi sensitif

### Impact Analysis MR-ADP-02

| Aspek | Dampak | Tingkat Risiko |
|-------|--------|--|----------------|
| **Reliability** | Aplikasi tetap berjalan meski YouTube API down | ✅ Rendah |
| **Performance** | Timeout mencegah request hang | ✅ Rendah |
| **Maintainability** | Logic terpusat di YoutubeService | ✅ Rendah |
| **Security** | Error sensitif tidak ter-expose ke user | ✅ Rendah |
| **Debugging** | Semua error ter-log dengan detail | ✅ Rendah |
| **User Experience** | Error message lebih user-friendly | ✅ Rendah |

### File yang Diubah (MR-ADP-02)

1. ✅ `app/Services/YoutubeService.php` - **BARU**: Service class untuk YouTube API
2. ✅ `app/Http/Controllers/Landing/HomeController.php` - Gunakan YoutubeService
3. ✅ `app/Http/Controllers/Landing/VideoController.php` - Gunakan YoutubeService
4. ✅ `app/Http/Controllers/Auth/GoogleController.php` - Safe error handling

---

## Statistik Perubahan Keseluruhan

```
 .env.example                                     | 13 ++++++
 app/Http/Controllers/Auth/GoogleController.php   | 10 ++++-
 app/Http/Controllers/Landing/HomeController.php  | 41 ++++--------------
 app/Http/Controllers/Landing/VideoController.php | 54 +++++-------------------
 app/Models/Article.php                           |  4 +-
 app/Models/ArticleBlock.php                      |  4 +-
 config/services.php                              |  8 ++++
 7 files changed, 53 insertions(+), 81 deletions(-)
```

**Reduction**: -28 lines net (menghapus duplicate code)

**New Files**:
- `app/Services/YoutubeService.php` (~180 lines)
- `public/images/placeholders/*.svg` (4 files)

---

## Testing Checklist

### Manual Testing untuk MR-ADP-01

- [ ] Jalankan `php artisan config:cache`
- [ ] Verifikasi `config('services.youtube.api_key')` mengembalikan nilai yang benar
- [ ] Akses halaman home tanpa YOUTUBE_API_KEY di .env
- [ ] Verifikasi placeholder SVG lokal muncul untuk artikel tanpa thumbnail
- [ ] Verifikasi placeholder SVG lokal muncul untuk image block yang tidak ditemukan

### Manual Testing untuk MR-ADP-02

- [ ] Set YOUTUBE_API_KEY yang invalid/kosong
- [ ] Akses halaman home - harus tetap load tanpa error (tanpa video YouTube)
- [ ] Akses halaman video detail dengan ID invalid - harus redirect dengan error message
- [ ] Simulasi timeout dengan network throttling - request tidak hang
- [ ] Trigger error di Google OAuth - user mendapat pesan ramah, error ter-log
- [ ] Check log file untuk memastikan error ter-capture dengan lengkap

### Automated Testing (akan dikerjakan oleh Rafi - QA)

- [ ] Test YoutubeService::getVideoDetails() dengan API key valid
- [ ] Test YoutubeService::getVideoDetails() dengan API key invalid
- [ ] Test YoutubeService::getMixedChannelFeed() dengan channels valid
- [ ] Test YoutubeService::getMixedChannelFeed() dengan channels kosong
- [ ] Test timeout scenario
- [ ] Test cache behavior (success vs failed response)
- [ ] Test GoogleController error handling
- [ ] Test placeholder URLs di Article dan ArticleBlock

---

## Dokumentasi Deployment

### Environment Variables yang Diperlukan

Tambahkan ke `.env` di production:

```env
# Google OAuth (untuk GoogleController)
GOOGLE_CLIENT_ID=your_google_client_id
GOOGLE_CLIENT_SECRET=your_google_client_secret
GOOGLE_REDIRECT_URL=https://yourdomain.com/auth/google/callback

# Resend Email Service (untuk email verification)
RESEND_API_KEY=your_resend_api_key

# YouTube Data API v3 (untuk video feed)
YOUTUBE_API_KEY=your_youtube_api_key
YOUTUBE_CHANNEL_MALAKA=UC...
YOUTUBE_CHANNEL_NARASI=UC...
```

### Setup Instructions

1. Copy `.env.example` ke `.env`
2. Isi semua environment variables
3. Jalankan `php artisan config:cache` untuk cache konfigurasi
4. Jalankan `php artisan optimize` untuk optimize aplikasi
5. Pastikan folder `public/images/placeholders/` ter-deploy dengan benar

---

## Kesimpulan

Kedua MR kategori Adaptive ini berhasil meningkatkan:

1. **Reliability**: Aplikasi lebih tahan terhadap kegagalan API eksternal
2. **Maintainability**: Code lebih modular dan mudah di-maintain
3. **Security**: Error sensitif tidak ter-expose ke user
4. **Performance**: Timeout dan conditional caching meningkatkan performa
5. **Developer Experience**: .env.example lengkap memudahkan onboarding
6. **User Experience**: Error message lebih ramah dan informatif

**Next Steps**:
- Merge branch `adapt/MR-ADP-01-youtube-config-and-placeholder` ke main
- Merge branch `adapt/MR-ADP-02-youtube-resilience-and-oauth-log` ke main
- QA (Rafi) menulis automated test untuk kedua MR
- Update dokumentasi teknis di README.md

---

**Dikerjakan oleh**: Adit (Maintainer Adaptive)  
**Tanggal**: 18 Desember 2026  
**Status**: ✅ Implementasi Selesai - Siap untuk Review & Testing
