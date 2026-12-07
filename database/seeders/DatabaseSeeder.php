<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\SchoolSetting;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // 1. Akun Admin Utama
        User::firstOrCreate(
            ['email' => 'admin@sekolah.sch.id'],
            [
                'nip' => '198501012010011001',
                'name' => 'Administrator Sekolah',
                'password' => Hash::make('password'),
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        // 2. Akun Guru Contoh
        User::firstOrCreate(
            ['email' => 'guru@sekolah.sch.id'],
            [
                'nip' => '199002022015021002',
                'name' => 'Budi Santoso, S.Pd.',
                'password' => Hash::make('password'),
                'role' => 'guru',
                'is_active' => true,
            ]
        );

        // 3. Akun Tata Usaha (TU) Contoh
        User::firstOrCreate(
            ['email' => 'tu@sekolah.sch.id'],
            [
                'nip' => '199203032018022003',
                'name' => 'Siti Aminah, A.Md.',
                'password' => Hash::make('password'),
                'role' => 'tu',
                'is_active' => true,
            ]
        );

        // 4. Konfigurasi Awal Sekolah (School Settings)
        SchoolSetting::firstOrCreate(
            ['id' => 1],
            [
                'school_name' => 'PKBM Tahfizh Attamam',
                'school_address' => 'Jl. Pendidikan No. 1, Kota Contoh',
                'school_latitude' => 0.47208057,
                'school_longitude' => 101.49237047,
                'radius_meter' => 50,
                'face_match_threshold' => 0.550,
                'min_confidence_score' => 0.850,
                'require_liveness' => true,
                'work_start_time' => '06:30:00',
                'late_threshold' => '07:15:00',
                'work_end_time' => '15:00:00',
                'work_days' => [1, 2, 3, 4, 5],
            ]
        );
    }
}
