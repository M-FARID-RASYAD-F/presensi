@extends('layouts.app', ['title' => 'Riwayat Presensi Saya'])

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Riwayat Presensi Saya</h1>
        <p class="text-sm text-slate-500 mt-1">Rekap kehadiran pribadi periode {{ \Carbon\Carbon::parse($filters['start_date'])->translatedFormat('d F Y') }} &ndash; {{ \Carbon\Carbon::parse($filters['end_date'])->translatedFormat('d F Y') }}.</p>
    </div>

    <div class="grid grid-cols-2 lg:grid-cols-5 gap-4">
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">Tingkat Kehadiran</span>
            <span class="text-3xl font-extrabold text-indigo-600">{{ $stats['attendance_rate'] }}%</span>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">Hadir</span>
            <span class="text-3xl font-extrabold text-emerald-600">{{ $stats['hadir'] }}</span>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">Terlambat</span>
            <span class="text-3xl font-extrabold text-amber-600">{{ $stats['terlambat'] }}</span>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">Izin</span>
            <span class="text-3xl font-extrabold text-blue-600">{{ $stats['izin'] }}</span>
        </div>
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-5">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">Alpa</span>
            <span class="text-3xl font-extrabold text-rose-600">{{ $stats['alpa'] }}</span>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
        <form method="GET" action="{{ route('attendance.history') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label for="start_date" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Dari Tanggal</label>
                <input type="date" id="start_date" name="start_date" value="{{ $filters['start_date'] }}"
                    class="px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
            </div>
            <div>
                <label for="end_date" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Sampai Tanggal</label>
                <input type="date" id="end_date" name="end_date" value="{{ $filters['end_date'] }}"
                    class="px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 transition-colors">Terapkan</button>
            <a href="{{ route('attendance.history') }}" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-50 transition-colors">Bulan Ini</a>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Tanggal</th>
                        <th class="px-5 py-3 font-semibold">Masuk</th>
                        <th class="px-5 py-3 font-semibold">Pulang</th>
                        <th class="px-5 py-3 font-semibold">Status</th>
                        <th class="px-5 py-3 font-semibold">Terlambat</th>
                        <th class="px-5 py-3 font-semibold">Durasi Kerja</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($attendances as $attendance)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-4 whitespace-nowrap font-medium text-slate-900">{{ $attendance->date->translatedFormat('l, d M Y') }}</td>
                            <td class="px-5 py-4 font-mono text-xs text-slate-700">{{ $attendance->check_in_time ? substr($attendance->check_in_time, 0, 5) : '-' }}</td>
                            <td class="px-5 py-4 font-mono text-xs text-slate-700">{{ $attendance->check_out_time ? substr($attendance->check_out_time, 0, 5) : '-' }}</td>
                            <td class="px-5 py-4">
                                @php
                                    $statusClass = match ($attendance->status) {
                                        'hadir' => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                        'terlambat' => 'bg-amber-100 text-amber-800 border-amber-200',
                                        'izin' => 'bg-blue-100 text-blue-800 border-blue-200',
                                        default => 'bg-rose-100 text-rose-800 border-rose-200',
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $statusClass }}">{{ ucfirst((string) $attendance->status) }}</span>
                            </td>
                            <td class="px-5 py-4 text-xs text-slate-600">{{ $attendance->late_minutes > 0 ? $attendance->late_minutes.' menit' : '-' }}</td>
                            <td class="px-5 py-4 text-xs text-slate-600">{{ $attendance->work_duration_minutes !== null ? $attendance->work_duration_minutes.' menit' : '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada data presensi pada periode ini.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($attendances->hasPages())
            <div class="px-5 py-4 border-t border-slate-100">{{ $attendances->links() }}</div>
        @endif
    </div>
</div>
@endsection
