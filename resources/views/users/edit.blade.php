@extends('layouts.app', ['title' => 'Ubah Pengguna'])

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="anim-enter" style="--stagger: 0;">
        <h1 class="text-2xl font-extrabold text-[#212A3E] tracking-tight">Ubah Pengguna</h1>
        <p class="mt-1 text-xs sm:text-sm text-[#394867]">{{ $user->name }} &bull; {{ $user->email }}</p>
    </div>

    @if (session('generated_password'))
        <div class="anim-enter rounded-2xl border border-amber-200 bg-amber-50 p-5 text-sm text-amber-900" style="--stagger: 1;">
            <div class="font-bold mb-1">Kata sandi sementara</div>
            <p class="mb-2 text-xs">Salin kata sandi berikut sekarang. Nilai ini tidak akan ditampilkan lagi.</p>
            <code class="inline-block px-3.5 py-2 rounded-xl bg-white border border-amber-200 font-mono text-base font-bold tracking-wider">{{ session('generated_password') }}</code>
        </div>
    @endif

    <form method="POST" action="{{ route('users.update', $user) }}" style="--stagger: 1;" class="anim-enter card-surface rounded-[22px] overflow-hidden">
        @csrf
        @method('PUT')
        <div class="panel-navy-gradient px-6 py-4 text-white">
            <div class="text-sm font-bold">Perbarui Data Pengguna</div>
        </div>
        <div class="p-6 space-y-6">
            @include('users._form', ['user' => $user])

            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('users.index') }}" class="btn-ice-secondary px-5 py-2.5 rounded-full text-xs font-bold">Batal</a>
                <button type="submit" class="btn-navy-gradient px-6 py-2.5 rounded-full text-xs font-bold text-white">Perbarui</button>
            </div>
        </div>
    </form>

    @unless ($user->is(auth()->user()))
        <div style="--stagger: 2;" class="anim-enter card-surface rounded-[22px] p-6 flex flex-col sm:flex-row sm:items-center justify-between gap-4">
            <div>
                <h2 class="text-sm font-extrabold text-[#212A3E]">Reset Kata Sandi</h2>
                <p class="text-xs text-[#394867] mt-1">Buat kata sandi sementara baru untuk pengguna ini.</p>
            </div>
            <form method="POST" action="{{ route('users.reset-password', $user) }}" onsubmit="return confirm('Reset kata sandi pengguna ini?')">
                @csrf
                <button type="submit" class="px-5 py-2.5 rounded-full text-xs font-bold text-amber-800 bg-amber-50 hover:bg-amber-100 border border-amber-200 transition-colors">
                    Reset Kata Sandi
                </button>
            </form>
        </div>
    @endunless
</div>
@endsection
