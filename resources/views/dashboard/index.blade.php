@extends('layouts.app', ['title' => 'Dashboard Utama'])

@php
    $hour = now()->hour;
    $greeting = match (true) {
        $hour < 11 => 'Selamat Pagi',
        $hour < 15 => 'Selamat Siang',
        $hour < 18 => 'Selamat Sore',
        default => 'Selamat Malam',
    };
    $scanRoute = $user->isFaceApproved() ? route('attendance.scan') : route('profile.enroll-face');
    $scanCtaText = $user->isFaceApproved() ? 'Mulai Scan Wajah' : 'Daftar Wajah Dulu';
    $historyRoute = $isManagement ? route('reports.index') : route('attendance.history');
@endphp

@section('page-header')
    <h1 class="text-xl sm:text-[26px] font-extrabold tracking-tight text-[#212A3E]">
        {{ $greeting }}, {{ $user->name }}
    </h1>
    <div class="relative mt-0.5 inline-block">
        <button type="button" data-popover-trigger="periodDropdown" aria-expanded="false"
            class="inline-flex items-center gap-1.5 rounded-lg py-0.5 text-xs font-semibold text-[#394867] hover:text-[#212A3E] transition-colors">
            <span data-period-label>{{ $periodLabel }}</span>
            <svg class="h-3.5 w-3.5 text-[#394867]" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
        </button>

        <div id="periodDropdown"
            class="popover-panel absolute left-0 top-8 z-40 w-56 rounded-2xl bg-white p-1.5 border border-[#9BA4B5]/40 shadow-xl shadow-[#212A3E]/12">
            @foreach ($periodOptions as $key => $label)
                <button type="button" data-period-option="{{ $key }}"
                    class="flex w-full items-center justify-between rounded-xl px-3 py-2 text-left text-xs transition-colors {{ $period === $key ? 'bg-[#F1F6F9] font-bold text-[#212A3E]' : 'font-medium text-[#394867] hover:bg-[#F1F6F9]/70 hover:text-[#212A3E]' }}">
                    <span>{{ $label }}</span>
                    <svg data-period-check class="h-3.5 w-3.5 text-[#394867] {{ $period === $key ? '' : 'opacity-0' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                    </svg>
                </button>
            @endforeach
        </div>
    </div>
@endsection

