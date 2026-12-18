<?php

use App\Models\Article;
use App\Models\Category;
use App\Models\Comment;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

test('filterable trait filters and sorts article, user, category, and tag uniformly', function () {
    $editor = User::factory()->create(['name' => 'Zaki Editor', 'email' => 'zaki@example.com', 'role' => 'editor', 'is_onboarded' => true]);
    $reader = User::factory()->create(['name' => 'Budi Pembaca', 'email' => 'budi@example.com', 'role' => 'user', 'is_onboarded' => true]);

    $catAlpha = Category::create(['name' => 'Alpha Tech', 'slug' => 'alpha-tech']);
    $catBeta = Category::create(['name' => 'Beta News', 'slug' => 'beta-news']);

    $tagOne = Tag::create(['name' => 'Laravel', 'slug' => 'laravel']);
    Tag::create(['name' => 'VueJS', 'slug' => 'vuejs']);

    Article::forceCreate([
        'user_id' => $editor->id,
        'category_id' => $catAlpha->id,
        'title' => 'Zebra Berita',
        'slug' => 'zebra-berita',
        'status' => 'published',
        'views' => 0,
        'published_at' => now(),
    ]);
    Article::forceCreate([
        'user_id' => $editor->id,
        'category_id' => $catAlpha->id,
        'title' => 'Apel Berita',
        'slug' => 'apel-berita',
        'status' => 'published',
        'views' => 0,
        'published_at' => now(),
    ]);
    Article::forceCreate([
        'user_id' => $editor->id,
        'category_id' => $catBeta->id,
        'title' => 'Draft Berita',
        'slug' => 'draft-berita',
        'status' => 'draft',
        'views' => 0,
        'published_at' => null,
    ]);

    $filteredArticles = Article::filter([
        'search' => 'Berita',
        'category' => 'alpha-tech',
        'status' => 'published',
        'sort' => 'nama_asc',
    ])->pluck('title')->all();

    expect($filteredArticles)->toBe(['Apel Berita', 'Zebra Berita'])
        ->and(User::filter(['search' => 'zaki', 'role' => 'editor'])->pluck('id')->all())->toBe([$editor->id])
        ->and(User::filter(['role' => 'user', 'sort' => 'nama_desc'])->pluck('id')->all())->toBe([$reader->id])
        ->and(Category::filter(['search' => 'alpha-tech'])->pluck('id')->all())->toBe([$catAlpha->id])
        ->and(Tag::filter(['search' => 'laravel'])->pluck('id')->all())->toBe([$tagOne->id]);
});

test('article form requests validate required fields and allow admin article store and destroy with media cleanup', function () {
    Storage::fake('public');

    $admin = User::factory()->admin()->create(['is_onboarded' => true]);
    $category = Category::create(['name' => 'Ekonomi', 'slug' => 'ekonomi']);
    $tag = Tag::create(['name' => 'Fiskal', 'slug' => 'fiskal']);

    $this->actingAs($admin)
        ->post(route('admin.artikel.store'), [])
        ->assertSessionHasErrors(['title', 'blocks']);

    $thumbnail = UploadedFile::fake()->image('thumb.jpg');
    $blockImg = UploadedFile::fake()->image('inline.jpg');

    $this->actingAs($admin)
        ->post(route('admin.artikel.store'), [
            'title' => 'Laporan Ekonomi Digital',
            'category_id' => $category->id,
            'thumbnail' => $thumbnail,
            'tags' => [$tag->id],
            'blocks' => [
                ['type' => 'text', 'content' => '<p>Paragraf pembuka</p>'],
                ['type' => 'image', 'image' => $blockImg],
            ],
        ])
        ->assertRedirect(route('admin.artikel.index'));

    $article = Article::where('title', 'Laporan Ekonomi Digital')->firstOrFail();
    expect($article->user_id)->toBe($admin->id)
        ->and($article->tags)->toHaveCount(1)
        ->and($article->blocks)->toHaveCount(2);

    $storedThumb = $article->thumbnail;
    $storedBlockImg = $article->blocks->firstWhere('type', 'image')->media_path;

    Storage::disk('public')->assertExists($storedThumb);
    Storage::disk('public')->assertExists($storedBlockImg);

    $this->actingAs($admin)
        ->delete(route('admin.artikel.destroy', $article))
        ->assertRedirect();

    $this->assertModelMissing($article);
    Storage::disk('public')->assertMissing($storedThumb);
    Storage::disk('public')->assertMissing($storedBlockImg);
});

