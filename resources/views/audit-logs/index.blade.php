@extends('layouts.app', ['title' => 'Audit Log'])

@section('page-header')
    <h1 class="text-xl sm:text-2xl font-extrabold text-[#212A3E] tracking-tight">Audit Log &amp; Keamanan</h1>
    <p class="mt-0.5 text-xs text-[#394867]">Jejak aktivitas kritis: autentikasi, perubahan wajah, pengaturan &amp; presensi.</p>
@endsection

@section('content')
<div class="space-y-5">
    <!-- Subnav -->
    <div class="anim-enter flex justify-end" style="--stagger: 0;">
        <x-subnav />
    </div>

    <!-- Filter Card -->
    <div style="--stagger: 1;" class="anim-enter card-surface rounded-[22px] p-5 sm:p-6">
        <form method="GET" action="{{ route('audit-logs.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div>
                <label for="search" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">Cari Event / Aktor</label>
                <input type="text" id="search" name="search" value="{{ $filters['search'] }}"
                    placeholder="Event, aktor, subjek"
                    class="input-ice w-full rounded-xl px-3.5 py-2 text-sm">
            </div>
            <div>
                <label for="event" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">Event</label>
                <select id="event" name="event" class="input-ice w-full rounded-xl px-3.5 py-2 text-sm">
                    <option value="">Semua Event</option>
                    @foreach ($events as $event)
                        <option value="{{ $event }}" {{ $filters['event'] === $event ? 'selected' : '' }}>{{ $event }}</option>
                    @endforeach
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
                <button type="submit" class="btn-navy-gradient flex-1 rounded-xl px-4 py-2.5 text-xs font-bold text-white">Terapkan</button>
                <a href="{{ route('audit-logs.index') }}" class="btn-ice-secondary rounded-xl px-3.5 py-2.5 text-xs font-bold">Reset</a>
            </div>
        </form>
    </div>

    <!-- Audit Log Table Card -->
    <div style="--stagger: 2;" class="anim-enter card-surface rounded-[22px] overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-[#F1F6F9] border-b border-[#9BA4B5]/30 text-[11px] uppercase tracking-wider text-[#394867]">
                    <tr>
                        <th class="px-5 py-3.5 font-bold">Waktu</th>
                        <th class="px-5 py-3.5 font-bold">Aktor</th>
                        <th class="px-5 py-3.5 font-bold">Event</th>
                        <th class="px-5 py-3.5 font-bold">Subjek &amp; Payload</th>
                        <th class="px-5 py-3.5 font-bold">IP Address</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-[#9BA4B5]/20">
                    @forelse ($logs as $log)
                        <tr class="align-top hover:bg-[#F1F6F9]/60 transition-colors">
                            <td class="px-5 py-4 whitespace-nowrap text-xs font-semibold text-[#394867]">
                                {{ $log->created_at?->translatedFormat('d M Y H:i:s') ?? '-' }}
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-bold text-[#212A3E] text-xs sm:text-sm">{{ $log->user?->name ?? 'Sistem / Anonim' }}</div>
                                <div class="text-[11px] text-[#9BA4B5]">{{ $log->user?->email ?? '-' }}</div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center px-3 py-1 rounded-full text-xs font-bold bg-[#F1F6F9] text-[#394867] border border-[#9BA4B5]/45 font-mono">
                                    {{ $log->event }}
                                </span>
                            </td>
                            <td class="px-5 py-4 text-xs text-[#394867]">
                                @if ($log->auditable_type)
                                    <div class="font-mono font-semibold text-[#212A3E]">{{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}</div>
                                @else
                                    -
                                @endif
                                @if ($log->new_values || $log->old_values)
                                    <details class="mt-1.5">
                                        <summary class="cursor-pointer font-bold text-[#394867] hover:text-[#212A3E] transition-colors">Lihat data</summary>
                                        <pre class="mt-2 max-w-md overflow-x-auto rounded-xl bg-[#212A3E] text-[#F1F6F9] p-3 text-[11px] leading-relaxed">{{ json_encode(['old' => $log->old_values, 'new' => $log->new_values], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                    </details>
                                @endif
                            </td>
                            <td class="px-5 py-4 font-mono text-xs font-semibold text-[#212A3E]">{{ $log->ip_address ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-[#9BA4B5]">Belum ada catatan audit yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="px-5 py-4 border-t border-[#9BA4B5]/25 bg-[#F1F6F9]/50">{{ $logs->links() }}</div>
        @endif
    </div>
</div>
@endsection
