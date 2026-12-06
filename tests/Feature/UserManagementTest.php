<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class UserManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_create_a_user_with_hashed_password(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('users.store'), [
            'nip' => '199501012020011001',
            'name' => 'Guru Baru',
            'email' => 'guru.baru@sekolah.sch.id',
            'role' => 'guru',
            'is_active' => true,
            'password' => 'rahasia123',
            'password_confirmation' => 'rahasia123',
        ]);

        $response->assertRedirect(route('users.index'))
            ->assertSessionHas('status');

        $user = User::where('email', 'guru.baru@sekolah.sch.id')->firstOrFail();

        $this->assertSame('guru', $user->role);
        $this->assertTrue(Hash::check('rahasia123', $user->password));
        $this->assertDatabaseHas('audit_logs', ['event' => 'user.created']);
    }

    public function test_create_user_validates_unique_email_nip_and_password_strength(): void
    {
        $admin = User::factory()->admin()->create();
        $existing = User::factory()->create();

        $response = $this->actingAs($admin)->post(route('users.store'), [
            'nip' => $existing->nip,
            'name' => 'Guru Baru',
            'email' => $existing->email,
            'role' => 'guru',
            'is_active' => true,
            'password' => 'abc',
            'password_confirmation' => 'abc',
        ]);

        $response->assertSessionHasErrors(['nip', 'email', 'password']);
        $this->assertDatabaseCount('users', 2);
    }

    public function test_admin_can_update_user_without_changing_password(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create(['name' => 'Nama Lama']);
        $originalPassword = $user->password;

        $response = $this->actingAs($admin)->put(route('users.update', $user), [
            'nip' => $user->nip,
            'name' => 'Nama Baru',
            'email' => $user->email,
            'role' => 'guru',
            'is_active' => true,
            'password' => '',
            'password_confirmation' => '',
        ]);

        $response->assertRedirect(route('users.index'));

        $user->refresh();
        $this->assertSame('Nama Baru', $user->name);
        $this->assertSame($originalPassword, $user->password);
        $this->assertDatabaseHas('audit_logs', ['event' => 'user.updated']);
    }

    public function test_admin_cannot_deactivate_or_change_own_role(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->put(route('users.update', $admin), [
            'nip' => $admin->nip,
            'name' => $admin->name,
            'email' => $admin->email,
            'role' => 'guru',
            'is_active' => true,
        ])->assertSessionHasErrors('role');

        $this->actingAs($admin)->post(route('users.toggle-active', $admin))
            ->assertSessionHasErrors('user');

        $admin->refresh();
        $this->assertSame('admin', $admin->role);
        $this->assertTrue($admin->is_active);
    }

    public function test_admin_can_toggle_another_user_status(): void
    {
        $admin = User::factory()->admin()->create();
        $guru = User::factory()->create();

        $this->actingAs($admin)->post(route('users.toggle-active', $guru))
            ->assertRedirect();

        $this->assertFalse($guru->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['event' => 'user.deactivated']);

        $this->actingAs($admin)->post(route('users.toggle-active', $guru))
            ->assertRedirect();

        $this->assertTrue($guru->fresh()->is_active);
        $this->assertDatabaseHas('audit_logs', ['event' => 'user.activated']);
    }

    public function test_admin_can_reset_another_user_password_and_sees_it_once(): void
    {
        $admin = User::factory()->admin()->create();
        $guru = User::factory()->create();

        $response = $this->actingAs($admin)->post(route('users.reset-password', $guru));

        $response->assertRedirect(route('users.edit', $guru))
            ->assertSessionHas('generated_password');

        $temporaryPassword = session('generated_password');

        $this->assertIsString($temporaryPassword);
        $this->assertGreaterThanOrEqual(12, strlen($temporaryPassword));
        $this->assertTrue(Hash::check($temporaryPassword, $guru->fresh()->password));
        $this->assertDatabaseHas('audit_logs', ['event' => 'user.password_reset']);
    }

    public function test_tu_cannot_manage_users(): void
    {
        $tu = User::factory()->tu()->create();
        $guru = User::factory()->create();

        $this->actingAs($tu)->get(route('users.index'))->assertForbidden();
        $this->actingAs($tu)->post(route('users.toggle-active', $guru))->assertForbidden();
        $this->actingAs($tu)->post(route('users.reset-password', $guru))->assertForbidden();
    }

    public function test_index_can_filter_by_search_role_and_status(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Utama']);
        User::factory()->create(['name' => 'Budi Santoso', 'role' => 'guru']);
        User::factory()->tu()->create(['name' => 'Siti Aminah']);
        User::factory()->inactive()->create(['name' => 'Guru Nonaktif']);

        $response = $this->actingAs($admin)->get(route('users.index', ['search' => 'Budi']));
        $response->assertSee('Budi Santoso');
        $response->assertDontSee('Siti Aminah');

        $response = $this->actingAs($admin)->get(route('users.index', ['role' => 'tu']));
        $response->assertSee('Siti Aminah');
        $response->assertDontSee('Budi Santoso');

        $response = $this->actingAs($admin)->get(route('users.index', ['status' => 'inactive']));
        $response->assertSee('Guru Nonaktif');
        $response->assertDontSee('Budi Santoso');
    }

    public function test_create_and_edit_forms_render(): void
    {
        $admin = User::factory()->admin()->create();
        $user = User::factory()->create(['name' => 'Guru Contoh']);

        $this->actingAs($admin)->get(route('users.create'))
            ->assertOk()
            ->assertSee('Tambah Pengguna');

        $this->actingAs($admin)->get(route('users.edit', $user))
            ->assertOk()
            ->assertSee('Ubah Pengguna')
            ->assertSee('Guru Contoh')
            ->assertSee('Reset Kata Sandi');
    }
}
