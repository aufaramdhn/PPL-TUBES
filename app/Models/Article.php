<?php

namespace App\Models;

use App\Traits\Filterable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Facades\Storage;

/**
 * Model artikel berita beserta relasi penulis, kategori, blok konten, tag, dan komentar.
 */
class Article extends Model
{
    use Filterable, HasFactory;

    protected $casts = [
        'published_at' => 'datetime',
    ];

    protected $fillable = [
        'user_id',
        'category_id',
        'title',
        'slug',
        'status',
        'thumbnail',
        'published_at',
        'views',
    ];

    /**
     * Penulis artikel.
     *
     * @return BelongsTo<User, $this>
     */
    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'user_id');
    }

    /**
     * Kategori artikel.
     *
     * @return BelongsTo<Category, $this>
     */
    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    /**
     * Daftar tag yang terhubung ke artikel.
     *
     * @return BelongsToMany<Tag, $this>
     */
    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'article_tag');
    }

    /**
     * Daftar komentar pada artikel.
     *
     * @return HasMany<Comment, $this>
     */
    public function comments(): HasMany
    {
        return $this->hasMany(Comment::class);
    }

    /**
     * Blok konten artikel yang diurutkan berdasarkan posisi.
     *
     * @return HasMany<ArticleBlock, $this>
     */
    public function blocks(): HasMany
    {
        return $this->hasMany(ArticleBlock::class)->orderBy('position');
    }

    /**
     * Daftar catatan bookmark untuk artikel ini.
     *
     * @return HasMany<Bookmark, $this>
     */
    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    /**
     * Daftar pengguna yang menyimpan (bookmark) artikel ini.
     *
     * @return BelongsToMany<User, $this>
     */
    public function bookmarkedBy(): BelongsToMany
    {
        return $this->belongsToMany(User::class, 'bookmarks')->withTimestamps();
    }

    /**
     * Batasi query hanya untuk artikel yang sudah terbit.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopePublished(Builder $query): Builder
    {
        return $query->where('status', 'published');
    }

    /**
     * {@inheritDoc}
     */
    protected function filterSearchColumns(): array
    {
        return ['title'];
    }

    /**
     * {@inheritDoc}
     */
    protected function filterSortColumn(): string
    {
        return 'title';
    }

    /**
     * Terapkan filter kategori dan status khusus artikel.
     *
     * @param  Builder<static>  $query
     * @param  array<string, mixed>  $filters
     */
    protected function applyCustomFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['category']) && is_string($filters['category'])) {
            $categorySlug = $filters['category'];
            $query->whereHas('category', function (Builder $subQuery) use ($categorySlug): void {
                $subQuery->where('slug', $categorySlug);
            });
        }

        if (! empty($filters['status']) && is_string($filters['status'])) {
            $query->where('status', $filters['status']);
        }
    }

    /**
     * URL publik thumbnail artikel.
     */
    public function getThumbnailUrlAttribute(): string
    {
        if (empty($this->thumbnail)) {
            return 'https://via.placeholder.com/400x200?text=No+Image';
        }

        if (str_starts_with($this->thumbnail, 'http')) {
            return $this->thumbnail;
        }

        if (Storage::disk('public')->exists($this->thumbnail)) {
            return asset('storage/'.$this->thumbnail);
        }

        return 'https://via.placeholder.com/400x200?text=Image+Not+Found';
    }
}
