@extends('layouts.app', ['title' => 'Ganti Kata Sandi'])

@section('content')
<div class="max-w-xl mx-auto space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Ganti Kata Sandi</h1>
        <p class="text-sm text-slate-500 mt-1">Gunakan kata sandi yang kuat dan tidak dipakai ulang di layanan lain.</p>
    </div>

    <form method="POST" action="{{ route('password.update') }}" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-5">
        @csrf
        @method('PUT')

        <div>
            <label for="current_password" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Kata Sandi Saat Ini</label>
            <input type="password" id="current_password" name="current_password" required autocomplete="current-password"
                class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
        </div>

        <div>
            <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Kata Sandi Baru</label>
            <input type="password" id="password" name="password" required autocomplete="new-password"
                class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
            <p class="text-xs text-slate-500 mt-1">Minimal 8 karakter, mengandung huruf dan angka.</p>
        </div>

        <div>
            <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Konfirmasi Kata Sandi Baru</label>
            <input type="password" id="password_confirmation" name="password_confirmation" required autocomplete="new-password"
                class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
        </div>

        <div class="flex items-center justify-end">
            <button type="submit" class="px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition-colors">Perbarui Kata Sandi</button>
        </div>
    </form>
</div>
@endsection