test('article service archives, restores, and preserves existing media path on update', function () {
    $admin = User::factory()->admin()->create(['is_onboarded' => true]);
    $category = Category::create(['name' => 'Sains', 'slug' => 'sains']);

    $article = Article::forceCreate([
        'user_id' => $admin->id,
        'category_id' => $category->id,
        'title' => 'Riset Antariksa',
        'slug' => 'riset-antariksa',
        'status' => 'published',
        'views' => 0,
        'published_at' => now(),
    ]);

    $this->actingAs($admin)
        ->put(route('admin.artikel.update', $article), [
            'title' => 'Riset Antariksa Terbaru',
            'category_id' => $category->id,
            'status' => 'published',
            'blocks' => [
                ['type' => 'image', 'existing_media_path' => 'article-media/diagram.png'],
            ],
        ])
        ->assertRedirect(route('admin.artikel.index'));

    $article->refresh();
    expect($article->blocks)->toHaveCount(1)
        ->and($article->blocks->first()->media_path)->toBe('article-media/diagram.png');

    $this->actingAs($admin)->patch(route('admin.artikel.archive', $article))->assertRedirect();
    expect($article->fresh()->status)->toBe('archived')
        ->and($article->fresh()->published_at)->toBeNull();

    $this->actingAs($admin)->patch(route('admin.artikel.restore', $article))->assertRedirect();
    expect($article->fresh()->status)->toBe('published')
        ->and($article->fresh()->published_at)->not->toBeNull();
});

test('comment service preserves store update and delete authorization across admin and landing controllers', function () {
    $admin = User::factory()->admin()->create(['is_onboarded' => true]);
    $author = User::factory()->create(['role' => 'user', 'is_onboarded' => true]);
    $otherUser = User::factory()->create(['role' => 'user', 'is_onboarded' => true]);
    $category = Category::create(['name' => 'Teknologi', 'slug' => 'teknologi']);

    $article = Article::forceCreate([
        'user_id' => $admin->id,
        'category_id' => $category->id,
        'title' => 'Artikel Komentar Uji',
        'slug' => 'artikel-komentar-uji',
        'status' => 'published',
        'views' => 0,
        'published_at' => now(),
    ]);

    // Store via landing controller
    $this->actingAs($author)
        ->post(route('artikel.comment.store'), [
            'article_id' => $article->id,
            'content' => 'Komentar dari pembaca',
        ])
        ->assertRedirect();

    $landingComment = Comment::where('user_id', $author->id)->firstOrFail();

    // Other user cannot update
    $this->actingAs($otherUser)
        ->put(route('artikel.comment.update', $landingComment), ['content' => 'Diubah orang lain'])
        ->assertSessionHas('error');
    expect($landingComment->fresh()->content)->toBe('Komentar dari pembaca');

    // Owner can update
    $this->actingAs($author)
        ->put(route('artikel.comment.update', $landingComment), ['content' => 'Komentar diperbarui'])
        ->assertSessionHas('success');
    expect($landingComment->fresh()->content)->toBe('Komentar diperbarui');

    // Non-owner non-admin cannot delete
    $this->actingAs($otherUser)
        ->delete(route('artikel.comment.destroy', $landingComment))
        ->assertForbidden();

    // Admin can store and moderate-delete comment via admin comment controller
    $this->actingAs($admin)
        ->post(route('admin.comments.store'), [
            'article_id' => $article->id,
            'content' => 'Catatan moderator',
        ])
        ->assertSessionHas('success');

    $this->actingAs($admin)
        ->delete(route('admin.comments.destroy', $landingComment))
        ->assertSessionHas('success');

    $this->assertModelMissing($landingComment);
});
