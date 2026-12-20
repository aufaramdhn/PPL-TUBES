<?php

// QA: Rafi | Regression Suite Gelombang 3 | Branch: test/regression-suite
// Modul: Auth, Onboarding, Komentar, Search, Admin dashboard access

use App\Models\Article;
use App\Models\Category;
use App\Models\Comment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

uses(TestCase::class, RefreshDatabase::class);

// AUTH — Register & Login

test('REG-AUTH-01: user baru dapat mendaftar dengan data valid dan diarahkan ke login', function () {
    $response = $this->post(route('register.submit'), [
        'name'                  => 'User Baru',
        'email'                 => 'userbaru@example.com',
        'password'              => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertRedirect(route('login'));
    $this->assertDatabaseHas('users', ['email' => 'userbaru@example.com']);
});

test('REG-AUTH-02: register ditolak saat email sudah terdaftar', function () {
    User::factory()->create(['email' => 'duplikat@example.com']);

    $response = $this->post(route('register.submit'), [
        'name'                  => 'User Duplikat',
        'email'                 => 'duplikat@example.com',
        'password'              => 'password123',
        'password_confirmation' => 'password123',
    ]);

    $response->assertSessionHasErrors('email');
});

test('REG-AUTH-03: login berhasil dengan kredensial valid dan diarahkan ke home', function () {
    $user = User::factory()->create([
        'password'     => bcrypt('password123'),
        'is_onboarded' => true,
    ]);

    $response = $this->post(route('auth.authenticate'), [
        'email'    => $user->email,
        'password' => 'password123',
    ]);

    $response->assertRedirect(route('home'));
    $this->assertAuthenticatedAs($user);
});

test('REG-AUTH-04: login ditolak dengan password salah', function () {
    $user = User::factory()->create(['password' => bcrypt('benar123')]);

    $response = $this->post(route('auth.authenticate'), [
        'email'    => $user->email,
        'password' => 'salah123',
    ]);

    $response->assertSessionHasErrors('email');
    $this->assertGuest();
});

test('REG-AUTH-05: logout berhasil dan session dihapus', function () {
    $user = User::factory()->create(['is_onboarded' => true]);

    $this->actingAs($user)->post(route('logout'))->assertRedirect(route('home'));
    $this->assertGuest();
});

// ONBOARDING

test('REG-ONB-01: user belum onboarding diarahkan ke onboarding saat akses profil', function () {
    $user = User::factory()->create(['is_onboarded' => false]);
    $user->markEmailAsVerified();

    $this->actingAs($user)
        ->get(route('profile.index'))
        ->assertRedirect(route('onboarding.index'));
});

test('REG-ONB-02: user dapat menyelesaikan onboarding dengan role user', function () {
    $user = User::factory()->create(['is_onboarded' => false, 'role' => 'user']);
    $user->markEmailAsVerified();

    $this->actingAs($user)
        ->post(route('onboarding.store'), ['role' => 'user'])
        ->assertRedirect(route('home'));

    expect($user->fresh()->is_onboarded)->toBeTrue();
    expect($user->fresh()->role)->toBe('user');
});

test('REG-ONB-03: user dapat menyelesaikan onboarding dengan role editor', function () {
    $user = User::factory()->create(['is_onboarded' => false, 'role' => 'user']);
    $user->markEmailAsVerified();

    $this->actingAs($user)
        ->post(route('onboarding.store'), ['role' => 'editor'])
        ->assertRedirect(route('home'));

    expect($user->fresh()->role)->toBe('editor');
});

// KOMENTAR

test('REG-COM-01: user login dapat menambahkan komentar pada artikel published', function () {
    $user     = User::factory()->create(['is_onboarded' => true]);
    $category = Category::create(['name' => 'Test', 'slug' => 'test']);
    $article  = Article::factory()->create([
        'user_id'      => $user->id,
        'category_id'  => $category->id,
        'status'       => 'published',
        'published_at' => now(),
    ]);

    $response = $this->actingAs($user)->post(route('artikel.comment.store'), [
        'article_id' => $article->id,
        'content'    => 'Komentar dari regression test.',
    ]);

    $response->assertRedirect();
    $this->assertDatabaseHas('comments', [
        'article_id' => $article->id,
        'user_id'    => $user->id,
    ]);
});

test('REG-COM-02: guest tidak dapat menambahkan komentar', function () {
    $user     = User::factory()->create(['is_onboarded' => true]);
    $category = Category::create(['name' => 'Test2', 'slug' => 'test2']);
    $article  = Article::factory()->create([
        'user_id'      => $user->id,
        'category_id'  => $category->id,
        'status'       => 'published',
        'published_at' => now(),
    ]);

    $this->post(route('artikel.comment.store'), [
        'article_id' => $article->id,
        'content'    => 'Komentar tanpa login.',
    ])->assertRedirect(route('login'));
});

test('REG-COM-03: user hanya dapat menghapus komentar miliknya sendiri', function () {
    $user     = User::factory()->create(['is_onboarded' => true]);
    $other    = User::factory()->create(['is_onboarded' => true]);
    $category = Category::create(['name' => 'Test3', 'slug' => 'test3']);
    $article  = Article::factory()->create([
        'user_id'      => $user->id,
        'category_id'  => $category->id,
        'status'       => 'published',
        'published_at' => now(),
    ]);

    $comment = Comment::create([
        'article_id' => $article->id,
        'user_id'    => $other->id,
        'content'    => 'Komentar milik orang lain.',
        'status'     => 'approved',
    ]);

    $this->actingAs($user)
        ->delete(route('artikel.comment.destroy', $comment))
        ->assertForbidden();

    $this->assertModelExists($comment);
});

// SEARCH

test('REG-SRC-01: pencarian artikel mengembalikan hasil yang relevan', function () {
    $user     = User::factory()->create(['is_onboarded' => true]);
    $category = Category::create(['name' => 'Nasional', 'slug' => 'nasional']);

    $artikel1 = Article::factory()->create([
        'user_id'      => $user->id,
        'category_id'  => $category->id,
        'title'        => 'Berita Ekonomi Terkini',
        'slug'         => 'berita-ekonomi-terkini',
        'status'       => 'published',
        'published_at' => now(),
    ]);
    $artikel1->blocks()->create(['type' => 'text', 'content' => 'Isi berita ekonomi.', 'position' => 1]);

    $artikel2 = Article::factory()->create([
        'user_id'      => $user->id,
        'category_id'  => $category->id,
        'title'        => 'Olahraga Hari Ini',
        'slug'         => 'olahraga-hari-ini',
        'status'       => 'published',
        'published_at' => now(),
    ]);
    $artikel2->blocks()->create(['type' => 'text', 'content' => 'Isi berita olahraga.', 'position' => 1]);

    $response = $this->get(route('home.search', ['search' => 'Ekonomi']));

    $response->assertOk()
        ->assertViewHas('articles', fn ($paginator) =>
            $paginator->getCollection()->contains('title', 'Berita Ekonomi Terkini') &&
            ! $paginator->getCollection()->contains('title', 'Olahraga Hari Ini')
        );
});

test('REG-SRC-02: pencarian tanpa keyword diarahkan ke halaman home', function () {
    $this->get(route('home.search'))->assertRedirect(route('home'));
});

// ADMIN DASHBOARD ACCESS

test('REG-ADM-01: non-admin tidak dapat mengakses dashboard admin', function () {
    $user = User::factory()->create(['role' => 'user', 'is_onboarded' => true]);

    $this->actingAs($user)
        ->get(route('admin.dashboard.index'))
        ->assertForbidden();
});

test('REG-ADM-02: admin dapat mengakses dashboard', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_onboarded' => true]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard.index'))
        ->assertOk();
});

test('REG-ADM-03: banned user di-logout dan diarahkan ke login saat akses dashboard admin', function () {
    $admin = User::factory()->create(['role' => 'admin', 'is_onboarded' => true, 'is_banned' => true]);

    $this->actingAs($admin)
        ->get(route('admin.dashboard.index'))
        ->assertRedirect(route('login'));

    $this->assertGuest();
});
