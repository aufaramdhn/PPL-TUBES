<?php

use App\Models\Article;
use App\Models\Category;
use App\Models\Comment;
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

test('admin article index eager loads blocks and tags without unused full table query', function () {
    $admin = User::factory()->admin()->create(['is_onboarded' => true]);
    $category = Category::create(['name' => 'Teknologi', 'slug' => 'teknologi']);
    $tag = Tag::create(['name' => 'Laravel', 'slug' => 'laravel']);

    for ($i = 1; $i <= 3; $i++) {
        $article = Article::forceCreate([
            'user_id' => $admin->id,
            'category_id' => $category->id,
            'title' => "Artikel Admin {$i}",
            'slug' => "artikel-admin-{$i}",
            'status' => 'published',
            'views' => 0,
            'published_at' => now(),
        ]);

        $article->blocks()->create([
            'type' => 'text',
            'content' => "Isi artikel admin {$i}",
            'position' => 1,
        ]);
        $article->tags()->attach($tag->id);
    }

    DB::flushQueryLog();
    DB::enableQueryLog();
    $response = $this->actingAs($admin)->get(route('admin.artikel.index', [
        'status' => 'published',
        'search' => 'Artikel',
    ]));
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    $response->assertOk()
        ->assertViewMissing('articles_blocks')
        ->assertViewHas('articles', fn ($p) => $p->total() === 3
            && str_contains($p->url(2), 'status=published')
            && str_contains($p->url(2), 'search=Artikel'));

    $blockQueries = collect($queries)->filter(
        fn ($q) => str_contains($q['query'], 'article_blocks')
    );
    $tagPivotQueries = collect($queries)->filter(
        fn ($q) => str_contains($q['query'], 'article_tag')
    );

    expect($blockQueries)->toHaveCount(1)
        ->and($tagPivotQueries)->toHaveCount(1);
});

test('user article index eager loads blocks and tags without unused full table query', function () {
    $editor = User::factory()->create(['role' => 'editor', 'is_onboarded' => true]);
    $otherEditor = User::factory()->create(['role' => 'editor', 'is_onboarded' => true]);
    $category = Category::create(['name' => 'Opini', 'slug' => 'opini']);
    $tag = Tag::create(['name' => 'Analisis', 'slug' => 'analisis']);

    for ($i = 1; $i <= 3; $i++) {
        $article = Article::forceCreate([
            'user_id' => $editor->id,
            'category_id' => $category->id,
            'title' => "Artikel Penulis {$i}",
            'slug' => "artikel-penulis-{$i}",
            'status' => 'published',
            'views' => 0,
            'published_at' => now(),
        ]);

        $article->blocks()->create([
            'type' => 'text',
            'content' => "Isi artikel penulis {$i}",
            'position' => 1,
        ]);
        $article->tags()->attach($tag->id);
    }

    Article::forceCreate([
        'user_id' => $otherEditor->id,
        'category_id' => $category->id,
        'title' => 'Artikel Orang Lain',
        'slug' => 'artikel-orang-lain',
        'status' => 'published',
        'views' => 0,
        'published_at' => now(),
    ]);

    DB::flushQueryLog();
    DB::enableQueryLog();
    $response = $this->actingAs($editor)->get(route('profile.artikel.index', [
        'status' => 'published',
    ]));
    $queries = DB::getQueryLog();
    DB::disableQueryLog();

    $response->assertOk()
        ->assertViewMissing('articles_blocks')
        ->assertViewHas('articles', fn ($p) => $p->total() === 3
            && str_contains($p->url(2), 'status=published'));

    $blockQueries = collect($queries)->filter(
        fn ($q) => str_contains($q['query'], 'article_blocks')
    );
    $tagPivotQueries = collect($queries)->filter(
        fn ($q) => str_contains($q['query'], 'article_tag')
    );

    expect($blockQueries)->toHaveCount(1)
        ->and($tagPivotQueries)->toHaveCount(1);
});

test('admin and user article show load relations without redundant article lookup or comment N+1', function () {
    $admin = User::factory()->admin()->create(['is_onboarded' => true]);
    $editor = User::factory()->create(['role' => 'editor', 'is_onboarded' => true]);
    $commenterA = User::factory()->create(['is_onboarded' => true]);
    $commenterB = User::factory()->create(['is_onboarded' => true]);
    $category = Category::create(['name' => 'Budaya', 'slug' => 'budaya']);

    $article = Article::forceCreate([
        'user_id' => $editor->id,
        'category_id' => $category->id,
        'title' => 'Artikel Detail Optimasi',
        'slug' => 'artikel-detail-optimasi',
        'status' => 'published',
        'views' => 0,
        'published_at' => now(),
    ]);

    $article->blocks()->create([
        'type' => 'text',
        'content' => 'Konten blok detail',
        'position' => 1,
    ]);

    Comment::create([
        'article_id' => $article->id,
        'user_id' => $commenterA->id,
        'content' => 'Komentar pertama',
        'status' => 'approved',
    ]);
    Comment::create([
        'article_id' => $article->id,
        'user_id' => $commenterB->id,
        'content' => 'Komentar kedua',
        'status' => 'approved',
    ]);

    DB::flushQueryLog();
    DB::enableQueryLog();
    $adminResponse = $this->actingAs($admin)->get(route('admin.artikel.show', $article->slug));
    $adminQueries = DB::getQueryLog();
    DB::disableQueryLog();

    $adminResponse->assertOk()
        ->assertViewHas('article', fn ($a) => $a->relationLoaded('comments')
            && $a->comments->count() === 2
            && $a->comments->every(fn ($c) => $c->relationLoaded('user')));

    $adminArticleSelects = collect($adminQueries)->filter(
        fn ($q) => (bool) preg_match('/^select\s+(?:(?!\bfrom\b).)*\bfrom\s+[`"]?articles[`"]?\b/i', $q['query'])
    );
    expect($adminArticleSelects)->toHaveCount(1);

    DB::flushQueryLog();
    DB::enableQueryLog();
    $userResponse = $this->actingAs($editor)->get(route('profile.artikel.show', $article->slug));
    $userQueries = DB::getQueryLog();
    DB::disableQueryLog();

    $userResponse->assertOk()
        ->assertViewHas('article', fn ($a) => $a->relationLoaded('comments')
            && $a->comments->count() === 2
            && $a->comments->every(fn ($c) => $c->relationLoaded('user')));

    $userArticleSelects = collect($userQueries)->filter(
        fn ($q) => (bool) preg_match('/^select\s+(?:(?!\bfrom\b).)*\bfrom\s+[`"]?articles[`"]?\b/i', $q['query'])
    );
    expect($userArticleSelects)->toHaveCount(1);
});
