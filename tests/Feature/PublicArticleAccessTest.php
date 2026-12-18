<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class PublicArticleAccessTest extends TestCase
{
    use RefreshDatabase;

    private function createArticleWithStatus(string $status): Article
    {
        $author = User::factory()->create();
        $category = Category::create([
            'name' => 'Teknologi-' . uniqid(),
            'slug' => 'teknologi-' . uniqid(),
        ]);

        return Article::create([
            'user_id' => $author->id,
            'category_id' => $category->id,
            'title' => 'Artikel ' . $status,
            'slug' => 'artikel-' . $status . '-' . uniqid(),
            'status' => $status,
            'views' => 10,
            'published_at' => $status === 'published' ? now() : null,
        ]);
    }

    public function test_published_article_is_accessible_and_increments_views(): void
    {
        $article = $this->createArticleWithStatus('published');

        $response = $this->get(route('articles.show', $article->slug));

        $response->assertStatus(200);
        $this->assertSame(11, $article->fresh()->views);
    }

    public function test_draft_article_returns_404_and_does_not_increment_views(): void
    {
        $article = $this->createArticleWithStatus('draft');

        $response = $this->get(route('articles.show', $article->slug));

        $response->assertStatus(404);
        $this->assertSame(10, $article->fresh()->views);
    }

    public function test_archived_article_returns_404_and_does_not_increment_views(): void
    {
        $article = $this->createArticleWithStatus('archived');

        $response = $this->get(route('articles.show', $article->slug));

        $response->assertStatus(404);
        $this->assertSame(10, $article->fresh()->views);
    }

    public function test_broken_routes_are_removed(): void
    {
        $this->get('/detail-artikel')->assertStatus(404);
        $this->assertFalse(Route::has('detail-artikel'));
        $this->assertFalse(Route::has('profile.social-media.update'));
    }

    public function test_google_callback_route_does_not_use_guest_middleware(): void
    {
        $route = Route::getRoutes()->getByName('google.callback');

        $this->assertNotNull($route);
        $this->assertNotContains('guest', $route->gatherMiddleware());
    }
}
