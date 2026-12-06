<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class RoleAccessTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_is_redirected_from_protected_pages(): void
    {
        $this->get(route('settings.edit'))->assertRedirect(route('login'));
        $this->get(route('holidays.index'))->assertRedirect(route('login'));
        $this->get(route('users.index'))->assertRedirect(route('login'));
        $this->get(route('face-profiles.index'))->assertRedirect(route('login'));
        $this->get(route('audit-logs.index'))->assertRedirect(route('login'));
        $this->get(route('attendance.history'))->assertRedirect(route('login'));
    }

    public function test_guru_cannot_access_management_pages(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);

        $this->actingAs($guru)->get(route('reports.index'))->assertForbidden();
        $this->actingAs($guru)->get(route('settings.edit'))->assertForbidden();
        $this->actingAs($guru)->get(route('holidays.index'))->assertForbidden();
        $this->actingAs($guru)->get(route('face-profiles.index'))->assertForbidden();
        $this->actingAs($guru)->get(route('users.index'))->assertForbidden();
        $this->actingAs($guru)->get(route('audit-logs.index'))->assertForbidden();
    }

    public function test_tu_can_access_operational_pages_but_not_user_management(): void
    {
        $tu = User::factory()->tu()->create();

        $this->actingAs($tu)->get(route('reports.index'))->assertOk();
        $this->actingAs($tu)->get(route('settings.edit'))->assertOk();
        $this->actingAs($tu)->get(route('holidays.index'))->assertOk();
        $this->actingAs($tu)->get(route('face-profiles.index'))->assertOk();
        $this->actingAs($tu)->get(route('attendance.history'))->assertOk();

        $this->actingAs($tu)->get(route('users.index'))->assertForbidden();
        $this->actingAs($tu)->get(route('audit-logs.index'))->assertForbidden();
    }

    public function test_admin_can_access_all_management_pages(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->get(route('reports.index'))->assertOk();
        $this->actingAs($admin)->get(route('settings.edit'))->assertOk();
        $this->actingAs($admin)->get(route('holidays.index'))->assertOk();
        $this->actingAs($admin)->get(route('face-profiles.index'))->assertOk();
        $this->actingAs($admin)->get(route('users.index'))->assertOk();
        $this->actingAs($admin)->get(route('audit-logs.index'))->assertOk();
    }

    public function test_inactive_user_is_logged_out_on_next_request(): void
    {
        $user = User::factory()->inactive()->create(['role' => 'guru']);

        $this->actingAs($user)
            ->get(route('attendance.scan'))
            ->assertRedirect(route('login'))
            ->assertSessionHasErrors('email');

        $this->assertGuest();
    }
}
