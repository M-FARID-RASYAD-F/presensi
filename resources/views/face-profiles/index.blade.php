@extends('layouts.app', ['title' => 'Verifikasi Profil Wajah'])

@section('content')
<div class="space-y-6">
    <div class="flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Verifikasi Profil Wajah</h1>
            <p class="text-sm text-slate-500 mt-1">Tinjau pendaftaran biometrik wajah guru sebelum dapat digunakan untuk presensi.</p>
        </div>
    </div>

    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <a href="{{ route('face-profiles.index', ['status' => 'pending']) }}" class="bg-white rounded-2xl border {{ $status === 'pending' ? 'border-amber-400 ring-2 ring-amber-100' : 'border-slate-200' }} shadow-sm p-5 hover:border-amber-300 transition-colors">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">Menunggu</span>
            <span class="text-3xl font-extrabold text-amber-600">{{ $stats['pending'] }}</span>
        </a>
        <a href="{{ route('face-profiles.index', ['status' => 'approved']) }}" class="bg-white rounded-2xl border {{ $status === 'approved' ? 'border-emerald-400 ring-2 ring-emerald-100' : 'border-slate-200' }} shadow-sm p-5 hover:border-emerald-300 transition-colors">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">Terverifikasi</span>
            <span class="text-3xl font-extrabold text-emerald-600">{{ $stats['approved'] }}</span>
        </a>
        <a href="{{ route('face-profiles.index', ['status' => 'rejected']) }}" class="bg-white rounded-2xl border {{ $status === 'rejected' ? 'border-red-400 ring-2 ring-red-100' : 'border-slate-200' }} shadow-sm p-5 hover:border-red-300 transition-colors">
            <span class="text-xs font-semibold text-slate-500 uppercase tracking-wider block mb-1">Ditolak</span>
            <span class="text-3xl font-extrabold text-red-600">{{ $stats['rejected'] }}</span>
        </a>
    </div>

    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
        <form method="GET" action="{{ route('face-profiles.index') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label for="status" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Status</label>
                <select id="status" name="status" class="px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $statusOption)
                        <option value="{{ $statusOption->value }}" {{ $status === $statusOption->value ? 'selected' : '' }}>{{ $statusOption->label() }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 transition-colors">Terapkan</button>
            <a href="{{ route('face-profiles.index') }}" class="px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 hover:bg-slate-50 transition-colors">Reset</a>
        </form>
    </div>

    <div class="space-y-4">
        @forelse ($profiles as $profile)
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6">
                <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-5">
                    <div class="flex items-start space-x-4">
                        <div class="w-12 h-12 rounded-xl bg-indigo-50 text-indigo-600 flex items-center justify-center flex-shrink-0">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0zm6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-base font-bold text-slate-900">{{ $profile->user?->name ?? 'Pengguna dihapus' }}</h2>
                                @php
                                    $badgeClass = match ($profile->status) {
                                        \App\Enums\FaceProfileStatus::Approved => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                        \App\Enums\FaceProfileStatus::Rejected => 'bg-red-100 text-red-800 border-red-200',
                                        default => 'bg-amber-100 text-amber-800 border-amber-200',
                                    };
                                @endphp
                                <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold border {{ $badgeClass }}">{{ $profile->status->label() }}</span>
                                @unless ($profile->is_active)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-slate-100 text-slate-600 border border-slate-200">Nonaktif</span>
                                @endunless
                            </div>
                            <div class="text-xs text-slate-500 mt-1">
                                NIP {{ $profile->user?->nip ?? '-' }} &bull;
                                Role {{ ucfirst((string) $profile->user?->role) }} &bull;
                                Didaftarkan {{ $profile->enrolled_at?->translatedFormat('d F Y H:i') ?? '-' }}
                            </div>
                            @if ($profile->approved_at)
                                <div class="text-xs text-slate-500 mt-0.5">
                                    Diproses {{ $profile->approved_at->translatedFormat('d F Y H:i') }}
                                    @if ($profile->approvedBy) oleh {{ $profile->approvedBy->name }} @endif
                                </div>
                            @endif
                            @if ($profile->rejection_reason)
                                <div class="mt-2 text-xs text-red-700 bg-red-50 border border-red-200 rounded-lg px-3 py-2">
                                    Alasan penolakan: {{ $profile->rejection_reason }}
                                </div>
                            @endif
                            <div class="mt-2 text-xs text-slate-400 font-mono">
                                Vektor: {{ is_array($profile->face_descriptor) ? count($profile->face_descriptor) : 0 }} dimensi
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col sm:flex-row lg:flex-col gap-2 w-full lg:w-52">
                        @if ($profile->status !== \App\Enums\FaceProfileStatus::Approved)
                            <form method="POST" action="{{ route('face-profiles.approve', $profile) }}">
                                @csrf
                                <button type="submit" class="w-full px-4 py-2 rounded-xl text-xs font-semibold text-white bg-emerald-600 hover:bg-emerald-700 shadow-sm transition-colors">Setujui Profil</button>
                            </form>
                        @endif

                        @if ($profile->status !== \App\Enums\FaceProfileStatus::Rejected)
                            <details class="group">
                                <summary class="cursor-pointer list-none w-full text-center px-4 py-2 rounded-xl text-xs font-semibold text-red-700 bg-red-50 hover:bg-red-100 border border-red-200 transition-colors">Tolak Profil</summary>
                                <form method="POST" action="{{ route('face-profiles.reject', $profile) }}" class="mt-2 space-y-2">
                                    @csrf
                                    <textarea name="rejection_reason" rows="2" required maxlength="500" placeholder="Alasan penolakan..."
                                        class="w-full px-3 py-2 text-xs rounded-lg border border-red-200 focus:outline-none focus:ring-2 focus:ring-red-500"></textarea>
                                    <button type="submit" class="w-full px-3 py-1.5 rounded-lg text-xs font-semibold text-white bg-red-600 hover:bg-red-700 transition-colors">Kirim Penolakan</button>
                                </form>
                            </details>
                        @endif

                        <form method="POST" action="{{ route('face-profiles.reset', $profile) }}" onsubmit="return confirm('Reset profil wajah ini? Guru harus mendaftar ulang.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="w-full px-4 py-2 rounded-xl text-xs font-semibold text-slate-600 bg-slate-50 hover:bg-slate-100 border border-slate-200 transition-colors">Reset Pendaftaran</button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-10 text-center text-sm text-slate-500">
                Tidak ada profil wajah untuk filter ini.
            </div>
        @endforelse
    </div>

    @if ($profiles->hasPages())
        <div>{{ $profiles->links() }}</div>
    @endif
</div>
@endsection
