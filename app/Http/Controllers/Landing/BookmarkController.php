<?php

namespace App\Http\Controllers\Landing;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Bookmark;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;

class BookmarkController extends Controller
{
    /**
     * Display a paginated list of articles bookmarked by the authenticated user.
     */
    public function index(): View
    {
        /** @var User $user */
        $user = Auth::user();

        $bookmarks = $user->bookmarkedArticles()
            ->published()
            ->with(['category', 'author', 'blocks'])
            ->orderByPivot('created_at', 'desc')
            ->paginate(6)
            ->withQueryString();

        return view('pages.profile.bookmark', compact('bookmarks'));
    }

    /**
     * Toggle bookmark state for a published article.
     */
    public function toggle(Article $article): RedirectResponse
    {
        abort_if($article->status !== 'published', 404);

        $existing = Bookmark::query()
            ->where('user_id', Auth::id())
            ->where('article_id', $article->id)
            ->first();

        if ($existing) {
            $existing->delete();

            return back()->with('success', 'Artikel dihapus dari daftar bookmark.');
        }

        Bookmark::create([
            'user_id' => Auth::id(),
            'article_id' => $article->id,
        ]);

        return back()->with('success', 'Artikel berhasil disimpan ke bookmark.');
    }

    /**
     * Remove an article from the authenticated user's bookmarks.
     */
    public function destroy(Article $article): RedirectResponse
    {
        Bookmark::query()
            ->where('user_id', Auth::id())
            ->where('article_id', $article->id)
            ->delete();

        return back()->with('success', 'Artikel dihapus dari daftar bookmark.');
    }
}
