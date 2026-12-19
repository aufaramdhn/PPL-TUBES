<?php

namespace App\Models;

use App\Support\ArticleContentSanitizer;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

/**
 * Model blok konten (teks atau gambar) penyusun artikel.
 */
class ArticleBlock extends Model
{
    use HasFactory;

    protected $fillable = ['article_id', 'type', 'content', 'media_path', 'position'];

    /**
     * Artikel induk pemilik blok ini.
     *
     * @return BelongsTo<Article, $this>
     */
    public function article(): BelongsTo
    {
        return $this->belongsTo(Article::class);
    }

    /**
     * MR-COR-03: sanitasi konten sebelum disimpan (semua jalur: user, admin, seeder).
     */
    public function setContentAttribute(?string $value): void
    {
        $this->attributes['content'] = ArticleContentSanitizer::clean($value);
    }

    /**
     * MR-COR-03: konten yang aman untuk dirender dengan {!! !!}. Disanitasi ulang saat
     * render agar data lama yang tersimpan sebelum patch tetap aman.
     */
    public function getSafeContentAttribute(): ?string
    {
        return ArticleContentSanitizer::clean($this->attributes['content'] ?? null);
    }

    /**
     * URL publik media blok bertipe gambar.
     */
    public function getMediaUrlAttribute(): ?string
    {
        if ($this->type !== 'image') {
            return null;
        }

        if (empty($this->media_path)) {
            return 'https://via.placeholder.com/800x400?text=No+Image';
        }

        if (str_starts_with($this->media_path, 'http')) {
            return $this->media_path;
        }

        if (Storage::disk('public')->exists($this->media_path)) {
            return asset('storage/'.$this->media_path);
        }

        return 'https://via.placeholder.com/800x400?text=Image+Not+Found';
    }
}
