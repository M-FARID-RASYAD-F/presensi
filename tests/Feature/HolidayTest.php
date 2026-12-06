<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Enums\HolidayType;
use App\Models\Holiday;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class HolidayTest extends TestCase
{
    use RefreshDatabase;

    public function test_tu_can_create_a_holiday(): void
    {
        $tu = User::factory()->tu()->create();

        $response = $this->actingAs($tu)->post(route('holidays.store'), [
            'date' => '2026-08-17',
            'name' => 'Hari Kemerdekaan RI',
            'type' => HolidayType::Nasional->value,
            'description' => 'Libur nasional.',
        ]);

        $response->assertRedirect(route('holidays.index'))
            ->assertSessionHas('status');

        $this->assertDatabaseHas('holidays', [
            'date' => '2026-08-17',
            'name' => 'Hari Kemerdekaan RI',
            'type' => HolidayType::Nasional->value,
        ]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'holiday.created']);
    }

    public function test_holiday_date_must_be_unique(): void
    {
        Holiday::factory()->create(['date' => '2026-08-17']);
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('holidays.store'), [
            'date' => '2026-08-17',
            'name' => 'Duplikat',
            'type' => HolidayType::Sekolah->value,
        ]);

        $response->assertSessionHasErrors('date');
        $this->assertDatabaseCount('holidays', 1);
    }

    public function test_holiday_type_must_be_valid(): void
    {
        $admin = User::factory()->admin()->create();

        $response = $this->actingAs($admin)->post(route('holidays.store'), [
            'date' => '2026-09-01',
            'name' => 'Libur Tidak Valid',
            'type' => 'tidak-ada',
        ]);

        $response->assertSessionHasErrors('type');
    }

    public function test_admin_can_update_a_holiday(): void
    {
        $admin = User::factory()->admin()->create();
        $holiday = Holiday::factory()->create([
            'date' => '2026-09-01',
            'name' => 'Nama Lama',
            'type' => HolidayType::Sekolah,
        ]);

        $response = $this->actingAs($admin)->put(route('holidays.update', $holiday), [
            'date' => '2026-09-02',
            'name' => 'Nama Baru',
            'type' => HolidayType::CutiBersama->value,
        ]);

        $response->assertRedirect(route('holidays.index'));

        $this->assertDatabaseHas('holidays', [
            'id' => $holiday->id,
            'date' => '2026-09-02',
            'name' => 'Nama Baru',
            'type' => HolidayType::CutiBersama->value,
        ]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'holiday.updated']);
    }

    public function test_admin_can_delete_a_holiday(): void
    {
        $admin = User::factory()->admin()->create();
        $holiday = Holiday::factory()->create();

        $this->actingAs($admin)->delete(route('holidays.destroy', $holiday))
            ->assertRedirect(route('holidays.index'));

        $this->assertDatabaseMissing('holidays', ['id' => $holiday->id]);
        $this->assertDatabaseHas('audit_logs', ['event' => 'holiday.deleted']);
    }

    public function test_guru_cannot_manage_holidays(): void
    {
        $guru = User::factory()->create(['role' => 'guru']);

        $this->actingAs($guru)->post(route('holidays.store'), [
            'date' => '2026-08-17',
            'name' => 'Hari Kemerdekaan RI',
            'type' => HolidayType::Nasional->value,
        ])->assertForbidden();

        $this->assertDatabaseCount('holidays', 0);
    }

    public function test_index_filters_holidays_by_year(): void
    {
        $admin = User::factory()->admin()->create();
        Holiday::factory()->create(['date' => '2025-12-25', 'name' => 'Natal 2025']);
        Holiday::factory()->create(['date' => '2026-12-25', 'name' => 'Natal 2026']);

        $response = $this->actingAs($admin)->get(route('holidays.index', ['year' => 2026]));

        $response->assertOk();
        $response->assertSee('Natal 2026');
        $response->assertDontSee('Natal 2025');
    }

    public function test_create_and_edit_forms_render(): void
    {
        $admin = User::factory()->admin()->create();
        $holiday = Holiday::factory()->create(['name' => 'Libur Sekolah']);

        $this->actingAs($admin)->get(route('holidays.create'))
            ->assertOk()
            ->assertSee('Tambah Hari Libur');

        $this->actingAs($admin)->get(route('holidays.edit', $holiday))
            ->assertOk()
            ->assertSee('Ubah Hari Libur')
            ->assertSee('Libur Sekolah');
    }

    public function test_index_without_year_filter_displays_all_years(): void
    {
        $admin = User::factory()->admin()->create();
        Holiday::factory()->create(['date' => '2025-12-25', 'name' => 'Natal 2025']);
        Holiday::factory()->create(['date' => '2026-12-25', 'name' => 'Natal 2026']);

        $response = $this->actingAs($admin)->get(route('holidays.index'));

        $response->assertOk();
        $response->assertSee('Semua Tahun');
        $response->assertSee('Natal 2025');
        $response->assertSee('Natal 2026');
    }
}
