<?php

namespace Tests\Feature;

use App\Models\Article;
use App\Models\ArticleBlock;
use App\Models\Category;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * MR-COR-03: Stored XSS pada konten blok artikel.
 */
class ArticleXssSanitizationTest extends TestCase
{
    use RefreshDatabase;

    private const PAYLOAD = '<p>Halo <strong>dunia</strong></p>'
        .'<script>alert("xss-script")</script>'
        .'<img src="x" onerror="alert(\'xss-onerror\')">'
        .'<p onclick="alert(\'xss-onclick\')">klik</p>'
        .'<a href="javascript:alert(\'xss-href\')">tautan jahat</a>'
        .'<iframe src="https://evil.example"></iframe>';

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

    /** Simulasikan data lama yang sudah tersimpan mentah di database (tanpa lewat model). */
    private function makeArticleWithRawBlock(string $html): Article
    {
        $author = $this->makeUser('editor');
        $slug = 'artikel-'.uniqid();

        $article = Article::forceCreate([
            'user_id' => $author->id,
            'category_id' => $this->category->id,
            'title' => 'Judul '.$slug,
            'slug' => $slug,
            'status' => 'published',
            'views' => 0,
            'published_at' => now(),
        ]);

        DB::table('article_blocks')->insert([
            'article_id' => $article->id,
            'type' => 'text',
            'content' => $html,
            'position' => 1,
            'created_at' => now(),
            'updated_at' => now(),
        ]);

        return $article;
    }

    private function assertNoXss(string $html): void
    {
        $this->assertStringNotContainsString('xss-script', $html);
        $this->assertStringNotContainsString('onerror', $html);
        $this->assertStringNotContainsString('xss-onclick', $html);
        $this->assertStringNotContainsString('javascript:', $html);
        $this->assertStringNotContainsString('evil.example', $html);
    }

    public function test_public_article_page_does_not_render_raw_xss_payload(): void
    {
        $article = $this->makeArticleWithRawBlock(self::PAYLOAD);

        $html = $this->get(route('articles.show', $article->slug))->assertOk()->getContent();

        $this->assertNoXss($html);
        $this->assertStringContainsString('<strong>dunia</strong>', $html);
    }

    public function test_admin_article_page_does_not_render_raw_xss_payload(): void
    {
        $article = $this->makeArticleWithRawBlock(self::PAYLOAD);

        $html = $this->actingAs($this->makeUser('admin'))
            ->get(route('admin.artikel.show', $article->slug))
            ->assertOk()
            ->getContent();

        $this->assertNoXss($html);
        $this->assertStringContainsString('<strong>dunia</strong>', $html);
    }

    public function test_content_is_sanitized_before_saving_from_user_article_form(): void
    {
        $editor = $this->makeUser('editor');

        $this->actingAs($editor)->post(route('profile.artikel.store'), [
            'title' => 'Artikel Uji XSS',
            'category_id' => $this->category->id,
            'blocks' => [['type' => 'text', 'content' => self::PAYLOAD]],
        ])->assertSessionHasNoErrors();

        $stored = DB::table('article_blocks')->value('content');
        $this->assertNoXss($stored);
        $this->assertStringContainsString('<strong>dunia</strong>', $stored);
    }

    public function test_content_is_sanitized_before_saving_from_admin_form(): void
    {
        $this->actingAs($this->makeUser('admin'))->post(route('admin.artikel.store'), [
            'title' => 'Artikel Uji XSS Admin',
            'category_id' => $this->category->id,
            'blocks' => [['type' => 'text', 'content' => self::PAYLOAD]],
        ])->assertSessionHasNoErrors();

        $stored = DB::table('article_blocks')->value('content');
        $this->assertNoXss($stored);
    }

    public function test_safe_quill_formatting_is_preserved(): void
    {
        $quillHtml = '<p><strong>tebal</strong> <em>miring</em> <u>garis</u></p>'
            .'<ol><li data-list="bullet">satu</li><li data-list="ordered">dua</li></ol>'
            .'<p><a href="https://contoh.com" target="_blank" rel="noopener noreferrer">tautan</a></p>';

        $block = ArticleBlock::create([
            'article_id' => $this->makeArticleWithRawBlock('<p>x</p>')->id,
            'type' => 'text',
            'content' => $quillHtml,
            'position' => 2,
        ]);

        $stored = DB::table('article_blocks')->where('id', $block->id)->value('content');

        foreach (['<strong>tebal</strong>', '<em>miring</em>', '<u>garis</u>', '<ol>', 'data-list="bullet"', 'href="https://contoh.com"'] as $fragment) {
            $this->assertStringContainsString($fragment, $stored);
        }
    }
}
