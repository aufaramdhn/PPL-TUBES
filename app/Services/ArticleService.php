<?php

namespace App\Services;

use App\Models\Article;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Layanan terpusat untuk manajemen daftar, pratinjau, pembuatan, pembaruan,
 * pengarsipan, pemulihan, dan penghapusan artikel beserta aset media-nya.
 */
class ArticleService
{
    /**
     * Ambil daftar artikel terpaginasi untuk panel admin.
     *
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Article>
     */
    public function listForAdmin(array $filters, string $status): LengthAwarePaginator
    {
        return $this->paginateArticles($filters, $status, 9);
    }

    /**
     * Ambil daftar artikel terpaginasi milik penulis tertentu.
     *
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Article>
     */
    public function listForAuthor(int $authorId, array $filters, string $status): LengthAwarePaginator
    {
        return $this->paginateArticles($filters, $status, 4, $authorId);
    }

    /**
     * Muat relasi lengkap yang dibutuhkan halaman pratinjau detail artikel.
     */
    public function loadDetail(Article $article): Article
    {
        return $article->load(['category', 'author', 'blocks', 'tags', 'comments.user']);
    }

    /**
     * Simpan artikel baru beserta tag dan blok kontennya di dalam transaksi database.
     *
     * @param  array<string, mixed>  $validated
     */
    public function createArticle(User $author, array $validated, Request $request): Article
    {
        return DB::transaction(function () use ($author, $validated, $request): Article {
            $thumbnailPath = $request->hasFile('thumbnail')
                ? $request->file('thumbnail')?->store('thumbnails', 'public')
                : null;

            $title = (string) $validated['title'];

            $article = Article::create([
                'user_id' => $author->id,
                'category_id' => $validated['category_id'],
                'title' => $title,
                'slug' => Str::slug($title).'-'.Str::random(5),
                'thumbnail' => $thumbnailPath,
                'views' => 0,
                'published_at' => now(),
            ]);

            if (! empty($validated['tags']) && is_array($validated['tags'])) {
                $article->tags()->sync($validated['tags']);
            }

            /** @var array<int, array<string, mixed>> $blocks */
            $blocks = is_array($validated['blocks'] ?? null) ? $validated['blocks'] : [];
            $this->saveBlocks($article, $blocks, $request);

            return $article;
        });
    }

    /**
     * Perbarui data artikel, tag, dan blok konten dengan mempertahankan penulis asli.
     *
     * @param  array<string, mixed>  $validated
     */
    public function updateArticle(Article $article, array $validated, Request $request): Article
    {
        return DB::transaction(function () use ($article, $validated, $request): Article {
            $thumbnailPath = $this->replaceThumbnail($article, $request);
            $title = (string) $validated['title'];
            $newSlug = Str::slug($title);
            $status = (string) $validated['status'];

            // Jangan menimpa user_id agar penulis asli artikel tetap terjaga (MR-COR-02).
            $article->update([
                'category_id' => $validated['category_id'],
                'title' => $title,
                'slug' => $newSlug !== $article->slug ? $newSlug.'-'.Str::random(5) : $article->slug,
                'thumbnail' => $thumbnailPath,
                'status' => $status,
                'published_at' => $this->resolvePublishedAt($article, $status),
            ]);

            if (! empty($validated['tags']) && is_array($validated['tags'])) {
                $article->tags()->sync($validated['tags']);
            } else {
                $article->tags()->detach();
            }

            $article->blocks()->delete();

            /** @var array<int, array<string, mixed>> $blocks */
            $blocks = is_array($validated['blocks'] ?? null) ? $validated['blocks'] : [];
            $this->saveBlocks($article, $blocks, $request);

            return $article;
        });
    }

    /**
     * Hapus artikel beserta seluruh berkas thumbnail dan gambar blok miliknya.
     */
    public function deleteArticle(Article $article): void
    {
        $article->loadMissing('blocks');

        $this->deletePublicFile($article->thumbnail);

        foreach ($article->blocks as $block) {
            if ($block->type === 'image') {
                $this->deletePublicFile($block->media_path);
            }
        }

        $article->delete();
    }

    /**
     * Arsipkan artikel dan kosongkan tanggal terbit publikasinya.
     */
    public function archiveArticle(Article $article): void
    {
        $article->update([
            'status' => 'archived',
            'published_at' => null,
        ]);
    }

    /**
     * Pulihkan artikel arsip menjadi terbit kembali.
     */
    public function restoreArticle(Article $article): void
    {
        $article->update([
            'status' => 'published',
            'published_at' => now(),
        ]);
    }

    /**
     * Tolak akses apabila pengguna bukan penulis asli artikel (pencegahan IDOR).
     */
    public function authorizeOwnership(Article $article, int|string|null $userId): void
    {
        abort_unless(
            $userId !== null && (int) $article->user_id === (int) $userId,
            403,
            'Akses Ditolak. Anda bukan penulis artikel ini.'
        );
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return LengthAwarePaginator<int, Article>
     */
    private function paginateArticles(array $filters, string $status, int $perPage, ?int $authorId = null): LengthAwarePaginator
    {
        $query = Article::with(['category', 'author', 'blocks', 'tags'])->latest();

        if ($authorId !== null) {
            $query->where('user_id', $authorId);
        }

        if ($status !== 'all') {
            $query->where('status', $status);
        }

        return $query
            ->filter($filters)
            ->paginate($perPage)
            ->withQueryString();
    }

    /**
     * @param  array<int, array<string, mixed>>  $blocks
     */
    private function saveBlocks(Article $article, array $blocks, Request $request): void
    {
        foreach ($blocks as $index => $blockData) {
            $mediaPath = is_string($blockData['existing_media_path'] ?? null)
                ? $blockData['existing_media_path']
                : null;

            if ($request->hasFile("blocks.{$index}.image")) {
                $mediaPath = $request->file("blocks.{$index}.image")?->store('article-media', 'public');
            }

            $article->blocks()->create([
                'type' => (string) $blockData['type'],
                'content' => isset($blockData['content']) ? (string) $blockData['content'] : null,
                'media_path' => $mediaPath,
                'position' => $index + 1,
            ]);
        }
    }

    private function replaceThumbnail(Article $article, Request $request): ?string
    {
        if (! $request->hasFile('thumbnail')) {
            return $article->thumbnail;
        }

        $this->deletePublicFile($article->thumbnail);

        return $request->file('thumbnail')?->store('thumbnails', 'public');
    }

    private function resolvePublishedAt(Article $article, string $newStatus): ?CarbonInterface
    {
        if ($newStatus === 'published' && $article->status !== 'published') {
            return now();
        }

        if ($newStatus === 'draft') {
            return null;
        }

        return $article->published_at;
    }

    private function deletePublicFile(?string $path): void
    {
        if ($path !== null && $path !== '' && Storage::disk('public')->exists($path)) {
            Storage::disk('public')->delete($path);
        }
    }
}
