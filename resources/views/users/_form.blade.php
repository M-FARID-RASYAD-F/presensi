@php
    $user = $user ?? null;
    $isEdit = $user !== null;
@endphp

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <label for="name" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Nama Lengkap</label>
        <input type="text" id="name" name="name" required maxlength="100" value="{{ old('name', $user?->name) }}"
            class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
    </div>
    <div>
        <label for="nip" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">NIP</label>
        <input type="text" id="nip" name="nip" required maxlength="30" value="{{ old('nip', $user?->nip) }}"
            class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
    </div>
</div>

<div>
    <label for="email" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Email</label>
    <input type="email" id="email" name="email" required maxlength="100" value="{{ old('email', $user?->email) }}"
        class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <label for="role" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Role</label>
        <select id="role" name="role" required class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
            @foreach ($roles as $role)
                <option value="{{ $role->value }}" {{ old('role', $user?->role ?? \App\Enums\UserRole::Guru->value) === $role->value ? 'selected' : '' }}>
                    {{ $role->label() }}
                </option>
            @endforeach
        </select>
    </div>
    <div class="flex items-end">
        <label class="flex items-center space-x-3 w-full px-4 py-2.5 rounded-xl border border-slate-200 bg-slate-50 cursor-pointer">
            <input type="checkbox" name="is_active" value="1" {{ old('is_active', $user?->is_active ?? true) ? 'checked' : '' }}
                class="h-4 w-4 rounded border-slate-300 text-indigo-600 focus:ring-indigo-500">
            <span class="text-sm font-semibold text-slate-900">Akun aktif</span>
        </label>
    </div>
</div>

<div class="grid grid-cols-1 sm:grid-cols-2 gap-4">
    <div>
        <label for="password" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">
            Kata Sandi {{ $isEdit ? '(kosongkan jika tidak diubah)' : '' }}
        </label>
        <input type="password" id="password" name="password" {{ $isEdit ? '' : 'required' }} autocomplete="new-password"
            class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
        <p class="text-xs text-slate-500 mt-1">Minimal 8 karakter, mengandung huruf dan angka.</p>
    </div>
    <div>
        <label for="password_confirmation" class="block text-xs font-semibold uppercase tracking-wider text-slate-600 mb-1.5">Konfirmasi Kata Sandi</label>
        <input type="password" id="password_confirmation" name="password_confirmation" {{ $isEdit ? '' : 'required' }} autocomplete="new-password"
            class="w-full px-3.5 py-2 text-sm rounded-xl border border-slate-200 focus:outline-none focus:ring-2 focus:ring-indigo-500 focus:border-transparent">
    </div>
</div>
