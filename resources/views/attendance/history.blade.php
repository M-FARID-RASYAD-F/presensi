@extends('layouts.app', ['title' => 'Riwayat Presensi Saya'])

@section('page-header')
    <h1 class="text-xl sm:text-2xl font-extrabold text-[#212A3E] tracking-tight">Riwayat Presensi Saya</h1>
    <p class="mt-0.5 text-xs text-[#394867]">
        Rekap kehadiran pribadi periode {{ \Carbon\Carbon::parse($filters['start_date'])->translatedFormat('d F Y') }} &ndash; {{ \Carbon\Carbon::parse($filters['end_date'])->translatedFormat('d F Y') }}.
    </p>
@endsection

@section('content')
@php
    $total = max(1, (int) $stats['total']);
@endphp

<div class="space-y-5">
    <div class="anim-enter flex justify-end" style="--stagger: 0;">
        <x-subnav />
    </div>

    <!-- 5 KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4">
        <x-kpi-card
            label="Tingkat Kehadiran"
            :value="$stats['attendance_rate'] . '%'"
            caption="Akumulasi periode terpilih"
            :percent="$stats['attendance_rate']"
            accent-color="#394867"
            ring-color="#394867"
            badge-text-color="#212A3E"
            :stagger="1"
        >
            <x-slot:icon>
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                </svg>
            </x-slot:icon>
        </x-kpi-card>

        <x-kpi-card
            label="Hadir"
            :value="$stats['hadir']"
            caption="Tepat waktu"
            :percent="(int) round(($stats['hadir'] / $total) * 100)"
            accent-color="#10B981"
            ring-color="#10B981"
            badge-text-color="#212A3E"
            :stagger="2"
        >
            <x-slot:icon>
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </x-slot:icon>
        </x-kpi-card>

        <x-kpi-card
            label="Terlambat"
            :value="$stats['terlambat']"
            caption="Lewat toleransi"
            :percent="(int) round(($stats['terlambat'] / $total) * 100)"
            accent-color="#F59E0B"
            ring-color="#F59E0B"
            badge-text-color="#212A3E"
            :stagger="3"
        >
            <x-slot:icon>
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </x-slot:icon>
        </x-kpi-card>

        <x-kpi-card
            label="Izin"
            :value="$stats['izin']"
            caption="Izin disetujui"
            :percent="(int) round(($stats['izin'] / $total) * 100)"
            accent-color="#38B2AC"
            ring-color="#38B2AC"
            badge-text-color="#212A3E"
            :stagger="4"
        >
            <x-slot:icon>
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </x-slot:icon>
        </x-kpi-card>

        <x-kpi-card
            label="Alpa"
            :value="$stats['alpa']"
            caption="Tanpa keterangan"
            :percent="(int) round(($stats['alpa'] / $total) * 100)"
            accent-color="#212A3E"
            ring-color="#212A3E"
            badge-text-color="#EF4444"
            :stagger="5"
        >
            <x-slot:icon>
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </x-slot:icon>
        </x-kpi-card>
    </div>

    <!-- Filter Card -->
    <div style="--stagger: 6;" class="anim-enter card-surface rounded-[22px] p-5 sm:p-6">
        <form method="GET" action="{{ route('attendance.history') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label for="start_date" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">Dari Tanggal</label>
                <input type="date" id="start_date" name="start_date" value="{{ $filters['start_date'] }}"
                    class="input-ice rounded-xl px-3.5 py-2 text-sm">
            </div>
            <div>
                <label for="end_date" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">Sampai Tanggal</label>
                <input type="date" id="end_date" name="end_date" value="{{ $filters['end_date'] }}"
                    class="input-ice rounded-xl px-3.5 py-2 text-sm">
            </div>
            <button type="submit" class="btn-navy-gradient rounded-xl px-5 py-2.5 text-xs font-bold text-white">Terapkan</button>
            <a href="{{ route('attendance.history') }}" class="btn-ice-secondary rounded-xl px-4 py-2.5 text-xs font-bold">Bulan Ini</a>
        </form>
    </div>

    <!-- History Table -->
    <div style="--stagger: 7;" class="anim-enter card-surface rounded-[22px] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-[#F1F6F9] border-b border-[#9BA4B5]/30 text-[11px] uppercase tracking-wider text-[#394867]">
                    <tr>
                        <th class="px-5 py-3.5 font-bold">Tanggal</th>
                        <th class="px-5 py-3.5 font-bold">Masuk</th>
                        <th class="px-5 py-3.5 font-bold">Pulang</th>
                        <th class="px-5 py-3.5 font-bold">Status</th>
                        <th class="px-5 py-3.5 font-bold">Terlambat</th>
                        <th class="px-5 py-3.5 font-bold">Durasi Kerja</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#9BA4B5]/20">
                    @forelse ($attendances as $attendance)
                        <tr class="hover:bg-[#F1F6F9]/60 transition-colors">
                            <td class="px-5 py-4 whitespace-nowrap font-bold text-[#212A3E] text-xs">{{ $attendance->date->translatedFormat('l, d M Y') }}</td>
                            <td class="px-5 py-4 font-mono text-xs font-bold text-[#212A3E]">{{ $attendance->check_in_time ? substr($attendance->check_in_time, 0, 5) : '-' }}</td>
                            <td class="px-5 py-4 font-mono text-xs font-semibold text-[#394867]">{{ $attendance->check_out_time ? substr($attendance->check_out_time, 0, 5) : '-' }}</td>
                            <td class="px-5 py-4">
                                @php
                                    $statusClass = match ($attendance->status) {
                                        'hadir' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                        'terlambat' => 'bg-amber-100 text-amber-800 border-amber-200',
                                        'izin' => 'bg-blue-100 text-blue-800 border-blue-200',
                                        default => 'bg-red-100 text-red-800 border-red-200',
                                    };
                                @endphp
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border {{ $statusClass }}">{{ ucfirst((string) $attendance->status) }}</span>
                            </td>
                            <td class="px-5 py-4 text-xs text-[#394867]">{{ $attendance->late_minutes > 0 ? $attendance->late_minutes.' menit' : '-' }}</td>
                            <td class="px-5 py-4 text-xs text-[#394867]">{{ $attendance->work_duration_minutes !== null ? $attendance->work_duration_minutes.' menit' : '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-[#9BA4B5]">Belum ada data presensi pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($attendances->hasPages())
            <div class="px-5 py-4 border-t border-[#9BA4B5]/25 bg-[#F1F6F9]/50">{{ $attendances->links() }}</div>
        @endif
    </div>
</div>
@endsection
