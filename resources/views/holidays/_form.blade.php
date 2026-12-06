@php
    $holiday = $holiday ?? null;
    $compact = $compact ?? false;
@endphp

<div class="space-y-4">
    <div class="{{ $compact ? 'space-y-4' : 'grid grid-cols-1 sm:grid-cols-2 gap-4' }}">
        <div>
            <label for="date" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">Tanggal</label>
            <input type="date" id="date" name="date" required value="{{ old('date', $holiday?->date?->toDateString()) }}"
                class="input-ice w-full rounded-xl px-3.5 py-2 text-sm">
        </div>
        <div>
            <label for="type" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">Tipe Libur</label>
            <select id="type" name="type" required class="input-ice w-full rounded-xl px-3.5 py-2 text-sm">
                @foreach (\App\Enums\HolidayType::cases() as $type)
                    <option value="{{ $type->value }}" {{ old('type', $holiday?->type?->value ?? \App\Enums\HolidayType::Sekolah->value) === $type->value ? 'selected' : '' }}>
                        {{ $type->label() }}
                    </option>
                @endforeach
            </select>
        </div>
    </div>

    <div>
        <label for="name" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">Nama Hari Libur</label>
        <input type="text" id="name" name="name" required maxlength="150" value="{{ old('name', $holiday?->name) }}"
            placeholder="Contoh: Hari Kemerdekaan RI"
            class="input-ice w-full rounded-xl px-3.5 py-2 text-sm">
    </div>

    <div>
        <label for="description" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">Keterangan (Opsional)</label>
        <textarea id="description" name="description" rows="{{ $compact ? 2 : 3 }}" maxlength="1000"
            placeholder="Catatan kalender akademik sekolah"
            class="input-ice w-full rounded-xl px-3.5 py-2 text-sm">{{ old('description', $holiday?->description) }}</textarea>
    </div>
</div>
