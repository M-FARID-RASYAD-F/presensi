@extends('layouts.app', ['title' => 'Ubah Hari Libur'])

@section('content')
<div class="max-w-2xl mx-auto space-y-6">
    <div>
        <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Ubah Hari Libur</h1>
        <p class="text-sm text-slate-500 mt-1">{{ $holiday->date->translatedFormat('l, d F Y') }}</p>
    </div>

    <form method="POST" action="{{ route('holidays.update', $holiday) }}" class="bg-white rounded-2xl border border-slate-200 shadow-sm p-6 space-y-6">
        @csrf
        @method('PUT')

        @include('holidays._form')

        <div class="flex items-center justify-end space-x-3">
            <a href="{{ route('holidays.index') }}" class="px-4 py-2.5 rounded-xl text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 transition-colors">Batal</a>
            <button type="submit" class="px-5 py-2.5 rounded-xl text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 shadow-sm transition-colors">Perbarui</button>
        </div>
    </form>
</div>
@endsection
