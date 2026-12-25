<?php

namespace App\Models;

use App\Traits\Filterable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

/**
 * Model tag artikel berita.
 */
class Tag extends Model
{
    use Filterable, HasFactory;

    protected $fillable = ['name', 'slug'];

    /**
     * Daftar artikel yang memakai tag ini.
     *
     * @return BelongsToMany<Article, $this>
     */
    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(Article::class, 'article_tag');
    }

    /**
     * {@inheritDoc}
     */
    protected function filterSearchColumns(): array
    {
        return ['name', 'slug'];
    }
}
