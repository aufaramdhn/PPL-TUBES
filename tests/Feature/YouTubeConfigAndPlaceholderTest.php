<?php

// QA: Rafi | MR-ADP-01

use App\Models\Article;
use App\Models\ArticleBlock;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('MR-ADP-01-A: config services.youtube tersedia dengan semua key yang diperlukan', function () {
    $config = config('services.youtube');

    expect($config)
        ->toBeArray()
        ->toHaveKey('api_key')
        ->toHaveKey('channels');
});

test('MR-ADP-01-B: article thumbnail_url fallback saat thumbnail null tidak memakai via.placeholder.com', function () {
    $user     = User::factory()->create(['is_onboarded' => true]);
    $category = Category::create(['name' => 'Test', 'slug' => 'test']);

    $article = Article::factory()->create([
        'user_id'     => $user->id,
        'category_id' => $category->id,
        'thumbnail'   => null,
    ]);

    expect($article->thumbnail_url)
        ->not->toContain('via.placeholder.com');
});

test('MR-ADP-01-C: article thumbnail_url fallback saat file storage tidak ada tidak memakai via.placeholder.com', function () {
    $user     = User::factory()->create(['is_onboarded' => true]);
    $category = Category::create(['name' => 'Test2', 'slug' => 'test2']);

    $article = Article::factory()->create([
        'user_id'     => $user->id,
        'category_id' => $category->id,
        'thumbnail'   => 'images/nonexistent-file.jpg',
    ]);

    expect($article->thumbnail_url)
        ->not->toContain('via.placeholder.com');
});

test('MR-ADP-01-D: articleblock media_url fallback saat media_path null tidak memakai via.placeholder.com', function () {
    $user     = User::factory()->create(['is_onboarded' => true]);
    $category = Category::create(['name' => 'Test3', 'slug' => 'test3']);

    $article = Article::factory()->create([
        'user_id'     => $user->id,
        'category_id' => $category->id,
    ]);

    $block = ArticleBlock::factory()->create([
        'article_id' => $article->id,
        'type'       => 'image',
        'media_path' => null,
    ]);

    expect($block->media_url)
        ->not->toContain('via.placeholder.com');
});

test('MR-ADP-01-E: articleblock media_url fallback saat file storage tidak ada tidak memakai via.placeholder.com', function () {
    $user     = User::factory()->create(['is_onboarded' => true]);
    $category = Category::create(['name' => 'Test4', 'slug' => 'test4']);

    $article = Article::factory()->create([
        'user_id'     => $user->id,
        'category_id' => $category->id,
    ]);

    $block = ArticleBlock::factory()->create([
        'article_id' => $article->id,
        'type'       => 'image',
        'media_path' => 'images/nonexistent-block.jpg',
    ]);

    expect($block->media_url)
        ->not->toContain('via.placeholder.com');
});
