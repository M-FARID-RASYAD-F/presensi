@extends('layouts.app', ['title' => 'Pengaturan Sekolah'])

@php
    $workDays = old('work_days', $setting->work_days ?? [1, 2, 3, 4, 5]);
    $workDays = array_map('intval', is_array($workDays) ? $workDays : []);
    $dayLabels = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
@endphp

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Pengaturan Sekolah</h1>
            <p class="text-sm text-slate-500 mt-1">Konfigurasi lokasi geofencing, ambang verifikasi wajah, jam kerja, dan hari aktif.</p>
        </div>
        <a href="{{ route('holidays.index') }}" class="inline-flex items-center px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 shadow-sm transition-colors space-x-2">
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
            <span>Kelola Hari Libur</span>
        </a>
    </div>

    <form method="POST" action="{{ route('settings.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        <!-- Identitas Sekolah -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
            <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Identitas Sekolah</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="school_name" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Nama Sekolah</label>
                    <input type="text" id="school_name" name="school_name" value="{{ old('school_name', $setting->school_name) }}"
                        class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                        placeholder="Contoh: SMA Negeri 1">
                </div>
                <div>
                    <label for="radius_meter" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Radius Geofencing (meter)</label>
                    <input type="number" id="radius_meter" name="radius_meter" min="10" max="1000" required value="{{ old('radius_meter', $setting->radius_meter ?? 50) }}"
                        class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                </div>
            </div>

            <div>
                <label for="school_address" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Alamat Sekolah</label>
                <textarea id="school_address" name="school_address" rows="2"
                    class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
                    placeholder="Alamat lengkap sekolah">{{ old('school_address', $setting->school_address) }}</textarea>
            </div>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="school_latitude" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Latitude</label>
                    <input type="number" step="any" min="-90" max="90" id="school_latitude" name="school_latitude" required value="{{ old('school_latitude', $setting->school_latitude ?? 0) }}"
                        class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                </div>
                <div>
                    <label for="school_longitude" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Longitude</label>
                    <input type="number" step="any" min="-180" max="180" id="school_longitude" name="school_longitude" required value="{{ old('school_longitude', $setting->school_longitude ?? 0) }}"
                        class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                </div>
            </div>
            <p class="text-xs text-slate-500">Titik koordinat pusat sekolah digunakan untuk validasi radius presensi (Haversine).</p>
        </div>

        <!-- Verifikasi Wajah -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
            <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Verifikasi Wajah</h2>

            <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                <div>
                    <label for="face_match_threshold" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Ambang Jarak Wajah (0.100 - 1.000)</label>
                    <input type="number" step="any" min="0.1" max="1" id="face_match_threshold" name="face_match_threshold" required value="{{ old('face_match_threshold', $setting->face_match_threshold ?? 0.550) }}"
                        class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                    <p class="text-xs text-slate-500 mt-1">Semakin kecil, semakin ketat. Standar: 0.550.</p>
                </div>
                <div>
                    <label for="min_confidence_score" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Skor Keyakinan Minimum (0.100 - 1.000)</label>
                    <input type="number" step="any" min="0.1" max="1" id="min_confidence_score" name="min_confidence_score" required value="{{ old('min_confidence_score', $setting->min_confidence_score ?? 0.850) }}"
                        class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                    <p class="text-xs text-slate-500 mt-1">Deteksi wajah di bawah nilai ini akan ditolak. Standar: 0.850.</p>
                </div>
            </div>

            <label class="flex items-start space-x-3 p-4 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer">
                <input type="checkbox" name="require_liveness" value="1" {{ old('require_liveness', $setting->require_liveness ?? true) ? 'checked' : '' }}
                    class="mt-0.5 h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                <span>
                    <span class="block text-sm font-semibold text-slate-900">Wajibkan deteksi liveness (kedipan mata)</span>
                    <span class="block text-xs text-slate-500">Matikan hanya jika perangkat kamera tidak mendukung deteksi kedipan. Melemahkan keamanan anti-spoofing.</span>
                </span>
            </label>
        </div>

        <!-- Jam Kerja -->
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-4">
            <h2 class="text-sm font-bold text-slate-900 uppercase tracking-wider">Jam Kerja</h2>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="work_start_time" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Jam Masuk</label>
                    <input type="time" id="work_start_time" name="work_start_time" required value="{{ old('work_start_time', substr((string) ($setting->work_start_time ?? '06:30:00'), 0, 5)) }}"
                        class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                </div>
                <div>
                    <label for="late_threshold" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Batas Toleransi</label>
                    <input type="time" id="late_threshold" name="late_threshold" required value="{{ old('late_threshold', substr((string) ($setting->late_threshold ?? '07:15:00'), 0, 5)) }}"
                        class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                </div>
                <div>
                    <label for="work_end_time" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Jam Pulang</label>
                    <input type="time" id="work_end_time" name="work_end_time" value="{{ old('work_end_time', $setting->work_end_time ? substr((string) $setting->work_end_time, 0, 5) : '') }}"
                        class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                </div>
            </div>

            <div>
                <span class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-2">Hari Kerja</span>
                <div class="flex flex-wrap gap-2">
                    @foreach ($dayLabels as $value => $label)
                        <label class="inline-flex items-center px-3 py-2 rounded-xl border {{ in_array($value, $workDays, true) ? 'border-indigo-300 bg-indigo-50 text-indigo-800' : 'border-slate-200 bg-white text-slate-600' }} text-xs font-semibold cursor-pointer transition-colors">
                            <input type="checkbox" name="work_days[]" value="{{ $value }}" {{ in_array($value, $workDays, true) ? 'checked' : '' }}
                                class="mr-2 h-3.5 w-3.5 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
                            {{ $label }}
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end space-x-3">
            <button type="submit" class="inline-flex items-center px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition-colors">
                Simpan Pengaturan
            </button>
        </div>
    </form>
</div>
@endsection
