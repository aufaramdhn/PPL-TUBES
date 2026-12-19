<?php

namespace App\Http\Controllers\Landing;

use App\Http\Controllers\Controller;
use App\Http\Requests\StoreArticleRequest;
use App\Http\Requests\UpdateArticleRequest;
use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use App\Models\User;
use App\Services\ArticleService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Controller tipis untuk manajemen artikel pribadi penulis di area profil.
 */
class UserArticleController extends Controller
{
    public function __construct(private readonly ArticleService $articleService) {}

    public function index(Request $request): View
    {
        $author = $request->user();
        abort_unless($author instanceof User, 403);

        $status = (string) $request->input('status', 'all');
        $articles = $this->articleService->listForAuthor($author->id, $request->all(), $status);
        $tags = Tag::all();
        $categories = Category::all();

        return view('pages.profile.artikel._artikel', compact('articles', 'status', 'tags', 'categories'));
    }

    public function show(Request $request, Article $article): View
    {
        $this->articleService->authorizeOwnership($article, $request->user()?->id);
        $this->articleService->loadDetail($article);

        // Pratinjau milik penulis: view detail-artikel membutuhkan variabel ini,
        // tetapi rekomendasi/artikel terkait tidak relevan untuk pratinjau.
        $recommendations = collect();
        $related_articles = collect();

        return view('pages.detail-artikel', compact('article', 'recommendations', 'related_articles'));
    }

    public function create(): View
    {
        $categories = Category::all();
        $tags = Tag::all();

        return view('pages.profile.artikel._artikel-tambah', compact('categories', 'tags'));
    }

    public function store(StoreArticleRequest $request): RedirectResponse
    {
        $author = $request->user();
        abort_unless($author instanceof User, 403);

        $this->articleService->createArticle($author, $request->validated(), $request);

        return redirect()->route('profile.artikel.index')->with('success', 'Artikel berhasil dibuat!');
    }

    public function edit(Request $request, Article $article): View
    {
        $this->articleService->authorizeOwnership($article, $request->user()?->id);

        $categories = Category::all();
        $tags = Tag::all();

        return view('pages.profile.artikel._artikel-edit', compact('article', 'categories', 'tags'));
    }

    public function update(UpdateArticleRequest $request, Article $article): RedirectResponse
    {
        $this->articleService->authorizeOwnership($article, $request->user()?->id);
        $this->articleService->updateArticle($article, $request->validated(), $request);

        return redirect()->route('profile.artikel.index')->with('success', 'Artikel berhasil diperbarui!');
    }

    public function destroy(Request $request, Article $article): RedirectResponse
    {
        $this->articleService->authorizeOwnership($article, $request->user()?->id);
        $this->articleService->deleteArticle($article);

        return back()->with('success', 'Artikel dan seluruh aset gambar berhasil dihapus.');
    }

    public function archive(Request $request, Article $article): RedirectResponse
    {
        $this->articleService->authorizeOwnership($article, $request->user()?->id);
        $this->articleService->archiveArticle($article);

        return back()->with('success', 'Artikel berhasil diarsipkan.');
    }

    public function restore(Request $request, Article $article): RedirectResponse
    {
        $this->articleService->authorizeOwnership($article, $request->user()?->id);
        $this->articleService->restoreArticle($article);

        return back()->with('success', 'Artikel kembali dipublish.');
    }
}
