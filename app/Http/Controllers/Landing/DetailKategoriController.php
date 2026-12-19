<?php

namespace App\Http\Controllers\Landing;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Category;
use Carbon\Carbon;
use Illuminate\Pagination\LengthAwarePaginator;
use Illuminate\View\View;

class DetailKategoriController extends Controller
{
    public function show(Category $category): View
    {
        $articles = $category->articles()
            ->published()
            ->with('blocks')
            ->latest('published_at')
            ->paginate(10)
            ->withQueryString();

        return $this->sendToView($category, $articles);
    }

    public function terbaru(): View
    {
        $threeDaysAgo = Carbon::now()->subDays(3);

        $articles = Article::published()
            ->with('blocks')
            ->where('published_at', '>=', $threeDaysAgo)
            ->latest('published_at')
            ->paginate(10)
            ->withQueryString();

        $category = new Category;
        $category->name = 'Berita Terbaru (3 Hari Terakhir)';
        $category->slug = 'terbaru';

        return $this->sendToView($category, $articles);
    }

    private function sendToView(Category $category, LengthAwarePaginator $articles): View
    {
        $collection = $articles->getCollection();

        if ($articles->currentPage() === 1) {
            $heroArticle = $collection->first();
            $gridArticles = $collection->skip(1)->take(2);
            $listArticles = $collection->skip(3);
        } else {
            $heroArticle = null;
            $gridArticles = collect();
            $listArticles = $collection;
        }

        return view('pages.detail-kategori', compact(
            'category',
            'articles',
            'heroArticle',
            'gridArticles',
            'listArticles'
        ));
    }
}
