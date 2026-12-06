@extends('layouts.app', ['title' => 'Manajemen Pengguna'])

@section('page-header')
    <h1 class="text-xl sm:text-2xl font-extrabold text-[#212A3E] tracking-tight">Manajemen Pengguna</h1>
    <p class="mt-0.5 text-xs text-[#394867]">Kelola akun guru, tata usaha &amp; administrator sekolah (Role: Admin).</p>
@endsection

@section('content')
@php
    $totalUsers = max(1, (int) $stats['total']);
@endphp

<div class="space-y-5">
    <!-- Subnav -->
    <div class="anim-enter flex flex-wrap items-center justify-between gap-3" style="--stagger: 0;">
        <a href="{{ route('users.create') }}" class="btn-navy-gradient inline-flex items-center gap-1.5 rounded-xl px-4 py-2 text-xs font-bold text-white lg:hidden">
            <span>+ Tambah Pengguna</span>
        </a>
        <div class="ml-auto">
            <x-subnav />
        </div>
    </div>

    <!-- 3 KPI Cards -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <x-kpi-card
            label="Total Pengguna"
            :value="$stats['total']"
            caption="Akun terdaftar"
            :percent="100"
            accent-color="#212A3E"
            ring-color="#212A3E"
            badge-text-color="#212A3E"
            :stagger="1"
        >
            <x-slot:icon>
                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
            </x-slot:icon>
        </x-kpi-card>

        <x-kpi-card
            label="Akun Aktif"
            :value="$stats['active']"
            :total="$stats['total']"
            caption="Dapat mengakses sistem"
            :percent="(int) round(($stats['active'] / $totalUsers) * 100)"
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
            :href="route('face-profiles.index', ['status' => 'pending'])"
            label="Wajah Menunggu Verifikasi"
            :value="$stats['pending_faces']"
            caption="Menunggu validasi TU"
            :percent="min(100, (int) round(($stats['pending_faces'] / $totalUsers) * 100))"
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
    </div>

    <!-- 12-Col Main Split: Filter & Users Table (8/12) + Quick Add Card (4/12) -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-start">
        <div class="lg:col-span-8 space-y-4">
            <!-- Filter Bar -->
            <div style="--stagger: 4;" class="anim-enter card-surface rounded-[22px] p-5">
                <form method="GET" action="{{ route('users.index') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 items-end">
                    <div>
                        <label for="filter_search" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">Cari</label>
                        <input type="text" id="filter_search" name="search" value="{{ $filters['search'] }}"
                            placeholder="Nama, NIP, atau email"
                            class="input-ice w-full rounded-xl px-3.5 py-2 text-sm">
                    </div>
                    <div>
                        <label for="filter_role" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">Role</label>
                        <select id="filter_role" name="role" class="input-ice w-full rounded-xl px-3.5 py-2 text-sm">
                            <option value="">Semua Role</option>
                            @foreach (\App\Enums\UserRole::cases() as $role)
                                <option value="{{ $role->value }}" {{ $filters['role'] === $role->value ? 'selected' : '' }}>{{ $role->label() }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label for="filter_status" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">Status</label>
                        <select id="filter_status" name="status" class="input-ice w-full rounded-xl px-3.5 py-2 text-sm">
                            <option value="">Semua Status</option>
                            <option value="active" {{ $filters['status'] === 'active' ? 'selected' : '' }}>Aktif</option>
                            <option value="inactive" {{ $filters['status'] === 'inactive' ? 'selected' : '' }}>Nonaktif</option>
                        </select>
                    </div>
                    <div class="flex items-center gap-2">
                        <button type="submit" class="btn-navy-gradient flex-1 rounded-xl px-4 py-2.5 text-xs font-bold text-white">Filter</button>
                        <a href="{{ route('users.index') }}" class="btn-ice-secondary rounded-xl px-3 py-2.5 text-xs font-bold">Reset</a>
                    </div>
                </form>
            </div>

            <!-- Users Table Card -->
            <div style="--stagger: 5;" class="anim-enter card-surface rounded-[22px] overflow-hidden">
                <div class="overflow-x-auto">
                    <table class="w-full text-left text-sm">
                        <thead class="bg-[#F1F6F9] border-b border-[#9BA4B5]/30 text-[11px] uppercase tracking-wider text-[#394867]">
                            <tr>
                                <th class="px-5 py-3.5 font-bold">Nama &amp; Email</th>
                                <th class="px-5 py-3.5 font-bold">NIP</th>
                                <th class="px-5 py-3.5 font-bold">Role</th>
                                <th class="px-5 py-3.5 font-bold">Wajah</th>
                                <th class="px-5 py-3.5 font-bold">Status</th>
                                <th class="px-5 py-3.5 font-bold text-right">Aksi</th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-[#9BA4B5]/20">
                            @forelse ($users as $user)
                                <tr class="hover:bg-[#F1F6F9]/60 transition-colors">
                                    <td class="px-5 py-4">
                                        <div class="font-bold text-[#212A3E] text-xs sm:text-sm">{{ $user->name }}</div>
                                        <div class="text-[11px] text-[#9BA4B5]">{{ $user->email }}</div>
                                    </td>
                                    <td class="px-5 py-4 font-mono text-xs text-[#394867]">{{ $user->nip }}</td>
                                    <td class="px-5 py-4">
                                        @php
                                            $roleClass = match ($user->role) {
                                                'admin' => 'bg-[#F1F6F9] text-[#212A3E] border-[#394867]/30',
                                                'tu' => 'bg-blue-100 text-blue-700 border-blue-200',
                                                default => 'bg-[#F1F6F9] text-[#394867] border-[#9BA4B5]/40',
                                            };
                                            $roleLabel = match ($user->role) {
                                                'admin' => 'Administrator',
                                                'tu' => 'Tata Usaha',
                                                default => 'Guru',
                                            };
                                        @endphp
                                        <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold border {{ $roleClass }}">{{ $roleLabel }}</span>
                                    </td>
                                    <td class="px-5 py-4">
                                        @if ($user->faceProfile === null)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-[#F1F6F9] text-[#394867] border border-[#9BA4B5]/40">Belum</span>
                                        @elseif ($user->faceProfile->isApproved())
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">Terverifikasi</span>
                                        @elseif ($user->faceProfile->isPending())
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">Menunggu</span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-100 text-red-800 border border-red-200">Ditolak</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        @if ($user->is_active)
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-800 border border-emerald-200">Aktif</span>
                                        @else
                                            <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-bold bg-red-100 text-red-800 border border-red-200">Nonaktif</span>
                                        @endif
                                    </td>
                                    <td class="px-5 py-4">
                                        <div class="flex items-center justify-end gap-2">
                                            <a href="{{ route('users.edit', $user) }}" class="btn-ice-secondary px-3 py-1.5 rounded-xl text-xs font-bold">Ubah</a>
                                            @unless ($user->is(auth()->user()))
                                                <form method="POST" action="{{ route('users.toggle-active', $user) }}">
                                                    @csrf
                                                    <button type="submit" class="px-3 py-1.5 rounded-xl text-xs font-bold {{ $user->is_active ? 'text-amber-700 bg-amber-50 hover:bg-amber-100 border-amber-200' : 'text-emerald-700 bg-emerald-50 hover:bg-emerald-100 border-emerald-200' }} border transition-colors">
                                                        {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                                    </button>
                                                </form>
                                            @endunless
                                        </div>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="6" class="px-5 py-10 text-center text-sm text-[#9BA4B5]">Tidak ada pengguna yang cocok dengan filter.</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>

                @if ($users->hasPages())
                    <div class="px-5 py-4 border-t border-[#9BA4B5]/25 bg-[#F1F6F9]/50">{{ $users->links() }}</div>
                @endif
            </div>
        </div>

        <!-- Right 4/12 Quick Add User Card -->
        <div style="--stagger: 6;" class="anim-enter card-surface lg:col-span-4 rounded-[22px] overflow-hidden lg:sticky lg:top-6">
            <div class="panel-navy-gradient px-6 py-5 text-white">
                <h2 class="text-base font-extrabold tracking-tight">+ Tambah Pengguna</h2>
                <p class="mt-0.5 text-xs text-[#F1F6F9]/85">Buat akun Guru, TU, atau Admin baru</p>
            </div>

            <form method="POST" action="{{ route('users.store') }}" class="p-6 space-y-5">
                @csrf
                @include('users._form', ['compact' => true, 'user' => null, 'roles' => \App\Enums\UserRole::cases()])

                <button type="submit" class="btn-navy-gradient w-full rounded-full py-3 text-xs font-bold text-white">
                    Simpan Pengguna Baru
                </button>
            </form>
        </div>
    </div>
</div>
@endsection
