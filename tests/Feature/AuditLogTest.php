<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\AuditLog;
use App\Models\Holiday;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class AuditLogTest extends TestCase
{
    use RefreshDatabase;

    public function test_admin_can_view_audit_logs_with_actor_information(): void
    {
        $admin = User::factory()->admin()->create(['name' => 'Admin Audit']);
        AuditLog::create([
            'user_id' => $admin->id,
            'event' => 'user.created',
            'auditable_type' => User::class,
            'auditable_id' => 99,
            'new_values' => ['name' => 'Pengguna Baru'],
            'created_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('audit-logs.index'));

        $response->assertOk();
        $response->assertSee('user.created');
        $response->assertSee('Admin Audit');
    }

    public function test_audit_log_can_be_filtered_by_event(): void
    {
        $admin = User::factory()->admin()->create();
        AuditLog::create(['user_id' => $admin->id, 'event' => 'auth.login', 'created_at' => now()]);
        AuditLog::create(['user_id' => $admin->id, 'event' => 'user.created', 'created_at' => now()]);

        $response = $this->actingAs($admin)->get(route('audit-logs.index', ['event' => 'auth.login']));

        $response->assertOk();
        $response->assertSee('auth.login');
        $response->assertViewHas('logs', fn ($logs): bool => $logs->total() === 1);
        $this->assertSame('auth.login', $response->viewData('logs')->first()->event);
    }

    public function test_holiday_creation_writes_an_audit_entry(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)->post(route('holidays.store'), [
            'date' => '2026-12-25',
            'name' => 'Hari Natal',
            'type' => 'nasional',
        ]);

        $log = AuditLog::query()->where('event', 'holiday.created')->first();

        $this->assertNotNull($log);
        $this->assertSame($admin->id, $log->user_id);
        $this->assertSame(Holiday::class, $log->auditable_type);
        $this->assertSame('Hari Natal', $log->new_values['name']);
    }

    public function test_audit_log_records_request_ip_address(): void
    {
        $admin = User::factory()->admin()->create();

        $this->actingAs($admin)
            ->withServerVariables(['REMOTE_ADDR' => '192.168.1.50'])
            ->post(route('holidays.store'), [
                'date' => '2026-12-26',
                'name' => 'Cuti Bersama',
                'type' => 'cuti_bersama',
            ]);

        $this->assertDatabaseHas('audit_logs', [
            'event' => 'holiday.created',
            'ip_address' => '192.168.1.50',
        ]);
    }

    public function test_audit_log_displays_details_when_only_old_values_exist(): void
    {
        $admin = User::factory()->admin()->create();
        AuditLog::create([
            'user_id' => $admin->id,
            'event' => 'holiday.deleted',
            'old_values' => ['name' => 'Libur Dihapus'],
            'new_values' => null,
            'created_at' => now(),
        ]);

        $response = $this->actingAs($admin)->get(route('audit-logs.index'));

        $response->assertOk();
        $response->assertSee('Lihat data');
        $response->assertSee('Libur Dihapus');
    }
}
