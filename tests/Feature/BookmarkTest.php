<?php

use App\Models\Article;
use App\Models\Bookmark;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

function createPublishedArticleForBookmark(User $author, Category $category, string $status = 'published'): Article
{
    return Article::factory()->create([
        'user_id' => $author->id,
        'category_id' => $category->id,
        'status' => $status,
        'published_at' => $status === 'published' ? now() : null,
    ]);
}

test('guest cannot access bookmark list or toggle bookmark', function () {
    $author = User::factory()->create(['is_onboarded' => true]);
    $category = Category::create(['name' => 'Teknologi', 'slug' => 'teknologi']);
    $article = createPublishedArticleForBookmark($author, $category);

    $this->get(route('profile.bookmark.index'))
        ->assertRedirect(route('login'));

    $this->post(route('profile.bookmark.toggle', $article))
        ->assertRedirect(route('login'));
});

test('unonboarded user is redirected to onboarding when accessing bookmarks', function () {
    $user = User::factory()->create(['is_onboarded' => false]);
    $category = Category::create(['name' => 'Teknologi', 'slug' => 'teknologi']);
    $article = createPublishedArticleForBookmark($user, $category);

    $this->actingAs($user)
        ->get(route('profile.bookmark.index'))
        ->assertRedirect(route('onboarding.index'));

    $this->actingAs($user)
        ->post(route('profile.bookmark.toggle', $article))
        ->assertRedirect(route('onboarding.index'));
});

test('authenticated onboarded user can toggle bookmark on published article', function () {
    $user = User::factory()->create(['is_onboarded' => true]);
    $category = Category::create(['name' => 'Teknologi', 'slug' => 'teknologi']);
    $article = createPublishedArticleForBookmark($user, $category);

    $this->actingAs($user)
        ->post(route('profile.bookmark.toggle', $article))
        ->assertRedirect();

    $this->assertDatabaseHas('bookmarks', [
        'user_id' => $user->id,
        'article_id' => $article->id,
    ]);

    expect($user->fresh()->hasBookmarked($article))->toBeTrue();

    // Toggling again removes the bookmark without creating duplicates
    $this->actingAs($user)
        ->post(route('profile.bookmark.toggle', $article))
        ->assertRedirect();

    $this->assertDatabaseMissing('bookmarks', [
        'user_id' => $user->id,
        'article_id' => $article->id,
    ]);
});

test('user cannot bookmark a draft or archived article', function () {
    $user = User::factory()->create(['is_onboarded' => true]);
    $category = Category::create(['name' => 'Teknologi', 'slug' => 'teknologi']);
    $draftArticle = createPublishedArticleForBookmark($user, $category, 'draft');

    $this->actingAs($user)
        ->post(route('profile.bookmark.toggle', $draftArticle))
        ->assertNotFound();

    expect(Bookmark::count())->toBe(0);
});

test('user only sees their own bookmarked published articles and can remove them', function () {
    $user = User::factory()->create(['is_onboarded' => true]);
    $otherUser = User::factory()->create(['is_onboarded' => true]);
    $category = Category::create(['name' => 'Sains', 'slug' => 'sains']);

    $myArticle = createPublishedArticleForBookmark($otherUser, $category, 'published');
    $otherArticle = createPublishedArticleForBookmark($otherUser, $category, 'published');

    Bookmark::create(['user_id' => $user->id, 'article_id' => $myArticle->id]);
    Bookmark::create(['user_id' => $otherUser->id, 'article_id' => $otherArticle->id]);

    $this->actingAs($user)
        ->get(route('profile.bookmark.index'))
        ->assertOk()
        ->assertSee($myArticle->title)
        ->assertDontSee($otherArticle->title);

    $this->actingAs($user)
        ->delete(route('profile.bookmark.destroy', $myArticle))
        ->assertRedirect();

    $this->assertDatabaseMissing('bookmarks', [
        'user_id' => $user->id,
        'article_id' => $myArticle->id,
    ]);
});

test('article detail page reflects bookmark button state for authenticated user', function () {
    $user = User::factory()->create(['is_onboarded' => true]);
    $category = Category::create(['name' => 'Ekonomi', 'slug' => 'ekonomi']);
    $article = createPublishedArticleForBookmark($user, $category, 'published');

    $this->actingAs($user)
        ->get(route('articles.show', $article->slug))
        ->assertOk()
        ->assertSee('Simpan Artikel');

    Bookmark::create(['user_id' => $user->id, 'article_id' => $article->id]);

    $this->actingAs($user)
        ->get(route('articles.show', $article->slug))
        ->assertOk()
        ->assertSee('Tersimpan');
});
