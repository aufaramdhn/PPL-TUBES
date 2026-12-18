<?php

use App\Models\Article;
use App\Models\Category;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('category detail page paginates articles and keeps page 2 clean without false empty message', function () {
    $author = User::factory()->create(['is_onboarded' => true]);
    $category = Category::create(['name' => 'Teknologi', 'slug' => 'teknologi']);

    for ($i = 1; $i <= 12; $i++) {
        Article::factory()->create([
            'user_id' => $author->id,
            'category_id' => $category->id,
            'title' => "Berita Teknologi {$i}",
            'slug' => "berita-teknologi-{$i}",
            'status' => 'published',
            'published_at' => now()->subMinutes(15 - $i),
        ]);
    }

    $pageOne = $this->get(route('categories.show', $category->slug));
    $pageOne->assertOk()
        ->assertViewHas('articles', fn ($paginator) => $paginator->count() === 10 && $paginator->total() === 12)
        ->assertDontSee('Belum ada artikel.');

    $pageTwo = $this->get(route('categories.show', ['category' => $category->slug, 'page' => 2]));
    $pageTwo->assertOk()
        ->assertViewHas('articles', fn ($paginator) => $paginator->count() === 2 && $paginator->currentPage() === 2)
        ->assertDontSee('Belum ada artikel.');
});

test('terbaru page paginates recent published articles', function () {
    $author = User::factory()->create(['is_onboarded' => true]);
    $category = Category::create(['name' => 'Nasional', 'slug' => 'nasional']);

    for ($i = 1; $i <= 11; $i++) {
        Article::factory()->create([
            'user_id' => $author->id,
            'category_id' => $category->id,
            'title' => "Berita Terkini {$i}",
            'slug' => "berita-terkini-{$i}",
            'status' => 'published',
            'published_at' => now()->subHours($i),
        ]);
    }

    $response = $this->get(route('articles.latest'));
    $response->assertOk()
        ->assertViewHas('articles', fn ($paginator) => $paginator->count() === 10 && $paginator->total() === 11);

    $pageTwo = $this->get(route('articles.latest', ['page' => 2]));
    $pageTwo->assertOk()
        ->assertViewHas('articles', fn ($paginator) => $paginator->count() === 1)
        ->assertDontSee('Belum ada artikel.');
});

test('admin user, category, and tag paginators preserve query string filters', function () {
    $admin = User::factory()->admin()->create(['is_onboarded' => true]);
    Category::create(['name' => 'Ekonomi', 'slug' => 'ekonomi']);
    Tag::create(['name' => 'Startup', 'slug' => 'startup']);

    $usersResponse = $this->actingAs($admin)->get(route('admin.user.index', ['search' => 'admin']));
    $usersResponse->assertOk()
        ->assertViewHas('users', fn ($p) => str_contains($p->url(2), 'search=admin'));

    $catResponse = $this->actingAs($admin)->get(route('admin.categories.index', ['search' => 'eko']));
    $catResponse->assertOk()
        ->assertViewHas('categories', fn ($p) => str_contains($p->url(2), 'search=eko'));

    $tagResponse = $this->actingAs($admin)->get(route('admin.tag.index', ['search' => 'start']));
    $tagResponse->assertOk()
        ->assertViewHas('tags', fn ($p) => str_contains($p->url(2), 'search=start'));
});

test('admin dashboard eager loads blocks for popular articles without N+1 queries', function () {
    $admin = User::factory()->admin()->create(['is_onboarded' => true]);
    $category = Category::create(['name' => 'Sains', 'slug' => 'sains']);

    for ($i = 1; $i <= 4; $i++) {
        $article = Article::factory()->create([
            'user_id' => $admin->id,
            'category_id' => $category->id,
            'title' => "Populer {$i}",
            'slug' => "populer-{$i}",
            'status' => 'published',
            'views' => 100 * $i,
            'published_at' => now(),
        ]);

        $article->blocks()->create([
            'type' => 'text',
            'content' => "Konten {$i}",
            'position' => 1,
        ]);
    }

    DB::enableQueryLog();
    $response = $this->actingAs($admin)->get(route('admin.dashboard.index'));
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    $response->assertOk();

    $blockQueries = collect($queries)->filter(
        fn ($q) => str_contains($q['query'], 'article_blocks')
    );

    expect($blockQueries)->toHaveCount(1);
});
