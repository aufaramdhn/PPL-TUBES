<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Article;
use App\Models\Comment;
use App\Models\User;

class DashboardController extends Controller
{
    public function index()
    {
        $recentArticles = Article::with('category')->latest()->take(5)->get();

        $totalArticles = Article::count();

        $totalViews = Article::sum('views');

        $totalUsers = User::count();

        $totalComments = Comment::count();

        $popularArticles = Article::with('blocks')->orderBy('views', 'desc')->take(4)->get();

        return view('admin.dashboard.index', compact('recentArticles', 'totalArticles', 'totalViews', 'totalUsers', 'totalComments', 'popularArticles'));
    }
}
