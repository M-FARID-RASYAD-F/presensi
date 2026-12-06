@extends('layouts.app', ['title' => 'Ubah Hari Libur'])

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div class="anim-enter" style="--stagger: 0;">
        <h1 class="text-2xl font-extrabold text-[#212A3E] tracking-tight">Ubah Hari Libur</h1>
        <p class="mt-1 text-xs sm:text-sm text-[#394867]">{{ $holiday->date->translatedFormat('l, d F Y') }}</p>
    </div>

    <form method="POST" action="{{ route('holidays.update', $holiday) }}" style="--stagger: 1;" class="anim-enter card-surface rounded-[22px] overflow-hidden">
        @csrf
        @method('PUT')
        <div class="panel-navy-gradient px-6 py-4 text-white">
            <div class="text-sm font-bold">Perbarui Data Hari Libur</div>
        </div>
        <div class="p-6 space-y-6">
            @include('holidays._form')

            <div class="flex items-center justify-end gap-3">
                <a href="{{ route('holidays.index') }}" class="btn-ice-secondary px-5 py-2.5 rounded-full text-xs font-bold">Batal</a>
                <button type="submit" class="btn-navy-gradient px-6 py-2.5 rounded-full text-xs font-bold text-white">Perbarui</button>
            </div>
        </div>
    </form>
</div>
@endsection
