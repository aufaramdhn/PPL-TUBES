<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * MR-COR-02: IDOR artikel & preservasi user_id penulis asli.
 */
class ArticleOwnershipTest extends TestCase
{
    use RefreshDatabase;

    private Category $category;

    protected function setUp(): void
    {
        parent::setUp();

        $this->category = Category::create(['name' => 'Teknologi', 'slug' => 'teknologi']);
    }

    private function makeUser(string $role): User
    {
        return User::factory()->create(['role' => $role, 'is_onboarded' => true]);
    }

    private function makeArticle(User $author, array $attributes = []): Article
    {
        // Tidak memakai ArticleFactory: realText() milik Faker kehabisan memori di test.
        $slug = 'artikel-'.uniqid();

        return Article::forceCreate(array_merge([
            'user_id' => $author->id,
            'category_id' => $this->category->id,
            'title' => 'Judul '.$slug,
            'slug' => $slug,
            'status' => 'published',
            'views' => 0,
            'published_at' => now(),
        ], $attributes));
    }

    private function updatePayload(array $overrides = []): array
    {
        return array_merge([
            'title' => 'Judul Hasil Edit',
            'category_id' => $this->category->id,
            'status' => 'published',
            'blocks' => [
                ['type' => 'paragraph', 'content' => '<p>Konten hasil edit</p>'],
            ],
        ], $overrides);
    }

    public function test_editor_cannot_view_other_authors_article_in_profile_area(): void
    {
        $owner = $this->makeUser('editor');
        $article = $this->makeArticle($owner, ['status' => 'draft', 'published_at' => null]);

        $this->actingAs($this->makeUser('editor'))
            ->get(route('profile.artikel.show', $article->slug))
            ->assertForbidden();
    }

    public function test_editor_cannot_open_edit_form_of_other_authors_article(): void
    {
        $article = $this->makeArticle($this->makeUser('editor'));

        $this->actingAs($this->makeUser('editor'))
            ->get(route('profile.artikel.edit', $article))
            ->assertForbidden();
    }

    public function test_editor_cannot_update_other_authors_article(): void
    {
        $owner = $this->makeUser('editor');
        $article = $this->makeArticle($owner, ['title' => 'Judul Asli']);

        $this->actingAs($this->makeUser('editor'))
            ->put(route('profile.artikel.update', $article), $this->updatePayload())
            ->assertForbidden();

        $article->refresh();
        $this->assertSame('Judul Asli', $article->title);
        $this->assertSame($owner->id, (int) $article->user_id);
    }

    public function test_editor_cannot_delete_other_authors_article(): void
    {
        $article = $this->makeArticle($this->makeUser('editor'));

        $this->actingAs($this->makeUser('editor'))
            ->delete(route('profile.artikel.destroy', $article))
            ->assertForbidden();

        $this->assertModelExists($article);
    }

    public function test_editor_cannot_archive_other_authors_article(): void
    {
        $article = $this->makeArticle($this->makeUser('editor'));

        $this->actingAs($this->makeUser('editor'))
            ->patch(route('profile.artikel.archive', $article))
            ->assertForbidden();

        $this->assertSame('published', $article->fresh()->status);
    }

    public function test_editor_cannot_restore_other_authors_article(): void
    {
        $article = $this->makeArticle($this->makeUser('editor'), ['status' => 'archived', 'published_at' => null]);

        $this->actingAs($this->makeUser('editor'))
            ->patch(route('profile.artikel.restore', $article))
            ->assertForbidden();

        $this->assertSame('archived', $article->fresh()->status);
    }

    public function test_owner_can_view_edit_and_update_own_article(): void
    {
        $owner = $this->makeUser('editor');
        $article = $this->makeArticle($owner);

        $this->actingAs($owner)->get(route('profile.artikel.show', $article->slug))->assertOk();
        $this->actingAs($owner)->get(route('profile.artikel.edit', $article))->assertOk();

        $this->actingAs($owner)
            ->put(route('profile.artikel.update', $article), $this->updatePayload())
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('profile.artikel.index'));

        $article->refresh();
        $this->assertSame('Judul Hasil Edit', $article->title);
        $this->assertSame($owner->id, (int) $article->user_id);
    }

    public function test_owner_archive_clears_published_at_like_admin(): void
    {
        $owner = $this->makeUser('editor');
        $article = $this->makeArticle($owner);

        $this->actingAs($owner)->patch(route('profile.artikel.archive', $article))->assertRedirect();

        $article->refresh();
        $this->assertSame('archived', $article->status);
        $this->assertNull($article->published_at);
    }

    public function test_owner_can_restore_and_delete_own_article(): void
    {
        $owner = $this->makeUser('editor');
        $archived = $this->makeArticle($owner, ['status' => 'archived', 'published_at' => null]);
        $other = $this->makeArticle($owner);

        $this->actingAs($owner)->patch(route('profile.artikel.restore', $archived))->assertRedirect();
        $this->assertSame('published', $archived->fresh()->status);

        $this->actingAs($owner)->delete(route('profile.artikel.destroy', $other))->assertRedirect();
        $this->assertModelMissing($other);
    }

    public function test_admin_update_preserves_original_author(): void
    {
        $owner = $this->makeUser('editor');
        $admin = $this->makeUser('admin');
        $article = $this->makeArticle($owner);

        $this->actingAs($admin)
            ->put(route('admin.artikel.update', $article), $this->updatePayload())
            ->assertSessionHasNoErrors();

        $article->refresh();
        $this->assertSame('Judul Hasil Edit', $article->title);
        $this->assertSame($owner->id, (int) $article->user_id);
    }
}