@section('content')
<div class="space-y-6" data-dashboard-root data-dashboard-url="{{ route('dashboard') }}">

    <!-- Section 1: Ringkasan KPI (Collapsible) -->
    <section class="space-y-3">
        <button type="button" data-collapse-toggle="sectionSummaryGrid" aria-expanded="true"
            class="flex w-full items-center justify-between text-left group">
            <span class="text-sm font-bold tracking-tight text-[#212A3E]">Ringkasan {{ $isManagement ? 'Sekolah' : 'Kehadiran Saya' }}</span>
            <svg data-collapse-chevron class="h-4 w-4 text-[#394867] transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
        </button>

        <div id="sectionSummaryGrid" class="collapsible-grid">
            <div class="collapsible-inner">
                <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4 pb-1">
                    <x-kpi-card
                        label="Hadir Tepat Waktu"
                        :value="$stats['hadir']"
                        :total="$isManagement ? $stats['total_teachers'] : null"
                        caption="Masuk sebelum batas toleransi"
                        :percent="$stats['hadir_pct']"
                        kpi-key="hadir"
                        accent-color="#394867"
                        ring-color="#394867"
                        badge-text-color="#212A3E"
                        :stagger="1"
                    >
                        <x-slot:icon>
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                        </x-slot:icon>
                    </x-kpi-card>

                    <x-kpi-card
                        label="Terlambat"
                        :value="$stats['terlambat']"
                        :total="$isManagement ? $stats['total_teachers'] : null"
                        caption="Lewat batas toleransi"
                        :percent="$stats['terlambat_pct']"
                        kpi-key="terlambat"
                        accent-color="#38B2AC"
                        ring-color="#38B2AC"
                        badge-text-color="#212A3E"
                        :stagger="2"
                    >
                        <x-slot:icon>
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </x-slot:icon>
                    </x-kpi-card>

                    <x-kpi-card
                        label="Alpa / Belum Hadir"
                        :value="$stats['alpa']"
                        caption="{{ $isManagement ? 'Belum presensi / tercatat alpa' : 'Ketidakhadiran tanpa izin' }}"
                        :percent="$stats['alpa_pct']"
                        kpi-key="alpa"
                        accent-color="#212A3E"
                        ring-color="#212A3E"
                        badge-text-color="#EF4444"
                        :stagger="3"
                    >
                        <x-slot:icon>
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                            </svg>
                        </x-slot:icon>
                    </x-kpi-card>

                    <x-kpi-card
                        label="Verifikasi & Izin"
                        :value="$stats['izin']"
                        :total="$isManagement ? $stats['pending_faces'] : null"
                        caption="{{ $isManagement ? 'Izin tercatat & wajah pending' : 'Izin atau sakit disetujui' }}"
                        :percent="$stats['verifikasi_pct']"
                        kpi-key="izin"
                        accent-color="#10B981"
                        ring-color="#10B981"
                        badge-text-color="#212A3E"
                        :stagger="4"
                    >
                        <x-slot:icon>
                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                        </x-slot:icon>
                    </x-kpi-card>
                </div>
            </div>
        </div>
    </section>

    <!-- Section 2: Biometrik & Kehadiran (Hero Gauge + 2 Metric Cards + Monthly Interactive Bar Chart) -->
    <section class="space-y-3">
        <button type="button" data-collapse-toggle="sectionBiometricGrid" aria-expanded="true"
            class="flex w-full items-center justify-between text-left">
            <span class="text-sm font-bold tracking-tight text-[#212A3E]">Biometrik &amp; Kehadiran</span>
            <svg data-collapse-chevron class="h-4 w-4 text-[#394867] transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
        </button>

        <div id="sectionBiometricGrid" class="collapsible-grid">
            <div class="collapsible-inner">
                <div class="grid grid-cols-1 lg:grid-cols-12 gap-4 pb-1">
                    <!-- Hero Gauge Dark Navy Card -->
                    <div style="--stagger: 5;" class="anim-enter panel-navy-gradient lg:col-span-4 rounded-[22px] p-6 pt-8 text-white relative overflow-hidden flex flex-col justify-between">
                        <!-- Signature Curved Top Notch -->
                        <svg class="pointer-events-none absolute top-0 left-1/2 -translate-x-1/2 w-52 h-6 text-[#F6F9FC]" viewBox="0 0 208 24" preserveAspectRatio="none" aria-hidden="true">
                            <path d="M0,0 C55,0 68,20 104,20 C140,20 153,0 208,0 Z" fill="currentColor" />
                        </svg>

                        <div class="relative z-10 flex flex-col items-center text-center pt-2" data-gauge-root data-gauge-rate="{{ $gauge['rate'] }}">
                            <div class="relative w-48 h-28 flex items-end justify-center">
                                <svg class="w-48 h-28 overflow-visible" viewBox="0 0 200 110" aria-hidden="true">
                                    <defs>
                                        <linearGradient id="dashGaugeGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                                            <stop offset="0%" stop-color="#49E82E" />
                                            <stop offset="55%" stop-color="#BEF722" />
                                            <stop offset="100%" stop-color="#FACC15" />
                                        </linearGradient>
                                    </defs>
                                    <path d="M 20 98 A 80 80 0 0 1 180 98" fill="none" stroke="rgba(255,255,255,0.92)" stroke-width="20" stroke-linecap="butt" />
                                    <path d="M 20 98 A 80 80 0 0 1 180 98" fill="none" stroke="url(#dashGaugeGrad)" stroke-width="20" stroke-linecap="butt"
                                        class="svg-gauge-arc" data-gauge-arc />
                                </svg>
                                <div class="absolute bottom-2 inset-x-0 text-center">
                                    <span class="text-3xl font-extrabold tracking-tight text-white" data-gauge-value data-countup="{{ $gauge['rate'] }}" data-countup-suffix="%">{{ $gauge['rate'] }}%</span>
                                </div>
                            </div>

                            <div class="mt-2 flex h-8 w-8 items-center justify-center rounded-lg bg-white/10 text-white">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M7 3H5a2 2 0 00-2 2v2m14-4h2a2 2 0 012 2v2M3 17v2a2 2 0 002 2h2m10 0h2a2 2 0 002-2v-2" />
                                </svg>
                            </div>

                            <div class="mt-2 text-xs font-medium text-[#F1F6F9]">
                                {{ $isManagement ? 'Kehadiran Hari Ini' : 'Tingkat Kehadiran' }}
                            </div>
                            <div class="mt-0.5 text-xl font-extrabold text-white">
                                <span data-gauge-present data-countup="{{ $gauge['present_count'] }}">{{ $gauge['present_count'] }}</span>
                                <span class="text-white/75">/</span>
                                <span data-gauge-target>{{ $gauge['target_count'] }}</span>
                                <span class="text-base font-bold text-[#F1F6F9]">{{ $isManagement ? 'Guru' : 'Hari' }}</span>
                            </div>
                            <div class="mt-1 text-[11px] text-[#F1F6F9]/85">
                                GPS Radius {{ $gauge['radius_meter'] }}m &bull; Liveness {{ $gauge['liveness_enabled'] ? 'Aktif' : 'Opsional' }}
                            </div>
                        </div>

                        <div class="mt-5">
                            <a href="{{ $scanRoute }}"
                                class="block w-full rounded-full border border-white/25 bg-white/10 py-2.5 text-center text-xs font-bold text-white hover:bg-white/20 transition-all">
                                {{ $scanCtaText }}
                            </a>
                        </div>
                    </div>

                    <!-- Middle Stacked Biometric Cards -->
                    <div class="lg:col-span-3 flex flex-col gap-4 justify-between">
                        <x-kpi-card
                            label="Presensi Masuk"
                            :value="$myTodayAttendance?->check_in_time ? substr($myTodayAttendance->check_in_time, 0, 5) . ' WIB' : 'Belum Scan'"
                            :caption="$myTodayAttendance ? ucfirst((string) $myTodayAttendance->status) . ' • ' . $user->name : 'Klik Mulai Scan Wajah'"
                            :percent="$myTodayAttendance ? 100 : 0"
                            :badge-text="$myTodayAttendance ? 'OK' : '0%'"
                            accent-color="#212A3E"
                            ring-color="#212A3E"
                            badge-text-color="#212A3E"
                            :stagger="6"
                            class="flex-1"
                        >
                            <x-slot:icon>
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                                </svg>
                            </x-slot:icon>
                        </x-kpi-card>

                        @php
                            $distLabel = $latestBiometric?->distance_metric !== null
                                ? 'Dist ' . number_format((float) $latestBiometric->distance_metric, 2)
                                : ($latestBiometric?->confidence_score !== null ? 'Skor ' . number_format((float) $latestBiometric->confidence_score, 2) : 'Siap');
                            $bioScorePct = $latestBiometric?->confidence_score !== null
                                ? (int) round((float) $latestBiometric->confidence_score * 100)
                                : 96;
                        @endphp

                        <x-kpi-card
                            label="Akurasi Biometrik"
                            :value="$distLabel"
                            caption="Ambang < {{ number_format($schoolSetting?->faceMatchThreshold() ?? 0.55, 2) }} • Radius {{ $schoolSetting?->radius_meter ?? 50 }}m"
                            :percent="$bioScorePct"
                            accent-color="#394867"
                            ring-color="#394867"
                            badge-text-color="#212A3E"
                            :stagger="7"
                            class="flex-1"
                        >
                            <x-slot:icon>
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                </svg>
                            </x-slot:icon>
                        </x-kpi-card>
                    </div>

                    <!-- Right Interactive Monthly Bar Chart -->
                    <div style="--stagger: 8;" class="anim-enter chart-frosted-panel lg:col-span-5 rounded-[22px] p-5 sm:p-6 relative flex flex-col justify-between min-h-[280px]">
                        <div class="flex items-center justify-between">
                            <div>
                                <h3 class="text-xs font-bold uppercase tracking-wider text-[#394867]">Tren Kehadiran 8 Bulan</h3>
                                <p class="text-[11px] text-[#9BA4B5] mt-0.5">Klik atau arahkan kursor pada batang grafik</p>
                            </div>

                            <!-- Chart Action Menu (...) -->
                            <div class="relative">
                                <button type="button" data-popover-trigger="chartMenuPopover" aria-expanded="false" aria-label="Menu grafik"
                                    class="flex h-8 w-8 items-center justify-center rounded-full bg-white/80 text-[#394867] hover:bg-white hover:text-[#212A3E] transition-colors shadow-xs">
                                    <svg class="h-4 w-4" fill="currentColor" viewBox="0 0 24 24">
                                        <circle cx="12" cy="5" r="1.75" />
                                        <circle cx="12" cy="12" r="1.75" />
                                        <circle cx="12" cy="19" r="1.75" />
                                    </svg>
                                </button>
                                <div id="chartMenuPopover"
                                    class="popover-panel absolute right-0 top-10 z-30 w-48 rounded-2xl bg-white p-1.5 border border-[#9BA4B5]/40 shadow-xl shadow-[#212A3E]/12">
                                    @if ($isManagement)
                                        <a href="{{ route('reports.export') }}"
                                            class="block rounded-xl px-3 py-2 text-xs font-semibold text-[#394867] hover:bg-[#F1F6F9] hover:text-[#212A3E] transition-colors">
                                            Ekspor Rekap CSV
                                        </a>
                                        <div class="my-1 h-px bg-[#F1F6F9]"></div>
                                    @endif
                                    <a href="{{ $historyRoute }}"
                                        class="block rounded-xl px-3 py-2 text-xs font-bold text-[#212A3E] hover:bg-[#F1F6F9] transition-colors">
                                        Lihat Riwayat
                                    </a>
                                </div>
                            </div>
                        </div>

                        <!-- Bars Container + Floating Tooltip -->
                        <div class="relative mt-8 pt-6" data-monthly-chart>
                            <!-- Floating Tooltip Bubble -->
                            <div data-chart-tooltip
                                class="pointer-events-none absolute z-20 -translate-x-1/2 rounded-full bg-white px-3 py-1.5 text-[11px] font-bold text-[#212A3E] shadow-lg shadow-[#212A3E]/15 border border-[#9BA4B5]/30 transition-all duration-200 opacity-0 whitespace-nowrap">
                                <span data-chart-tooltip-label>-</span>
                            </div>

                            <div class="grid grid-cols-8 items-end gap-2 sm:gap-3 h-44 px-1">
                                @foreach ($monthlySeries as $bIdx => $bar)
                                    @php
                                        $heightPct = max(16, $bar['rate']);
                                    @endphp
                                    <button type="button"
                                        data-chart-bar
                                        data-bar-month="{{ $bar['label'] }}"
                                        data-bar-rate="{{ $bar['rate'] }}"
                                        data-bar-active="{{ $bar['active'] ? 'true' : 'false' }}"
                                        aria-pressed="{{ $bar['active'] ? 'true' : 'false' }}"
                                        class="group flex h-full flex-col items-center justify-end gap-2 focus:outline-none">
                                        <div class="flex w-full flex-1 items-end justify-center">
                                            <span
                                                data-bar-fill
                                                style="height: {{ $heightPct }}%; --bar-index: {{ $bIdx }};"
                                                class="anim-bar-rise block w-4 sm:w-5 rounded-full transition-all duration-200 group-hover:scale-x-110 {{ $bar['active'] ? 'bar-active-gradient' : 'bar-inactive-gradient' }}"
                                            ></span>
                                        </div>
                                        <span data-bar-label class="text-[11px] transition-colors {{ $bar['active'] ? 'font-bold text-[#212A3E]' : 'font-medium text-[#394867]' }}">
                                            {{ $bar['label'] }}
                                        </span>
                                    </button>
                                @endforeach
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- Section 3: Riwayat Presensi Terbaru -->
    <section class="space-y-3">
        <button type="button" data-collapse-toggle="sectionRecentHistory" aria-expanded="true"
            class="flex w-full items-center justify-between text-left">
            <span class="text-sm font-bold tracking-tight text-[#212A3E]">Riwayat Presensi Terbaru</span>
            <svg data-collapse-chevron class="h-4 w-4 text-[#394867] transition-transform duration-200" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
            </svg>
        </button>

        <div id="sectionRecentHistory" class="collapsible-grid">
            <div class="collapsible-inner space-y-2.5 pb-1">
                @forelse ($recentAttendances as $rIdx => $row)
                    @php
                        $rowName = $row->user?->name ?? $user->name;
                        $rowInit = collect(explode(' ', trim((string) $rowName)))->filter()->take(2)->map(fn (string $p): string => mb_substr($p, 0, 1))->implode('') ?: '?';
                        $statusBadge = match ($row->status) {
                            'hadir' => ['Tepat Waktu', 'bg-emerald-100 text-emerald-700'],
                            'terlambat' => ['Terlambat', 'bg-amber-100 text-amber-700'],
                            'izin' => ['Izin', 'bg-blue-100 text-blue-700'],
                            default => ['Alpa', 'bg-red-100 text-red-700'],
                        };
                    @endphp
                    <div style="--stagger: {{ 9 + $rIdx }};"
                        class="anim-enter card-surface card-surface-interactive rounded-2xl px-4 py-3 flex flex-wrap items-center justify-between gap-3">
                        <div class="flex items-center gap-3 min-w-[180px]">
                            <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-gradient-to-br from-emerald-200 to-emerald-400 text-xs font-extrabold text-emerald-950">
                                {{ mb_strtoupper($rowInit) }}
                            </span>
                            <div>
                                <div class="text-xs font-bold text-[#212A3E]">{{ $rowName }}</div>
                                <div class="text-[11px] text-[#9BA4B5]">{{ $row->date?->translatedFormat('d M Y') ?? '-' }}</div>
                            </div>
                        </div>

                        <div class="text-xs font-mono font-semibold text-[#394867]">
                            {{ $row->check_in_time ? substr($row->check_in_time, 0, 5) . ' WIB' : '-' }}
                        </div>

                        <div class="text-xs text-[#394867]">
                            {{ $row->confidence_score !== null ? 'Skor ' . number_format((float) $row->confidence_score, 2) : 'Manual / Izin' }}
                        </div>

                        <div class="text-xs text-[#394867]">
                            {{ $row->liveness_passed ? 'Liveness OK' : 'Non-Liveness' }}
                        </div>

                        <span class="inline-flex items-center rounded-xl px-3.5 py-1.5 text-xs font-bold {{ $statusBadge[1] }}">
                            {{ $statusBadge[0] }}
                        </span>
                    </div>
                @empty
                    <div class="card-surface rounded-2xl px-5 py-8 text-center text-xs text-[#9BA4B5]">
                        Belum ada catatan presensi terbaru.
                    </div>
                @endforelse
            </div>
        </div>
    </section>
</div>
@endsection
