@extends('layouts.app', ['title' => 'Ganti Kata Sandi'])

@section('content')
<div class="max-w-lg mx-auto space-y-6">
    <div class="anim-enter card-surface rounded-[24px] overflow-hidden" style="--stagger: 0;">
        <div class="panel-navy-gradient px-6 py-7 text-center text-white">
            <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-white/15 ring-4 ring-white/10">
                <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                </svg>
            </div>
            <h1 class="text-xl font-extrabold tracking-tight">Ganti Kata Sandi</h1>
            <p class="mt-1 text-xs text-[#F1F6F9]">{{ auth()->user()->name }} &bull; NIP {{ auth()->user()->nip }}</p>
        </div>

        <form method="POST" action="{{ route('password.update') }}" class="p-6 space-y-5">
            @csrf
            @method('PUT')

            <div>
                <label for="current_password" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">Kata Sandi Saat Ini</label>
                <input type="password" id="current_password" name="current_password" required autocomplete="current-password"
                    class="input-ice w-full rounded-xl px-3.5 py-2.5 text-sm">
            </div>

            <div>
                <label for="password" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">Kata Sandi Baru</label>
                <input type="password" id="password" name="password" required autocomplete="new-password"
                    class="input-ice w-full rounded-xl px-3.5 py-2.5 text-sm">
                <p class="text-[11px] text-[#9BA4B5] mt-1">Minimal 8 karakter, mengandung huruf dan angka.</p>
            </div>

            <div>
                <label for="password_confirmation" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">Konfirmasi Kata Sandi Baru</label>
                <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"
                    class="input-ice w-full rounded-xl px-3.5 py-2.5 text-sm">
            </div>

            <div class="flex items-center justify-end gap-3 pt-1">
                <a href="{{ route('dashboard') }}" class="btn-ice-secondary px-5 py-2.5 rounded-full text-xs font-bold">Kembali</a>
                <button type="submit" class="btn-navy-gradient px-6 py-2.5 rounded-full text-xs font-bold text-white">Perbarui Kata Sandi</button>
            </div>
        </form>
    </div>
</div>
@endsection
