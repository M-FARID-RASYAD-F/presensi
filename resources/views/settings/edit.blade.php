@extends('layouts.app', ['title' => 'Pengaturan Sekolah'])

@php
    $workDays = old('work_days', $setting->work_days ?? [1, 2, 3, 4, 5]);
    $workDays = array_map('intval', is_array($workDays) ? $workDays : []);
    $dayLabels = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];
@endphp

@section('page-header')
    <h1 class="text-xl sm:text-2xl font-extrabold text-[#212A3E] tracking-tight">Pengaturan Sekolah</h1>
    <p class="mt-0.5 text-xs text-[#394867]">Konfigurasi lokasi geofencing, ambang verifikasi wajah, jam kerja &amp; hari aktif.</p>
@endsection

@section('content')
<div class="space-y-5">
    <!-- Subnav + Manage Holidays Button -->
    <div class="anim-enter flex flex-wrap items-center justify-between gap-3" style="--stagger: 0;">
        <x-subnav />
        <a href="{{ route('holidays.index') }}"
            class="btn-ice-secondary inline-flex items-center gap-2 rounded-xl px-4 py-2 text-xs font-bold ml-auto">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
            </svg>
            <span>Kelola Hari Libur &rarr;</span>
        </a>
    </div>

    <form method="POST" action="{{ route('settings.update') }}" class="space-y-6">
        @csrf
        @method('PUT')

        <!-- 2-Col Top Section -->
        <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
            <!-- Card 1: Identitas & Geofencing Sekolah -->
            <div style="--stagger: 1;" class="anim-enter card-surface relative overflow-hidden rounded-[22px] p-6 space-y-4">
                <span aria-hidden="true" class="absolute right-0 top-1/2 h-14 w-1.5 -translate-y-1/2 rounded-l-full bg-[#212A3E]"></span>
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-[#212A3E]">Identitas &amp; Geofencing Sekolah</h2>

                <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                    <div class="sm:col-span-2">
                        <label for="school_name" class="block text-xs font-semibold text-[#394867] mb-1.5">Nama Sekolah</label>
                        <input type="text" id="school_name" name="school_name" value="{{ old('school_name', $setting->school_name) }}"
                            placeholder="Contoh: SMA Negeri 1"
                            class="input-ice w-full rounded-xl px-3.5 py-2.5 text-sm">
                    </div>
                    <div>
                        <label for="radius_meter" class="block text-xs font-semibold text-[#394867] mb-1.5">Radius (m)</label>
                        <input type="number" id="radius_meter" name="radius_meter" min="10" max="1000" required value="{{ old('radius_meter', $setting->radius_meter ?? 50) }}"
                            class="input-ice w-full rounded-xl px-3.5 py-2.5 text-sm">
                    </div>
                </div>

                <div>
                    <label for="school_address" class="block text-xs font-semibold text-[#394867] mb-1.5">Alamat Sekolah</label>
                    <textarea id="school_address" name="school_address" rows="2"
                        placeholder="Alamat lengkap sekolah"
                        class="input-ice w-full rounded-xl px-3.5 py-2.5 text-sm">{{ old('school_address', $setting->school_address) }}</textarea>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="school_latitude" class="block text-xs font-semibold text-[#394867] mb-1.5">Latitude Pusat</label>
                        <input type="number" step="any" min="-90" max="90" id="school_latitude" name="school_latitude" required value="{{ old('school_latitude', $setting->school_latitude ?? 0) }}"
                            class="input-ice w-full rounded-xl px-3.5 py-2.5 text-sm font-mono">
                    </div>
                    <div>
                        <label for="school_longitude" class="block text-xs font-semibold text-[#394867] mb-1.5">Longitude Pusat</label>
                        <input type="number" step="any" min="-180" max="180" id="school_longitude" name="school_longitude" required value="{{ old('school_longitude', $setting->school_longitude ?? 0) }}"
                            class="input-ice w-full rounded-xl px-3.5 py-2.5 text-sm font-mono">
                    </div>
                </div>
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <p class="text-[11px] text-[#9BA4B5]">Titik koordinat pusat sekolah digunakan untuk validasi radius presensi (Haversine).</p>
                    <button type="button" id="btnDetectSchoolLocation"
                        class="btn-ice-secondary inline-flex items-center gap-1.5 rounded-xl px-3 py-1.5 text-[11px] font-bold">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>Gunakan Lokasi Saat Ini</span>
                    </button>
                </div>
            </div>

            <!-- Card 2: Parameter Biometrik & Liveness -->
            <div style="--stagger: 2;" class="anim-enter card-surface relative overflow-hidden rounded-[22px] p-6 space-y-4">
                <span aria-hidden="true" class="absolute right-0 top-1/2 h-14 w-1.5 -translate-y-1/2 rounded-l-full bg-[#394867]"></span>
                <h2 class="text-xs font-extrabold uppercase tracking-wider text-[#212A3E]">Parameter Biometrik &amp; Liveness</h2>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
                    <div>
                        <label for="face_match_threshold" class="block text-xs font-semibold text-[#394867] mb-1.5">Ambang Jarak Wajah</label>
                        <input type="number" step="any" min="0.1" max="1" id="face_match_threshold" name="face_match_threshold" required value="{{ old('face_match_threshold', $setting->face_match_threshold ?? 0.550) }}"
                            class="input-ice w-full rounded-xl px-3.5 py-2.5 text-sm font-mono">
                        <p class="mt-1 text-[11px] text-[#9BA4B5]">0.100 - 1.000 (Standar: 0.550)</p>
                    </div>
                    <div>
                        <label for="min_confidence_score" class="block text-xs font-semibold text-[#394867] mb-1.5">Skor Keyakinan Minimum</label>
                        <input type="number" step="any" min="0.1" max="1" id="min_confidence_score" name="min_confidence_score" required value="{{ old('min_confidence_score', $setting->min_confidence_score ?? 0.850) }}"
                            class="input-ice w-full rounded-xl px-3.5 py-2.5 text-sm font-mono">
                        <p class="mt-1 text-[11px] text-[#9BA4B5]">0.100 - 1.000 (Standar: 0.850)</p>
                    </div>
                </div>

                <label class="flex items-start gap-3.5 rounded-2xl border border-[#9BA4B5]/45 bg-[#F1F6F9] p-4 cursor-pointer hover:border-[#394867] transition-colors">
                    <input type="checkbox" name="require_liveness" value="1" {{ old('require_liveness', $setting->require_liveness ?? true) ? 'checked' : '' }}
                        class="mt-0.5 h-4 w-4 rounded border-[#9BA4B5] accent-[#394867] focus:ring-[#394867]">
                    <span>
                        <span class="block text-xs sm:text-sm font-bold text-[#212A3E]">Wajibkan deteksi liveness (kedipan mata)</span>
                        <span class="mt-0.5 block text-xs text-[#394867]">Mencegah spoofing foto/video pada perangkat kamera. Matikan hanya jika kamera tidak mendukung.</span>
                    </span>
                </label>
            </div>
        </div>

        <!-- Bottom Full-Width Card: Jam Kerja & Hari Aktif Sekolah -->
        <div style="--stagger: 3;" class="anim-enter card-surface relative overflow-hidden rounded-[22px] p-6 space-y-5">
            <span aria-hidden="true" class="absolute right-0 top-1/2 h-14 w-1.5 -translate-y-1/2 rounded-l-full bg-[#10B981]"></span>
            <h2 class="text-xs font-extrabold uppercase tracking-wider text-[#212A3E]">Jam Kerja &amp; Hari Aktif Sekolah</h2>

            <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
                <div>
                    <label for="work_start_time" class="block text-xs font-semibold text-[#394867] mb-1.5">Jam Masuk</label>
                    <input type="time" id="work_start_time" name="work_start_time" required value="{{ old('work_start_time', substr((string) ($setting->work_start_time ?? '06:30:00'), 0, 5)) }}"
                        class="input-ice w-full rounded-xl px-3.5 py-2.5 text-sm font-mono">
                </div>
                <div>
                    <label for="late_threshold" class="block text-xs font-semibold text-[#394867] mb-1.5">Batas Toleransi</label>
                    <input type="time" id="late_threshold" name="late_threshold" required value="{{ old('late_threshold', substr((string) ($setting->late_threshold ?? '07:15:00'), 0, 5)) }}"
                        class="input-ice w-full rounded-xl px-3.5 py-2.5 text-sm font-mono">
                </div>
                <div>
                    <label for="work_end_time" class="block text-xs font-semibold text-[#394867] mb-1.5">Jam Pulang</label>
                    <input type="time" id="work_end_time" name="work_end_time" value="{{ old('work_end_time', $setting->work_end_time ? substr((string) $setting->work_end_time, 0, 5) : '') }}"
                        class="input-ice w-full rounded-xl px-3.5 py-2.5 text-sm font-mono">
                </div>
            </div>

            <div>
                <span class="block text-xs font-semibold text-[#394867] mb-2">Hari Kerja Aktif</span>
                <div class="grid grid-cols-2 sm:grid-cols-4 md:grid-cols-7 gap-2.5">
                    @foreach ($dayLabels as $value => $label)
                        <label class="day-pill flex items-center justify-center gap-2 rounded-xl px-3 py-2.5 text-xs font-bold cursor-pointer select-none">
                            <input type="checkbox" name="work_days[]" value="{{ $value }}" {{ in_array($value, $workDays, true) ? 'checked' : '' }}
                                class="h-3.5 w-3.5 rounded border-[#9BA4B5] accent-[#394867]">
                            <span>{{ $label }}</span>
                        </label>
                    @endforeach
                </div>
            </div>
        </div>

        <div class="flex items-center justify-end">
            <button type="submit" class="btn-navy-gradient rounded-full px-7 py-3 text-xs font-bold text-white">
                Simpan Pengaturan
            </button>
        </div>
    </form>
</div>

@push('scripts')
<script>
    document.getElementById('btnDetectSchoolLocation')?.addEventListener('click', function () {
        const btn = this;
        const latInput = document.getElementById('school_latitude');
        const lonInput = document.getElementById('school_longitude');
        if (!navigator.geolocation || !latInput || !lonInput) {
            return;
        }
        const origHtml = btn.innerHTML;
        btn.disabled = true;
        btn.textContent = 'Mengambil GPS...';
        navigator.geolocation.getCurrentPosition(
            (pos) => {
                latInput.value = pos.coords.latitude.toFixed(8);
                lonInput.value = pos.coords.longitude.toFixed(8);
                btn.disabled = false;
                btn.innerHTML = origHtml;
            },
            () => {
                btn.disabled = false;
                btn.innerHTML = origHtml;
            },
            { enableHighAccuracy: true, timeout: 10000 }
        );
    });
</script>
@endpush
@endsection
