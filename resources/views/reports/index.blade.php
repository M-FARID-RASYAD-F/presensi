@extends('layouts.app', ['title' => 'Dashboard Monitoring & Rekapitulasi'])

@section('content')
<div class="space-y-6">
    <!-- Header Page -->
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Dashboard Pemantauan Presensi</h1>
            <p class="text-sm text-slate-500 mt-1">
                Rekapitulasi kehadiran harian guru dan staf sekolah secara real-time &bull; {{ now()->translatedFormat('l, d F Y') }}
            </p>
        </div>

        <div class="flex items-center space-x-3">
            <a href="{{ route('reports.export', request()->query()) }}"
                class="inline-flex items-center px-4 py-2.5 rounded-xl text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm transition-colors space-x-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 10v6m0 0l-3-3m3 3l3-3m2 8H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
                <span>Ekspor CSV / Excel</span>
            </a>
        </div>
    </div>

    <!-- 4 Real-time Stat Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-4 gap-4">
        <!-- 1. Hadir Tepat Waktu -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">Hadir Tepat Waktu</span>
                <span class="text-3xl font-extrabold text-slate-900">{{ $stats['hadir'] }}</span>
                <span class="text-xs text-emerald-600 font-medium block mt-1">Guru presensi masuk</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-emerald-50 text-emerald-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>

        <!-- 2. Terlambat -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">Terlambat</span>
                <span class="text-3xl font-extrabold text-slate-900">{{ $stats['terlambat'] }}</span>
                <span class="text-xs text-amber-600 font-medium block mt-1">Lewat batas toleransi</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-amber-50 text-amber-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>

        <!-- 3. Izin / Sakit -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">Izin / Sakit</span>
                <span class="text-3xl font-extrabold text-slate-900">{{ $stats['izin'] }}</span>
                <span class="text-xs text-blue-600 font-medium block mt-1">Disetujui sekolah</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-blue-50 text-blue-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                </svg>
            </div>
        </div>

        <!-- 4. Alpa / Belum Presensi -->
        <div class="bg-white rounded-2xl p-5 border border-slate-200/80 shadow-sm flex items-center justify-between">
            <div>
                <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">Alpa / Belum Hadir</span>
                <span class="text-3xl font-extrabold text-slate-900">{{ $stats['alpa'] }}</span>
                <span class="text-xs text-rose-600 font-medium block mt-1">Dari total {{ $stats['total_teachers'] }} guru aktif</span>
            </div>
            <div class="w-12 h-12 rounded-xl bg-rose-50 text-rose-600 flex items-center justify-center">
                <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10 14l2-2m0 0l2-2m-2 2l-2-2m2 2l2 2m7-2a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </div>
        </div>
    </div>

    <!-- Filter Bar Card -->
    <div class="bg-white rounded-2xl p-6 border border-slate-200 shadow-sm">
        <form method="GET" action="{{ route('reports.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-4 items-end">
            <!-- Pencarian Guru -->
            <div>
                <label for="search" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Nama / NIP Guru</label>
                <input type="text" id="search" name="search" value="{{ $filters['search'] }}"
                    class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent placeholder:text-slate-400"
                    placeholder="Ketik NIP atau Nama...">
            </div>

            <!-- Status Presensi -->
            <div>
                <label for="status" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Status Presensi</label>
                <select id="status" name="status"
                    class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                    <option value="">Semua Status</option>
                    <option value="hadir" {{ $filters['status'] === 'hadir' ? 'selected' : '' }}>Hadir</option>
                    <option value="terlambat" {{ $filters['status'] === 'terlambat' ? 'selected' : '' }}>Terlambat</option>
                    <option value="izin" {{ $filters['status'] === 'izin' ? 'selected' : '' }}>Izin</option>
                    <option value="alpa" {{ $filters['status'] === 'alpa' ? 'selected' : '' }}>Alpa</option>
                </select>
            </div>

            <!-- Tanggal Mulai -->
            <div>
                <label for="start_date" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Dari Tanggal</label>
                <input type="date" id="start_date" name="start_date" value="{{ $filters['start_date'] }}"
                    class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
            </div>

            <!-- Tanggal Selesai -->
            <div>
                <label for="end_date" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Sampai Tanggal</label>
                <input type="date" id="end_date" name="end_date" value="{{ $filters['end_date'] }}"
                    class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
            </div>

            <!-- Tombol Aksi -->
            <div class="flex items-center space-x-2">
                <button type="submit"
                    class="flex-1 px-4 py-2 text-sm font-semibold rounded-xl text-white bg-indigo-600 hover:bg-indigo-700 transition-colors shadow-sm">
                    Terapkan Filter
                </button>
                <a href="{{ route('reports.index') }}"
                    class="px-3.5 py-2 text-sm font-semibold rounded-xl text-slate-600 bg-slate-100 hover:bg-slate-200 transition-colors"
                    title="Reset Filter">
                    Reset
                </a>
            </div>
        </form>
    </div>

    <!-- Attendance Table Card -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left border-collapse">
                <thead>
                    <tr class="bg-slate-50 border-b border-slate-200 text-[11px] uppercase font-bold text-slate-500 tracking-wider">
                        <th class="px-6 py-3.5">Tanggal</th>
                        <th class="px-6 py-3.5">Pendidik</th>
                        <th class="px-6 py-3.5">Jam Masuk</th>
                        <th class="px-6 py-3.5">Jam Pulang</th>
                        <th class="px-6 py-3.5">Status</th>
                        <th class="px-6 py-3.5">Terlambat</th>
                        <th class="px-6 py-3.5">Durasi Kerja</th>
                        <th class="px-6 py-3.5">Biometrik</th>
                        <th class="px-6 py-3.5">Koordinat GPS</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100 text-sm">
                    @forelse ($attendances as $row)
                        <tr class="hover:bg-slate-50/80 transition-colors">
                            <!-- Tanggal -->
                            <td class="px-6 py-4 font-medium text-slate-900 whitespace-nowrap">
                                {{ $row->date?->format('d M Y') ?? '-' }}
                            </td>

                            <!-- Info Guru -->
                            <td class="px-6 py-4">
                                <div class="font-semibold text-slate-900">{{ $row->user?->name ?? 'User Tidak Diketahui' }}</div>
                                <div class="text-xs text-slate-500 font-mono">{{ $row->user?->nip ?? '-' }}</div>
                            </td>

                            <!-- Jam Masuk -->
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="font-mono font-medium text-slate-800">{{ $row->check_in_time ?? '-' }}</span>
                            </td>

                            <!-- Jam Pulang -->
                            <td class="px-6 py-4 whitespace-nowrap">
                                <span class="font-mono font-medium {{ $row->check_out_time ? 'text-indigo-600' : 'text-slate-400' }}">
                                    {{ $row->check_out_time ?? '-' }}
                                </span>
                            </td>

                            <!-- Status -->
                            <td class="px-6 py-4 whitespace-nowrap">
                                @if ($row->status === 'hadir')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                                        Hadir Tepat Waktu
                                    </span>
                                @elseif ($row->status === 'terlambat')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                                        Terlambat
                                    </span>
                                @elseif ($row->status === 'izin')
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-800 border border-blue-200">
                                        Izin
                                    </span>
                                @else
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-rose-100 text-rose-800 border border-rose-200">
                                        Alpa
                                    </span>
                                @endif
                            </td>

                            <!-- Keterlambatan -->
                            <td class="px-6 py-4 text-xs whitespace-nowrap text-slate-600">
                                {{ ($row->late_minutes ?? 0) > 0 ? $row->late_minutes.' menit' : '-' }}
                            </td>

                            <!-- Durasi Kerja -->
                            <td class="px-6 py-4 text-xs whitespace-nowrap text-slate-600">
                                {{ $row->work_duration_minutes !== null ? $row->work_duration_minutes.' menit' : '-' }}
                            </td>

                            <!-- Biometrik Match Distance / Score -->
                            <td class="px-6 py-4 text-xs whitespace-nowrap">
                                @if ($row->confidence_score !== null)
                                    <div class="font-semibold text-slate-700">Skor: {{ number_format((float) $row->confidence_score, 2) }}</div>
                                    <div class="text-[11px] text-slate-400 font-mono">
                                        Dist: {{ $row->distance_metric !== null ? number_format((float) $row->distance_metric, 2) : '-' }}
                                    </div>
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>

                            <!-- Koordinat GPS -->
                            <td class="px-6 py-4 text-xs font-mono text-slate-500 whitespace-nowrap">
                                @if ($row->latitude && $row->longitude)
                                    {{ number_format((float) $row->latitude, 4) }}, {{ number_format((float) $row->longitude, 4) }}
                                @else
                                    <span class="text-slate-400">-</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="9" class="px-6 py-12 text-center text-slate-400">
                                <svg class="w-12 h-12 mx-auto text-slate-300 mb-3" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 5H7a2 2 0 00-2 2v12a2 2 0 002 2h10a2 2 0 002-2V7a2 2 0 00-2-2h-2M9 5a2 2 0 002 2h2a2 2 0 002-2M9 5a2 2 0 012-2h2a2 2 0 012 2" />
                                </svg>
                                <span class="font-medium text-slate-500 block">Tidak ada catatan presensi yang cocok dengan filter</span>
                                <span class="text-xs text-slate-400 mt-1 block">Silakan coba sesuaikan rentang tanggal atau kriteria pencarian</span>
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($attendances->hasPages())
            <div class="px-6 py-4 border-t border-slate-200">
                {{ $attendances->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
