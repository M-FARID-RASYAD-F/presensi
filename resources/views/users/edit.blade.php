@extends('layouts.app', ['title' => 'Ubah Pengguna'])

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Ubah Pengguna</h1>
        <p class="text-sm text-slate-500 mt-1">{{ $user->name }} &bull; {{ $user->email }}</p>
    </div>

    @if (session('generated_password'))
        <div class="rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900">
            <div class="font-bold mb-1">Kata sandi sementara</div>
            <p class="mb-2">Salin kata sandi berikut sekarang. Nilai ini tidak akan ditampilkan lagi.</p>
            <code class="inline-block px-3 py-2 rounded-lg bg-white border border-amber-200 font-mono text-base font-bold tracking-wider">{{ session('generated_password') }}</code>
        </div>
    @endif

    <form method="POST" action="{{ route('users.update', $user) }}" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-6">
        @csrf
        @method('PUT')

        @include('users._form', ['user' => $user])

        <div class="flex items-center justify-end space-x-3">
            <a href="{{ route('users.index') }}" class="px-4 py-2.5 rounded-xl text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 transition-colors">Batal</a>
            <button type="submit" class="px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition-colors">Perbarui</button>
        </div>
    </form>

    @unless ($user->is(auth()->user()))
        <div class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-sm font-bold text-slate-900">Reset Kata Sandi</h2>
                <p class="text-xs text-slate-500 mt-1">Buat kata sandi sementara baru untuk pengguna ini.</p>
            </div>
            <form method="POST" action="{{ route('users.reset-password', $user) }}" onsubmit="return confirm('Reset kata sandi pengguna ini?')">
                @csrf
                <button type="submit" class="px-4 py-2.5 rounded-xl text-xs font-semibold text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200 transition-colors">
                    Reset Kata Sandi
                </button>
            </form>
        </div>
    @endunless
</div>
@endsection
