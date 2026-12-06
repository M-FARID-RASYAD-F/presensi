@php
    $holiday = $holiday ?? null;
@endphp

<div class="space-y-4">
    <div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
        <div>
            <label for="date" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Tanggal</label>
            <input type="date" id="date" name="date" required value="{{ old('date', $holiday?->date?->toDateString()) }}"
                class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
        </div>
        <div>
            <label for="type" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Tipe Libur</label>
            <select id="type" name="type" required class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
                @foreach (\App\Enums\HolidayType::cases() as $type)
                    <option value="{{ $type->value }}" {{ old('type', $holiday?->type?->value ?? \App\Enums\HolidayType::Sekolah->value) === $type->value ? 'selected' : '' }}>
                        {{ $type->label() }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <div>
        <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Nama Hari Libur</label>
        <input type="text" id="name" name="name" required maxlength="150" value="{{ old('name', $holiday?->name) }}"
            class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
            placeholder="Contoh: Hari Kemerdekaan RI">
    </div>

    <div>
        <label for="description" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Keterangan (opsional)</label>
        <textarea id="description" name="description" rows="3" maxlength="1000"
            class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent"
            placeholder="Catatan tambahan">{{ old('description', $holiday?->description) }}</textarea>
    </div>
</div>
