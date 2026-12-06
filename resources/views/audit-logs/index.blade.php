@extends('layouts.app', ['title' => 'Audit Log'])

@section('content')
<div class="space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Audit Log</h1>
        <p class="text-sm text-slate-500 mt-1">Jejak aktivitas kritis: autentikasi, perubahan pengguna, wajah, pengaturan, dan presensi.</p>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
        <form method="GET" action="{{ route('audit-logs.index') }}" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-5 gap-3 items-end">
            <div>
                <label for="search" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Cari</label>
                <input type="text" id="search" name="search" value="{{ $filters['search'] }}" placeholder="Event, aktor, subjek"
                    class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
            </div>
            <div>
                <label for="event" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Event</label>
                <select id="event" name="event" class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                    <option value="">Semua Event</option>
                    @foreach ($events as $event)
                        <option value="{{ $event }}" {{ $filters['event'] === $event ? 'selected' : '' }}>{{ $event }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="start_date" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Dari Tanggal</label>
                <input type="date" id="start_date" name="start_date" value="{{ $filters['start_date'] }}"
                    class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
            </div>
            <div>
                <label for="end_date" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Sampai Tanggal</label>
                <input type="date" id="end_date" name="end_date" value="{{ $filters['end_date'] }}"
                    class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
            </div>
            <div class="flex items-center space-x-2">
                <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 transition-colors">Filter</button>
                <a href="{{ route('audit-logs.index') }}" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-50 transition-colors">Reset</a>
            </div>
        </form>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden">
        <div class="overflow-x-auto">
            <table class="w-full text-left text-sm">
                <thead class="bg-slate-50 text-xs uppercase tracking-wider text-slate-500">
                    <tr>
                        <th class="px-5 py-3 font-semibold">Waktu</th>
                        <th class="px-5 py-3 font-semibold">Aktor</th>
                        <th class="px-5 py-3 font-semibold">Event</th>
                        <th class="px-5 py-3 font-semibold">Subjek</th>
                        <th class="px-5 py-3 font-semibold">IP</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($logs as $log)
                        <tr class="align-top hover:bg-slate-50/70">
                            <td class="px-5 py-4 whitespace-nowrap text-xs text-slate-600">
                                {{ $log->created_at?->translatedFormat('d M Y H:i:s') ?? '-' }}
                            </td>
                            <td class="px-5 py-4">
                                <div class="font-semibold text-slate-900">{{ $log->user?->name ?? 'Sistem / Anonim' }}</div>
                                <div class="text-xs text-slate-500">{{ $log->user?->email ?? '-' }}</div>
                            </td>
                            <td class="px-5 py-4">
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-indigo-50 text-indigo-800 border border-indigo-200 font-mono">{{ $log->event }}</span>
                            </td>
                            <td class="px-5 py-4 text-xs text-slate-600">
                                @if ($log->auditable_type)
                                    <div class="font-mono">{{ class_basename($log->auditable_type) }} #{{ $log->auditable_id }}</div>
                                @else
                                    -
                                @endif
                                @if ($log->new_values || $log->old_values)
                                    <details class="mt-1">
                                        <summary class="cursor-pointer text-indigo-600 hover:text-indigo-800">Lihat data</summary>
                                        <pre class="mt-1 max-w-xs overflow-x-auto rounded-lg bg-slate-900 text-slate-100 p-2 text-[10px] leading-relaxed">{{ json_encode(['old' => $log->old_values, 'new' => $log->new_values], JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) }}</pre>
                                    </details>
                                @endif
                            </td>
                            <td class="px-5 py-4 font-mono text-xs text-slate-500">{{ $log->ip_address ?? '-' }}</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-500">Belum ada catatan audit yang cocok.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>

        @if ($logs->hasPages())
            <div class="px-5 py-4 border-t border-slate-100">{{ $logs->links() }}</div>
        @endif
    </div>
</div>
@endsection
