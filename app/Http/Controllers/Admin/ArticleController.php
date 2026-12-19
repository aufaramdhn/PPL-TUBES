<?php

namespace App\Http\Controllers\Admin;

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
 * Controller tipis untuk manajemen artikel di panel admin.
 */
class ArticleController extends Controller
{
    public function __construct(private readonly ArticleService $articleService) {}

    public function index(Request $request): View
    {
        $status = (string) $request->input('status', 'all');
        $articles = $this->articleService->listForAdmin($request->all(), $status);
        $tags = Tag::all();
        $categories = Category::all();

        return view('admin.artikel.index', compact('articles', 'status', 'tags', 'categories'));
    }

    public function show(Article $article): View
    {
        $this->articleService->loadDetail($article);

        return view('admin.artikel.detail-artikel', compact('article'));
    }

    public function create(): View
    {
        $categories = Category::all();
        $tags = Tag::all();

        return view('admin.artikel.tambah-artikel', compact('categories', 'tags'));
    }

    public function store(StoreArticleRequest $request): RedirectResponse
    {
        $author = $request->user();
        abort_unless($author instanceof User, 403);

        $this->articleService->createArticle($author, $request->validated(), $request);

        return redirect()->route('admin.artikel.index')->with('success', 'Artikel berhasil dibuat!');
    }

    public function edit(Article $article): View
    {
        $categories = Category::all();
        $tags = Tag::all();

        return view('admin.artikel.edit-artikel', compact('article', 'categories', 'tags'));
    }

    public function update(UpdateArticleRequest $request, Article $article): RedirectResponse
    {
        $this->articleService->updateArticle($article, $request->validated(), $request);

        return redirect()->route('admin.artikel.index')->with('success', 'Artikel berhasil diperbarui!');
    }

    public function destroy(Article $article): RedirectResponse
    {
        $this->articleService->deleteArticle($article);

        return back()->with('success', 'Artikel dan seluruh aset gambar berhasil dihapus.');
    }

    public function archive(Article $article): RedirectResponse
    {
        $this->articleService->archiveArticle($article);

        return back()->with('success', 'Artikel berhasil diarsipkan.');
    }

    public function restore(Article $article): RedirectResponse
    {
        $this->articleService->restoreArticle($article);

        return back()->with('success', 'Artikel kembali dipublish.');
    }
}
