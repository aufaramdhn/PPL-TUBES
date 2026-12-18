<?php

namespace App\Models;

use App\Traits\Filterable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

/**
 * Model kategori artikel berita.
 */
class Category extends Model
{
    use Filterable, HasFactory;

    protected $fillable = ['name', 'slug'];

    /**
     * Daftar artikel di dalam kategori ini.
     *
     * @return HasMany<Article, $this>
     */
    public function articles(): HasMany
    {
        return $this->hasMany(Article::class);
    }

    /**
     * {@inheritDoc}
     */
    protected function filterSearchColumns(): array
    {
        return ['name', 'slug'];
    }
}
