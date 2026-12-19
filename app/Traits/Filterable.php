<?php

namespace App\Traits;

use Illuminate\Database\Eloquent\Builder;

/**
 * Trait bersama untuk penyaringan pencarian, rentang tanggal, dan pengurutan model Eloquent.
 */
trait Filterable
{
    /**
     * Terapkan filter pencarian, tanggal, pengurutan, dan filter khusus model.
     *
     * @param  Builder<static>  $query
     * @param  array<string, mixed>  $filters
     * @return Builder<static>
     */
    public function scopeFilter(Builder $query, array $filters): Builder
    {
        if (! empty($filters['search']) && is_string($filters['search'])) {
            $this->applySearchFilter($query, $filters['search']);
        }

        $this->applyDateRangeFilter($query, $filters);
        $this->applyCustomFilters($query, $filters);

        if (! empty($filters['sort']) && is_string($filters['sort'])) {
            $this->applySortOrder($query, $filters['sort']);
        }

        return $query;
    }

    /**
     * Daftar kolom yang dicari oleh parameter `search`.
     *
     * @return list<string>
     */
    protected function filterSearchColumns(): array
    {
        return ['name'];
    }

    /**
     * Kolom target untuk opsi pengurutan `nama_asc` dan `nama_desc`.
     */
    protected function filterSortColumn(): string
    {
        return 'name';
    }

    /**
     * Hook opsional untuk filter tambahan khusus model (misal `category`, `status`, `role`).
     *
     * @param  Builder<static>  $query
     * @param  array<string, mixed>  $filters
     */
    protected function applyCustomFilters(Builder $query, array $filters): void
    {
        // Hook kosong; model turunan dapat menimpa bila membutuhkan filter khusus.
    }

    /**
     * @param  Builder<static>  $query
     */
    private function applySearchFilter(Builder $query, string $search): void
    {
        $columns = $this->filterSearchColumns();

        if ($columns === []) {
            return;
        }

        $query->where(function (Builder $subQuery) use ($columns, $search): void {
            foreach ($columns as $index => $column) {
                if ($index === 0) {
                    $subQuery->where($column, 'like', '%'.$search.'%');
                } else {
                    $subQuery->orWhere($column, 'like', '%'.$search.'%');
                }
            }
        });
    }

    /**
     * @param  Builder<static>  $query
     * @param  array<string, mixed>  $filters
     */
    private function applyDateRangeFilter(Builder $query, array $filters): void
    {
        if (! empty($filters['start_date'])) {
            $query->whereDate('created_at', '>=', $filters['start_date']);
        }

        if (! empty($filters['end_date'])) {
            $query->whereDate('created_at', '<=', $filters['end_date']);
        }
    }

    /**
     * @param  Builder<static>  $query
     */
    private function applySortOrder(Builder $query, string $sort): void
    {
        $nameColumn = $this->filterSortColumn();

        match ($sort) {
            'nama_asc' => $query->orderBy($nameColumn, 'asc'),
            'nama_desc' => $query->orderBy($nameColumn, 'desc'),
            'tanggal_desc', 'latest' => $query->latest(),
            default => $query->oldest(),
        };
    }
}
