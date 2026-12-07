@extends('layouts.app', ['title' => 'Verifikasi Profil Wajah'])

@section('page-header')
    <h1 class="text-xl sm:text-2xl font-extrabold text-[#212A3E] tracking-tight">Verifikasi Profil Wajah</h1>
    <p class="mt-0.5 text-xs text-[#394867]">Tinjau pendaftaran biometrik wajah guru sebelum aktif untuk presensi (Role: TU / Admin).</p>
@endsection

@section('content')
@php
    $totalProfiles = max(1, (int) ($stats['pending'] + $stats['approved'] + $stats['rejected']));
@endphp

<div class="space-y-5">
    <div class="anim-enter flex justify-end" style="--stagger: 0;">
        <x-subnav />
    </div>

    <!-- 3 Clickable KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <x-kpi-card
            :href="route('face-profiles.index', ['status' => 'pending'])"
            :active="$status === 'pending'"
            label="Menunggu Verifikasi"
            :value="$stats['pending']"
            caption="Perlu peninjauan Tata Usaha"
            :percent="(int) round(($stats['pending'] / $totalProfiles) * 100)"
            badge-text="Pending"
            accent-color="#F59E0B"
            ring-color="#F59E0B"
            badge-text-color="#212A3E"
            :stagger="1"
        >
            <x-slot:icon>
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                </svg>
            </x-slot:icon>
        </x-kpi-card>

        <x-kpi-card
            :href="route('face-profiles.index', ['status' => 'approved'])"
            :active="$status === 'approved'"
            label="Terverifikasi"
            :value="$stats['approved']"
            :total="$totalProfiles"
            caption="Siap untuk scan presensi"
            :percent="(int) round(($stats['approved'] / $totalProfiles) * 100)"
            accent-color="#10B981"
            ring-color="#10B981"
            badge-text-color="#212A3E"
            :stagger="2"
        >
            <x-slot:icon>
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                </svg>
            </x-slot:icon>
        </x-kpi-card>

        <x-kpi-card
            :href="route('face-profiles.index', ['status' => 'rejected'])"
            :active="$status === 'rejected'"
            label="Ditolak / Revisi"
            :value="$stats['rejected']"
            caption="Perlu rekam ulang wajah"
            :percent="(int) round(($stats['rejected'] / $totalProfiles) * 100)"
            accent-color="#EF4444"
            ring-color="#EF4444"
            badge-text-color="#212A3E"
            :stagger="3"
        >
            <x-slot:icon>
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M18 9v3m0 0v3m0-3h3m-3 0h-3m-2-5a4 4 0 11-8 0 4 4 0 018 0zM3 20a6 6 0 0112 0v1H3v-1z" />
                </svg>
            </x-slot:icon>
        </x-kpi-card>
    </div>

    <!-- Filter Bar -->
    <div style="--stagger: 4;" class="anim-enter card-surface rounded-[22px] p-5">
        <form method="GET" action="{{ route('face-profiles.index') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label for="status" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">Filter Status</label>
                <select id="status" name="status" class="input-ice rounded-xl px-3.5 py-2 text-sm">
                    <option value="">Semua Status</option>
                    @foreach ($statuses as $statusOption)
                        <option value="{{ $statusOption->value }}" {{ $status === $statusOption->value ? 'selected' : '' }}>{{ $statusOption->label() }}</option>
                    @endforeach
                </select>
            </div>
            <button type="submit" class="btn-navy-gradient rounded-xl px-5 py-2.5 text-xs font-bold text-white">Terapkan</button>
            <a href="{{ route('face-profiles.index') }}" class="btn-ice-secondary rounded-xl px-4 py-2.5 text-xs font-bold">Reset</a>
        </form>
    </div>

    <!-- Profile List Cards -->
    <div class="space-y-4">
        @forelse ($profiles as $pIdx => $profile)
            <div style="--stagger: {{ 5 + $pIdx }};" class="anim-enter card-surface card-surface-interactive rounded-[22px] p-6">
                <div class="flex flex-col lg:flex-row lg:items-start justify-between gap-5">
                    <div class="flex items-start gap-4">
                        <div class="w-12 h-12 rounded-2xl bg-[#F1F6F9] text-[#394867] flex items-center justify-center shrink-0 border border-[#9BA4B5]/30">
                            <svg class="w-6 h-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 3H5a2 2 0 00-2 2v2m14-4h2a2 2 0 012 2v2M3 17v2a2 2 0 002 2h2m10 0h2a2 2 0 002-2v-2M9 10h.01M15 10h.01M9.5 14a3.5 3.5 0 005 0" />
                            </svg>
                        </div>
                        <div>
                            <div class="flex flex-wrap items-center gap-2">
                                <h2 class="text-base font-extrabold text-[#212A3E]">{{ $profile->user?->name ?? 'Pengguna dihapus' }}</h2>
                                @php
                                    $badgeClass = match ($profile->status) {
                                        \App\Enums\FaceProfileStatus::Approved => 'bg-emerald-100 text-emerald-800 border-emerald-200',
                                        \App\Enums\FaceProfileStatus::Rejected => 'bg-red-100 text-red-800 border-red-200',
                                        default => 'bg-amber-100 text-amber-800 border-amber-200',
                                    };
                                @endphp
                                <span class="inline-flex items-center px-3 py-0.5 rounded-full text-xs font-bold border {{ $badgeClass }}">{{ $profile->status->label() }}</span>
                                @unless ($profile->is_active)
                                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#F1F6F9] text-[#394867] border border-[#9BA4B5]/40">Nonaktif</span>
                                @endunless
                            </div>
                            <div class="text-xs text-[#394867] mt-1">
                                NIP {{ $profile->user?->nip ?? '-' }} &bull;
                                Role {{ ucfirst((string) $profile->user?->role) }} &bull;
                                Didaftarkan {{ $profile->enrolled_at?->translatedFormat('d F Y H:i') ?? '-' }}
                            </div>
                            @if ($profile->approved_at)
                                <div class="text-xs text-[#394867] mt-0.5">
                                    Diproses {{ $profile->approved_at->translatedFormat('d F Y H:i') }}
                                    @if ($profile->approvedBy) oleh {{ $profile->approvedBy->name }} @endif
                                </div>
                            @endif
                            @if ($profile->rejection_reason)
                                <div class="mt-2 text-xs text-red-700 bg-red-50 border border-red-200 rounded-xl px-3 py-2">
                                    Alasan penolakan: {{ $profile->rejection_reason }}
                                </div>
                            @endif
                            <div class="mt-2 text-xs text-[#9BA4B5] font-mono">
                                Vektor {{ is_array($profile->face_descriptor) ? count($profile->face_descriptor) : 0 }} dimensi siap verifikasi
                            </div>
                        </div>
                    </div>

                    <div class="flex flex-col gap-2 w-full lg:w-56">
                        @if ($profile->status !== \App\Enums\FaceProfileStatus::Approved && $profile->user_id === auth()->id())
                            <p class="text-xs text-[#394867] bg-amber-50 border border-amber-200 rounded-xl px-3 py-2">
                                Profil wajah Anda sendiri perlu disetujui oleh Tata Usaha atau administrator lain.
                            </p>
                        @elseif ($profile->status !== \App\Enums\FaceProfileStatus::Approved)
                            <form method="POST" action="{{ route('face-profiles.approve', $profile) }}">
                                @csrf
                                <button type="submit" class="w-full px-4 py-2.5 rounded-xl text-xs font-bold text-white bg-gradient-to-r from-emerald-500 to-emerald-600 hover:brightness-105 shadow-sm transition-all">
                                    Setujui Profil
                                </button>
                            </form>
                        @endif

                        @if ($profile->status !== \App\Enums\FaceProfileStatus::Rejected)
                            <details class="group">
                                <summary class="cursor-pointer list-none w-full text-center px-3 py-2 rounded-xl text-xs font-bold text-red-700 bg-red-50 hover:bg-red-100 border border-red-200 transition-colors">
                                    Tolak Profil
                                </summary>
                                <form method="POST" action="{{ route('face-profiles.reject', $profile) }}" class="mt-2 space-y-2">
                                    @csrf
                                    <textarea name="rejection_reason" rows="2" required maxlength="500" placeholder="Alasan penolakan..."
                                        class="w-full px-3 py-2 text-xs rounded-xl border border-red-200 focus:outline-none focus:ring-2 focus:ring-red-400"></textarea>
                                    <button type="submit" class="w-full px-3 py-1.5 rounded-xl text-xs font-bold text-white bg-red-600 hover:bg-red-700 transition-colors">
                                        Kirim Penolakan
                                    </button>
                                </form>
                            </details>
                        @endif

                        <form method="POST" action="{{ route('face-profiles.reset', $profile) }}" onsubmit="return confirm('Reset profil wajah ini? Guru harus mendaftar ulang.')">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="btn-ice-secondary w-full px-3 py-2 rounded-xl text-xs font-bold">
                                Reset Pendaftaran
                            </button>
                        </form>
                    </div>
                </div>
            </div>
        @empty
            <div class="card-surface rounded-[22px] p-10 text-center text-sm text-[#9BA4B5]">
                Tidak ada profil wajah untuk filter ini.
            </div>
        @endforelse
    </div>

    @if ($profiles->hasPages())
        <div>{{ $profiles->links() }}</div>
    @endif
</div>
@endsection
