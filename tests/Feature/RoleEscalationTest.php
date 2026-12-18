<?php

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * MR-COR-01: privilege escalation & inkonsistensi role.
 */
class RoleEscalationTest extends TestCase
{
    use RefreshDatabase;

    private function makeUser(string $role, array $attributes = []): User
    {
        return User::factory()->create(array_merge([
            'role' => $role,
            'is_onboarded' => true,
        ], $attributes));
    }

    private function profilePayload(User $user, array $overrides = []): array
    {
        return array_merge([
            'name' => $user->name,
            'email' => $user->email,
        ], $overrides);
    }

    public function test_user_cannot_escalate_to_admin_via_profile_update(): void
    {
        $user = $this->makeUser('user');

        $this->actingAs($user)
            ->patch(route('profile.update'), $this->profilePayload($user, ['role' => 'admin']))
            ->assertSessionHasErrors('role');

        $this->assertSame('user', $user->fresh()->role);
    }

    public function test_editor_cannot_escalate_to_admin_via_profile_update(): void
    {
        $editor = $this->makeUser('editor');

        $this->actingAs($editor)
            ->patch(route('profile.update'), $this->profilePayload($editor, ['role' => 'admin']))
            ->assertSessionHasErrors('role');

        $this->assertSame('editor', $editor->fresh()->role);
    }

    public function test_user_can_switch_to_editor(): void
    {
        $user = $this->makeUser('user');

        $this->actingAs($user)
            ->patch(route('profile.update'), $this->profilePayload($user, ['role' => 'editor']))
            ->assertSessionHasNoErrors();

        $this->assertSame('editor', $user->fresh()->role);
    }

    public function test_editor_can_switch_back_to_user(): void
    {
        $editor = $this->makeUser('editor');

        $this->actingAs($editor)
            ->patch(route('profile.update'), $this->profilePayload($editor, ['role' => 'user']))
            ->assertSessionHasNoErrors();

        $this->assertSame('user', $editor->fresh()->role);
    }

    public function test_admin_keeps_admin_role_when_updating_profile(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)
            ->patch(route('profile.update'), $this->profilePayload($admin, [
                'name' => 'Admin Baru',
                'role' => 'admin',
            ]))
            ->assertSessionHasNoErrors();

        $admin->refresh();
        $this->assertSame('admin', $admin->role);
        $this->assertSame('Admin Baru', $admin->name);
    }

    public function test_admin_cannot_demote_self_via_profile_update(): void
    {
        $admin = $this->makeUser('admin');

        $this->actingAs($admin)
            ->patch(route('profile.update'), $this->profilePayload($admin, ['role' => 'user']));

        $this->assertSame('admin', $admin->fresh()->role);
    }

    public function test_user_role_cannot_access_article_management(): void
    {
        $user = $this->makeUser('user');

        $this->actingAs($user)->get(route('profile.artikel.index'))->assertForbidden();
        $this->actingAs($user)->get(route('profile.artikel.create'))->assertForbidden();
        $this->actingAs($user)->post(route('profile.artikel.store'), [])->assertForbidden();
    }

    public function test_editor_can_access_article_management(): void
    {
        $editor = $this->makeUser('editor');

        $this->actingAs($editor)->get(route('profile.artikel.index'))->assertOk();
        $this->actingAs($editor)->get(route('profile.artikel.create'))->assertOk();
    }

    public function test_onboarding_reader_choice_is_stored_as_user_role(): void
    {
        $user = $this->makeUser('user', ['is_onboarded' => false]);

        $this->actingAs($user)
            ->post(route('onboarding.store'), ['role' => 'user'])
            ->assertSessionHasNoErrors()
            ->assertRedirect(route('home'));

        $user->refresh();
        $this->assertSame('user', $user->role);
        $this->assertTrue($user->is_onboarded);
    }

    public function test_onboarding_rejects_legacy_viewer_and_admin_roles(): void
    {
        $user = $this->makeUser('user', ['is_onboarded' => false]);

        foreach (['viewer', 'admin'] as $role) {
            $this->actingAs($user)
                ->post(route('onboarding.store'), ['role' => $role])
                ->assertSessionHasErrors('role');
        }

        $this->assertSame('user', $user->fresh()->role);
        $this->assertFalse($user->fresh()->is_onboarded);
    }
}
