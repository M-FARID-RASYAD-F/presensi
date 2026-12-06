<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\UpdateSchoolSettingRequest;
use App\Models\SchoolSetting;
use App\Services\AuditLogger;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;

class SchoolSettingController extends Controller
{
    /**
     * Tampilkan formulir pengaturan sekolah.
     */
    public function edit(): View
    {
        $setting = SchoolSetting::current() ?? new SchoolSetting([
            'school_latitude' => 0,
            'school_longitude' => 0,
            'radius_meter' => 50,
            'face_match_threshold' => 0.550,
            'min_confidence_score' => 0.850,
            'require_liveness' => true,
            'work_start_time' => '06:30:00',
            'late_threshold' => '07:15:00',
            'work_end_time' => '15:00:00',
            'work_days' => [1, 2, 3, 4, 5],
        ]);

        return view('settings.edit', [
            'setting' => $setting,
        ]);
    }

    /**
     * Simpan perubahan pengaturan sekolah.
     */
    public function update(UpdateSchoolSettingRequest $request, AuditLogger $auditLogger): RedirectResponse
    {
        $data = $request->validated();
        $data['work_start_time'] = $this->normalizeTime((string) $data['work_start_time']);
        $data['late_threshold'] = $this->normalizeTime((string) $data['late_threshold']);
        $data['work_end_time'] = filled($data['work_end_time'] ?? null)
            ? $this->normalizeTime((string) $data['work_end_time'])
            : null;
        $data['work_days'] = array_values(array_map('intval', $data['work_days']));

        $setting = SchoolSetting::current() ?? new SchoolSetting;
        $oldValues = $setting->exists ? $setting->toArray() : [];

        $setting->fill($data);
        $setting->save();

        $auditLogger->log('school_setting.updated', $setting, $oldValues, $setting->fresh()?->toArray() ?? []);

        return redirect()
            ->route('settings.edit')
            ->with('status', 'Pengaturan sekolah berhasil diperbarui.');
    }

    /**
     * Normalize HH:MM to HH:MM:SS for database storage.
     */
    protected function normalizeTime(string $value): string
    {
        return strlen($value) === 5 ? $value.':00' : $value;
    }
}
