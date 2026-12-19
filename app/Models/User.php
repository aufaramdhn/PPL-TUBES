<?php

namespace App\Models;

use App\Traits\Filterable;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

/**
 * Model pengguna aplikasi beserta helper otorisasi peran dan filter.
 */
class User extends Authenticatable implements MustVerifyEmail
{
    use Filterable, HasFactory, Notifiable;

    public const ROLE_ADMIN = 'admin';

    public const ROLE_EDITOR = 'editor';

    public const ROLE_USER = 'user';

    /** Role yang boleh dipilih sendiri oleh user non-admin (onboarding & profil). */
    public const SELF_ASSIGNABLE_ROLES = [self::ROLE_USER, self::ROLE_EDITOR];

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'status',
        'avatar',
        'google_id',
        'is_banned',
        'is_onboarded',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'is_banned' => 'boolean',
        'is_onboarded' => 'boolean',
    ];

    /**
     * Daftar artikel yang ditulis pengguna.
     *
     * @return HasMany<Article, $this>
     */
    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }

    /**
     * Periksa apakah pengguna memiliki peran admin.
     */
    public function isAdmin(): bool
    {
        return $this->role === self::ROLE_ADMIN;
    }

    /**
     * Periksa apakah pengguna berhak mengelola artikel.
     */
    public function canManageArticles(): bool
    {
        return in_array($this->role, [self::ROLE_EDITOR, self::ROLE_ADMIN], true);
    }

    /**
     * {@inheritDoc}
     */
    protected function filterSearchColumns(): array
    {
        return ['name', 'email'];
    }

    /**
     * Terapkan filter peran khusus user.
     *
     * @param  Builder<static>  $query
     * @param  array<string, mixed>  $filters
     */
    protected function applyCustomFilters(Builder $query, array $filters): void
    {
        if (! empty($filters['role']) && is_string($filters['role'])) {
            $query->where('role', $filters['role']);
        }
    }

    /**
     * URL avatar pengguna dengan fallback UI Avatars.
     */
    public function getAvatarUrlAttribute(): string
    {
        if ($this->avatar) {
            if (str_starts_with($this->avatar, 'http')) {
                return $this->avatar;
            }

            return asset('storage/'.$this->avatar);
        }

        return 'https://ui-avatars.com/api/?name='.urlencode($this->name).'&color=7F9CF5&background=EBF4FF';
    }

    /**
     * Daftar catatan bookmark milik pengguna.
     *
     * @return HasMany<Bookmark, $this>
     */
    public function bookmarks(): HasMany
    {
        return $this->hasMany(Bookmark::class);
    }

    /**
     * Daftar artikel yang disimpan (bookmark) oleh pengguna.
     *
     * @return BelongsToMany<Article, $this>
     */
    public function bookmarkedArticles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class, 'bookmarks')->withTimestamps();
    }

    /**
     * Periksa apakah pengguna telah menyimpan artikel tertentu.
     */
    public function hasBookmarked(Article $article): bool
    {
        return $this->bookmarks()->where('article_id', $article->id)->exists();
    }
}
