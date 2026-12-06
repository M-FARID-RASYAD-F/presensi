@extends('layouts.app', ['title' => 'Hari Libur'])

@section('content')
<div class="max-w-5xl mx-auto space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Hari Libur</h1>
            <p class="text-sm text-slate-500 mt-1">Daftar tanggal yang dikecualikan dari perhitungan hari kerja dan presensi.</p>
        </div>
        <div class="flex items-center space-x-3">
            <a href="{{ route('settings.edit') }}" class="inline-flex items-center px-4 py-2.5 rounded-xl text-xs font-semibold text-slate-700 bg-white border border-slate-200 hover:bg-slate-50 shadow-sm transition-colors">
                Kembali ke Pengaturan
            </a>
            <a href="{{ route('holidays.create') }}" class="inline-flex items-center px-4 py-2.5 rounded-xl text-xs font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition-colors space-x-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4" />
                </svg>
                <span>Tambah Hari Libur</span>
            </a>
        </div>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
        <form method="GET" action="{{ route('holidays.index') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label for="year" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Tahun</label>
                <select id="year" name="year" class="px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                    <option value="" {{ $year === '' ? 'selected' : '' }}>Semua Tahun</option>
                    @for ($y = now()->year - 2; $y <= now()->year + 3; $y++)
                        <option value="{{ $y }}" {{ $year !== '' && (int) $year === $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 transition-colors">Terapkan</button>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Tanggal</th>
                        <th class="px-5 py-3 font-semibold">Nama</th>
                        <th class="px-5 py-3 font-semibold">Tipe</th>
                        <th class="px-5 py-3 font-semibold">Keterangan</th>
                        <th class="px-5 py-3 font-semibold text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($holidays as $holiday)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-4 whitespace-nowrap font-medium text-slate-900">{{ $holiday->date->translatedFormat('l, d F Y') }}</td>
                            <td class="px-5 py-4">{{ $holiday->name }}</td>
                            <td class="px-5 py-4">
                                @php
                                    $typeClass = match ($holiday->type) {
                                        \App\Enums\HolidayType::Nasional => 'bg-red-100 text-red-800 border-red-200',
                                        \App\Enums\HolidayType::CutiBersama => 'bg-blue-100 text-blue-800 border-blue-200',
                                        default => 'bg-slate-100 text-slate-700 border-slate-200',
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $typeClass }}">
                                    {{ $holiday->type->label() }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-slate-500 max-w-xs truncate">{{ $holiday->description ?: '-' }}</td>
                            <td class="px-5 py-4">
                                <div class="flex items-center justify-end space-x-2">
                                    <a href="{{ route('holidays.edit', $holiday) }}" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 transition-colors">Ubah</a>
                                    <form method="POST" action="{{ route('holidays.destroy', $holiday) }}" onsubmit="return confirm('Hapus hari libur ini?')">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="px-2.5 py-1.5 rounded-lg text-xs font-semibold text-red-700 bg-red-50 hover:bg-red-100 border border-red-200 transition-colors">Hapus</button>
                                    </form>
                                </div>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">
                                {{ $year !== '' ? "Belum ada hari libur pada tahun {$year}." : 'Belum ada data hari libur.' }}
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($holidays->hasPages())
            <div class="px-5 py-4 border-t border-slate-100">
                {{ $holidays->links() }}
            </div>
        @endif
    </div>
</div>
@endsection
