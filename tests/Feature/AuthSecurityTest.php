<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Tests\TestCase;

class AuthSecurityTest extends TestCase
{
    use RefreshDatabase;

    public function test_active_user_without_face_profile_is_redirected_to_enrollment(): void
    {
        $user = User::factory()->create([
            'email' => 'guru@sekolah.sch.id',
            'password' => 'rahasia123',
        ]);

        $response = $this->post(route('login.post'), [
            'email' => 'guru@sekolah.sch.id',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect(route('profile.enroll-face'));
        $this->assertAuthenticatedAs($user);
        $this->assertDatabaseHas('audit_logs', ['event' => 'auth.login', 'user_id' => $user->id]);
    }

    public function test_user_with_approved_face_is_redirected_to_scan_page(): void
    {
        $user = User::factory()->withApprovedFace()->create([
            'email' => 'guru@sekolah.sch.id',
            'password' => 'rahasia123',
        ]);

        $response = $this->post(route('login.post'), [
            'email' => 'guru@sekolah.sch.id',
            'password' => 'rahasia123',
        ]);

        $response->assertRedirect(route('attendance.scan'));
        $this->assertAuthenticatedAs($user);
    }

    public function test_inactive_user_cannot_login(): void
    {
        User::factory()->inactive()->create([
            'email' => 'guru@sekolah.sch.id',
            'password' => 'rahasia123',
        ]);

        $response = $this->post(route('login.post'), [
            'email' => 'guru@sekolah.sch.id',
            'password' => 'rahasia123',
        ]);

        $response->assertSessionHasErrors('email');
        $this->assertGuest();
    }

    public function test_failed_login_is_audited_without_authentication(): void
    {
        User::factory()->create([
            'email' => 'guru@sekolah.sch.id',
            'password' => 'rahasia123',
        ]);

        $this->post(route('login.post'), [
            'email' => 'guru@sekolah.sch.id',
            'password' => 'salah-total',
        ])->assertSessionHasErrors('email');

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', [
            'event' => 'auth.failed',
            'user_id' => null,
        ]);
    }

    public function test_login_attempts_are_rate_limited_after_five_failures(): void
    {
        User::factory()->create([
            'email' => 'guru@sekolah.sch.id',
            'password' => 'rahasia123',
        ]);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.post'), [
                'email' => 'guru@sekolah.sch.id',
                'password' => 'salah-total',
            ])->assertSessionHasErrors('email');
        }

        $this->post(route('login.post'), [
            'email' => 'guru@sekolah.sch.id',
            'password' => 'salah-total',
        ])->assertStatus(429);
    }

    public function test_successful_logins_from_the_same_ip_are_never_rate_limited(): void
    {
        $users = User::factory()->count(6)->create(['password' => 'rahasia123']);

        foreach ($users as $user) {
            $this->post(route('login.post'), [
                'email' => $user->email,
                'password' => 'rahasia123',
            ])->assertRedirect(route('profile.enroll-face'));

            $this->post(route('logout'));
        }

        $this->assertGuest();
    }

    public function test_failed_logins_for_one_email_do_not_block_another_email_from_the_same_ip(): void
    {
        User::factory()->create(['email' => 'guru-a@sekolah.sch.id', 'password' => 'rahasia123']);
        $other = User::factory()->create(['email' => 'guru-b@sekolah.sch.id', 'password' => 'rahasia123']);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.post'), [
                'email' => 'guru-a@sekolah.sch.id',
                'password' => 'salah-total',
            ])->assertSessionHasErrors('email');
        }

        $this->post(route('login.post'), [
            'email' => 'guru-b@sekolah.sch.id',
            'password' => 'rahasia123',
        ])->assertRedirect(route('profile.enroll-face'));

        $this->assertAuthenticatedAs($other);
    }

    public function test_locked_out_email_is_rejected_even_with_the_correct_password(): void
    {
        User::factory()->create(['email' => 'guru@sekolah.sch.id', 'password' => 'rahasia123']);

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.post'), [
                'email' => 'guru@sekolah.sch.id',
                'password' => 'salah-total',
            ])->assertSessionHasErrors('email');
        }

        $this->post(route('login.post'), [
            'email' => 'guru@sekolah.sch.id',
            'password' => 'rahasia123',
        ])->assertStatus(429)
            ->assertHeader('Retry-After');

        $this->assertGuest();
    }

    public function test_successful_login_resets_the_failed_attempt_counter_of_that_email(): void
    {
        User::factory()->create(['email' => 'guru@sekolah.sch.id', 'password' => 'rahasia123']);

        for ($i = 0; $i < 4; $i++) {
            $this->post(route('login.post'), [
                'email' => 'guru@sekolah.sch.id',
                'password' => 'salah-total',
            ])->assertSessionHasErrors('email');
        }

        $this->post(route('login.post'), [
            'email' => 'guru@sekolah.sch.id',
            'password' => 'rahasia123',
        ])->assertRedirect(route('profile.enroll-face'));

        $this->post(route('logout'));

        for ($i = 0; $i < 5; $i++) {
            $this->post(route('login.post'), [
                'email' => 'guru@sekolah.sch.id',
                'password' => 'salah-total',
            ])->assertSessionHasErrors('email');
        }
    }

    public function test_failed_logins_across_many_emails_from_one_ip_are_rate_limited(): void
    {
        for ($i = 1; $i <= 20; $i++) {
            $this->post(route('login.post'), [
                'email' => "tebakan-{$i}@sekolah.sch.id",
                'password' => 'salah-total',
            ])->assertSessionHasErrors('email');
        }

        $this->post(route('login.post'), [
            'email' => 'tebakan-21@sekolah.sch.id',
            'password' => 'salah-total',
        ])->assertStatus(429);
    }

    public function test_logout_ends_session_and_is_audited(): void
    {
        $user = User::factory()->withApprovedFace()->create();

        $this->actingAs($user)->post(route('logout'))->assertRedirect(route('login'));

        $this->assertGuest();
        $this->assertDatabaseHas('audit_logs', ['event' => 'auth.logout', 'user_id' => $user->id]);
    }

    public function test_user_can_change_password_with_current_password(): void
    {
        $user = User::factory()->create(['password' => 'rahasia123']);

        $response = $this->actingAs($user)->put(route('password.update'), [
            'current_password' => 'rahasia123',
            'password' => 'rahasiaBaru456',
            'password_confirmation' => 'rahasiaBaru456',
        ]);

        $response->assertRedirect(route('password.edit'))
            ->assertSessionHas('status');

        $this->assertTrue(Hash::check('rahasiaBaru456', $user->fresh()->password));
        $this->assertDatabaseHas('audit_logs', ['event' => 'user.password_changed', 'user_id' => $user->id]);
    }

    public function test_password_change_requires_correct_current_password_and_strong_new_password(): void
    {
        $user = User::factory()->create(['password' => 'rahasia123']);

        $response = $this->actingAs($user)->put(route('password.update'), [
            'current_password' => 'salah',
            'password' => 'abc',
            'password_confirmation' => 'abc',
        ]);

        $response->assertSessionHasErrors(['current_password', 'password']);
        $this->assertTrue(Hash::check('rahasia123', $user->fresh()->password));
    }

    public function test_password_form_renders(): void
    {
        $user = User::factory()->create();

        $this->actingAs($user)->get(route('password.edit'))
            ->assertOk()
            ->assertSee('Ganti Kata Sandi');
    }
}
