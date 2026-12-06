@extends('layouts.app', ['title' => 'Hari Libur'])

@section('page-header')
    <h1 class="text-xl sm:text-2xl font-extrabold text-[#212A3E] tracking-tight">Manajemen Hari Libur</h1>
    <p class="mt-0.5 text-xs text-[#394867]">Daftar tanggal pengecualian hari kerja &amp; presensi sekolah.</p>
@endsection

@section('content')
<div class="space-y-5">
    <!-- Back + Subnav -->
    <div class="anim-enter flex flex-wrap items-center justify-between gap-3" style="--stagger: 0;">
        <a href="{{ route('settings.edit') }}" class="btn-ice-secondary inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-bold">
            <span>&larr; Kembali ke Pengaturan</span>
        </a>
        <x-subnav />
    </div>

    <!-- Year Filter + Quick Link -->
    <div style="--stagger: 1;" class="anim-enter card-surface rounded-[22px] p-5 flex flex-wrap items-end justify-between gap-4">
        <form method="GET" action="{{ route('holidays.index') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label for="year" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">Tahun</label>
                <select id="year" name="year" class="input-ice rounded-xl px-3.5 py-2 text-sm">
                    <option value="" {{ $year === '' ? 'selected' : '' }}>Semua Tahun</option>
                    @for ($y = now()->year - 2; $y <= now()->year + 3; $y++)
                        <option value="{{ $y }}" {{ $year !== '' && (int) $year === $y ? 'selected' : '' }}>{{ $y }}</option>
                    @endfor
                </select>
            </div>
            <button type="submit" class="btn-navy-gradient rounded-xl px-5 py-2.5 text-xs font-bold text-white">Terapkan</button>
        </form>

        <a href="{{ route('holidays.create') }}" class="btn-ice-secondary inline-flex items-center gap-1.5 rounded-full px-4 py-2 text-xs font-bold lg:hidden">
            <span>+ Tambah Hari Libur</span>
        </a>
    </div>

    <!-- 12-Col Main Split: Table (8/12) + Quick Create Card (4/12) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div style="--stagger: 2;" class="anim-enter card-surface lg:col-span-8 rounded-[22px] overflow-hidden">
            <div class="overflow-x-auto">
                <table class="w-full text-left text-sm">
                    <thead class="bg-[#F1F6F9] border-b border-[#9BA4B5]/30 text-[11px] uppercase tracking-wider text-[#394867]">
                        <tr>
                            <th class="px-5 py-3.5 font-bold">Tanggal</th>
                            <th class="px-5 py-3.5 font-bold">Nama Hari Libur</th>
                            <th class="px-5 py-3.5 font-bold">Tipe</th>
                            <th class="px-5 py-3.5 font-bold text-right">Aksi</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-[#9BA4B5]/20">
                        @forelse ($holidays as $holiday)
                            <tr class="hover:bg-[#F1F6F9]/60 transition-colors">
                                <td class="px-5 py-4 whitespace-nowrap font-bold text-[#212A3E] text-xs">
                                    {{ $holiday->date->translatedFormat('d M Y') }}
                                    <div class="text-[11px] font-normal text-[#9BA4B5]">{{ $holiday->date->translatedFormat('l') }}</div>
                                </td>
                                <td class="px-5 py-4">
                                    <div class="font-bold text-[#212A3E] text-xs sm:text-sm">{{ $holiday->name }}</div>
                                    @if ($holiday->description)
                                        <div class="text-[11px] text-[#9BA4B5] max-w-xs truncate">{{ $holiday->description }}</div>
                                    @endif
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    @php
                                        $typeClass = match ($holiday->type) {
                                            \App\Enums\HolidayType::Nasional => 'bg-red-100 text-red-700 border-red-200',
                                            \App\Enums\HolidayType::CutiBersama => 'bg-blue-100 text-blue-700 border-blue-200',
                                            default => 'bg-[#F1F6F9] text-[#394867] border-[#9BA4B5]/40',
                                        };
                                    @endphp
                                    <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold border {{ $typeClass }}">
                                        {{ $holiday->type->label() }}
                                    </span>
                                </td>
                                <td class="px-5 py-4 whitespace-nowrap">
                                    <div class="flex items-center justify-end gap-2">
                                        <a href="{{ route('holidays.edit', $holiday) }}" class="btn-ice-secondary px-3 py-1.5 rounded-xl text-xs font-bold">Ubah</a>
                                        <form method="POST" action="{{ route('holidays.destroy', $holiday) }}" onsubmit="return confirm('Hapus hari libur ini?')">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-3 py-1.5 rounded-xl text-xs font-bold text-red-700 bg-red-50 hover:bg-red-100 border border-red-200 transition-colors">Hapus</button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="4" class="px-5 py-10 text-center text-sm text-[#9BA4B5]">
                                    {{ $year !== '' ? "Belum ada hari libur pada tahun {$year}." : 'Belum ada data hari libur.' }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if ($holidays->hasPages())
                <div class="px-5 py-4 border-t border-[#9BA4B5]/25 bg-[#F1F6F9]/50">
                    {{ $holidays->links() }}
                </div>
            @endif
        </div>

        <!-- Right 4/12 Quick Add Holiday Card -->
        <div style="--stagger: 3;" class="anim-enter card-surface lg:col-span-4 rounded-[22px] overflow-hidden lg:sticky lg:top-6">
            <div class="panel-navy-gradient px-6 py-5 text-white">
                <h2 class="text-base font-extrabold tracking-tight">Tambah Hari Libur</h2>
                <p class="mt-0.5 text-xs text-[#F1F6F9]/85">Tanggal otomatis dikecualikan dari presensi</p>
            </div>

            <form method="POST" action="{{ route('holidays.store') }}" class="p-6 space-y-5">
                @csrf
                @include('holidays._form', ['compact' => true, 'holiday' => null])

                <button type="submit" class="btn-navy-gradient w-full rounded-full py-3 text-xs font-bold text-white">
                    + Simpan Hari Libur
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
