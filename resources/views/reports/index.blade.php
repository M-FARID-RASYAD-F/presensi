@extends('layouts.app', ['title' => 'Dashboard Monitoring & Rekapitulasi'])

@section('page-header')
    <h1 class="text-xl sm:text-2xl font-extrabold text-[#212A3E] tracking-tight">Dashboard Pemantauan Presensi</h1>
    <p class="mt-0.5 text-xs text-[#394867]">
        Rekapitulasi kehadiran harian guru dan staf sekolah secara real-time &bull; {{ now()->translatedFormat('l, d F Y') }}
    </p>
@endsection

@section('content')
@php
    $totalTeachers = max(1, (int) $stats['total_teachers']);
    $attendanceRate = (int) round((($stats['hadir'] + $stats['terlambat']) / $totalTeachers) * 100);
    $hadirPct = (int) round(($stats['hadir'] / $totalTeachers) * 100);
    $terlambatPct = (int) round(($stats['terlambat'] / $totalTeachers) * 100);
    $alpaPct = (int) round(($stats['alpa'] / $totalTeachers) * 100);
@endphp

<div class="space-y-5">
    <!-- Subnav + CSV Export -->
    <div class="anim-enter flex flex-wrap items-center justify-between gap-3" style="--stagger: 0;">
        <x-subnav />
        <a href="{{ route('reports.export', request()->query()) }}"
            class="inline-flex items-center gap-2 rounded-xl bg-gradient-to-r from-emerald-500 to-emerald-600 px-4 py-2 text-xs font-bold text-white shadow-md shadow-emerald-600/25 hover:brightness-105 transition-all ml-auto">
            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
            </svg>
            <span>Ekspor CSV / Excel</span>
        </a>
    </div>

    <!-- 4 Real-Time KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <x-kpi-card
            label="Hadir Tepat Waktu"
            :value="$stats['hadir']"
            :total="$stats['total_teachers']"
            caption="Guru presensi masuk ({{ $attendanceRate }}% hadir)"
            :percent="$hadirPct"
            accent-color="#394867"
            ring-color="#394867"
            badge-text-color="#212A3E"
            :stagger="1"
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
            :total="$stats['total_teachers']"
            caption="Lewat batas toleransi"
            :percent="$terlambatPct"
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
            label="Izin / Sakit"
            :value="$stats['izin']"
            caption="Disetujui sekolah"
            :percent="min(100, (int) round(($stats['izin'] / $totalTeachers) * 100))"
            accent-color="#10B981"
            ring-color="#10B981"
            badge-text-color="#212A3E"
            :stagger="3"
        >
            <x-slot:icon>
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </x-slot:icon>
        </x-kpi-card>

        <x-kpi-card
            label="Alpa / Belum Hadir"
            :value="$stats['alpa']"
            caption="Dari total {{ $stats['total_teachers'] }} guru aktif"
            :percent="$alpaPct"
            accent-color="#212A3E"
            ring-color="#212A3E"
            badge-text-color="#EF4444"
            :stagger="4"
        >
            <x-slot:icon>
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </x-slot:icon>
        </x-kpi-card>
    </div>

    <!-- Filter Bar Card -->
    <div style="--stagger: 5;" class="anim-enter card-surface rounded-[22px] p-5 sm:p-6">
        <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
            <div>
                <label for="search" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">Nama / NIP Guru</label>
                <input type="text" id="search" name="search" value="{{ $filters['search'] }}"
                    placeholder="Ketik NIP atau Nama..."
                    class="input-ice w-full rounded-xl px-3.5 py-2 text-sm">
            </div>

            <div>
                <label for="status" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">Status Presensi</label>
                <select id="status" name="status" class="input-ice w-full rounded-xl px-3.5 py-2 text-sm">
                    <option value="">Semua Status</option>
                    <option value="hadir" {{ $filters['status'] === 'hadir' ? 'selected' : '' }}>Hadir</option>
                    <option value="terlambat" {{ $filters['status'] === 'terlambat' ? 'selected' : '' }}>Terlambat</option>
                    <option value="izin" {{ $filters['status'] === 'izin' ? 'selected' : '' }}>Izin</option>
                    <option value="alpa" {{ $filters['status'] === 'alpa' ? 'selected' : '' }}>Alpa</option>
                </select>
            </div>

            <div>
                <label for="start_date" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">Dari Tanggal</label>
                <input type="date" id="start_date" name="start_date" value="{{ $filters['start_date'] }}"
                    class="input-ice w-full rounded-xl px-3.5 py-2 text-sm">
            </div>

            <div>
                <label for="end_date" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">Sampai Tanggal</label>
                <input type="date" id="end_date" name="end_date" value="{{ $filters['end_date'] }}"
                    class="input-ice w-full rounded-xl px-3.5 py-2 text-sm">
            </div>

            <div class="flex items-center gap-2">
                <button type="submit" class="btn-navy-gradient flex-1 rounded-xl px-4 py-2.5 text-xs font-bold text-white">
                    Terapkan Filter
                </button>
                <a href="{{ route('reports.index') }}" class="btn-ice-secondary rounded-xl px-3.5 py-2.5 text-xs font-bold" title="Reset Filter">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Attendance Table Card -->
    <div style="--stagger: 6;" class="anim-enter card-surface rounded-[22px] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-[#F1F6F9] border-b border-[#9BA4B5]/30 text-[11px] uppercase font-bold text-[#394867] tracking-wider">
                        <th class="px-5 py-3.5">Tanggal</th>
                        <th class="px-5 py-3.5">Pendidik</th>
                        <th class="px-5 py-3.5">Jam Masuk</th>
                        <th class="px-5 py-3.5">Jam Pulang</th>
                        <th class="px-5 py-3.5">Status</th>
                        <th class="px-5 py-3.5">Terlambat</th>
                        <th class="px-5 py-3.5">Durasi Kerja</th>
                        <th class="px-5 py-3.5">Biometrik</th>
                        <th class="px-5 py-3.5">Koordinat GPS</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#9BA4B5]/20 text-sm">
                    @forelse ($attendances as $row)
                        @php
                            $rowName = $row->user?->name ?? 'User Tidak Diketahui';
                            $rowInit = collect(explode(' ', trim((string) $rowName)))->filter()->take(2)->map(fn (string $p): string => mb_substr($p, 0, 1))->implode('') ?: '?';
                        @endphp
                        <tr class="hover:bg-[#F1F6F9]/60 transition-colors">
                            <td class="px-5 py-4 font-bold text-[#212A3E] whitespace-nowrap text-xs">
                                {{ $row->date?->format('d M Y') ?? '-' }}
                            </td>

                            <td class="px-5 py-4">
                                <div class="flex items-center gap-3">
                                    <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-[#394867] text-[11px] font-bold text-white">
                                        {{ mb_strtoupper($rowInit) }}
                                    </span>
                                    <div>
                                        <div class="font-bold text-[#212A3E] text-xs">{{ $rowName }}</div>
                                        <div class="text-[11px] text-[#9BA4B5] font-mono">{{ $row->user?->nip ?? '-' }}</div>
                                    </div>
                                </div>
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="font-mono text-xs font-bold text-[#212A3E]">{{ $row->check_in_time ?? '-' }}</span>
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap">
                                <span class="font-mono text-xs font-semibold {{ $row->check_out_time ? 'text-[#394867]' : 'text-[#9BA4B5]' }}">
                                    {{ $row->check_out_time ?? '-' }}
                                </span>
                            </td>

                            <td class="px-5 py-4 whitespace-nowrap">
                                @if ($row->status === 'hadir')
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        Hadir Tepat Waktu
                                    </span>
                                @elseif ($row->status === 'terlambat')
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">
                                        Terlambat
                                    </span>
                                @elseif ($row->status === 'izin')
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-blue-100 text-blue-800 border border-blue-200">
                                        Izin
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-red-100 text-red-800 border border-red-200">
                                        Alpa
                                    </span>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-xs whitespace-nowrap text-[#394867]">
                                {{ ($row->late_minutes ?? 0) > 0 ? $row->late_minutes.' menit' : '-' }}
                            </td>

                            <td class="px-5 py-4 text-xs whitespace-nowrap text-[#394867]">
                                {{ $row->work_duration_minutes !== null ? $row->work_duration_minutes.' menit' : '-' }}
                            </td>

                            <td class="px-5 py-4 text-xs whitespace-nowrap">
                                @if ($row->confidence_score !== null)
                                    <div class="font-bold text-[#212A3E]">Skor: {{ number_format((float) $row->confidence_score, 2) }}</div>
                                    <div class="text-[11px] text-[#9BA4B5] font-mono">
                                        Dist: {{ $row->distance_metric !== null ? number_format((float) $row->distance_metric, 2) : '-' }}
                                    </div>
                                @else
                                    <span class="text-[#9BA4B5]">-</span>
                                @endif
                            </td>

                            <td class="px-5 py-4 text-xs font-mono text-[#394867] whitespace-nowrap">
                                @if ($row->latitude && $row->longitude)
                                    {{ number_format((float) $row->latitude, 4) }}, {{ number_format((float) $row->longitude, 4) }}
                                @else
                                    <span class="text-[#9BA4B5]">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center text-[#9BA4B5]">
                                <span class="font-bold text-[#394867] block text-sm">Tidak ada catatan presensi yang cocok dengan filter</span>
                                <span class="text-xs mt-1 block">Silakan coba sesuaikan rentang tanggal atau kriteria pencarian</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($attendances->hasPages())
            <div class="px-6 py-4 border-t border-[#9BA4B5]/25 bg-[#F1F6F9]/50">
                {{ $attendances->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
