@php
    $user = $user ?? null;
    $isEdit = $user !== null;
    $compact = $compact ?? false;
@endphp

<div class="space-y-4">
    <div class="{{ $compact ? 'space-y-4' : 'grid grid-cols-1 sm:grid-cols-2 gap-4' }}">
        <div>
            <label for="name" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">Nama Lengkap</label>
            <input type="text" id="name" name="name" required maxlength="100" value="{{ old('name', $user?->name) }}"
                placeholder="Nama lengkap guru / staf"
                class="input-ice w-full rounded-xl px-3.5 py-2 text-sm">
        </div>
        <div>
            <label for="nip" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">NIP</label>
            <input type="text" id="nip" name="nip" required maxlength="30" value="{{ old('nip', $user?->nip) }}"
                placeholder="Nomor Induk Pegawai"
                class="input-ice w-full rounded-xl px-3.5 py-2 text-sm font-mono">
        </div>
    </div>

    <div>
        <label for="email" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">Email Sekolah</label>
        <input type="email" id="email" name="email" required maxlength="100" value="{{ old('email', $user?->email) }}"
            placeholder="nama@sekolah.sch.id"
            class="input-ice w-full rounded-xl px-3.5 py-2 text-sm">
    </div>

    <div class="{{ $compact ? 'space-y-4' : 'grid grid-cols-1 sm:grid-cols-2 gap-4' }}">
        <div>
            <label for="role" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">Role Pengguna</label>
            <select id="role" name="role" required class="input-ice w-full rounded-xl px-3.5 py-2 text-sm">
                @foreach ($roles as $role)
                    <option value="{{ $role->value }}" {{ old('role', $user?->role ?? \App\Enums\UserRole::Guru->value) === $role->value ? 'selected' : '' }}>
                        {{ $role->label() }}
                    </option>
                @endforeach
            </select>
        </div>
        <div class="flex items-end">
            <label class="flex items-center gap-3 w-full px-4 py-2.5 rounded-xl border border-[#9BA4B5]/45 bg-[#F1F6F9] cursor-pointer hover:border-[#394867] transition-colors">
                <input type="checkbox" name="is_active" value="1" {{ old('is_active', $user?->is_active ?? true) ? 'checked' : '' }}
                    class="h-4 w-4 rounded border-[#9BA4B5] accent-[#394867] focus:ring-[#394867]">
                <span class="text-xs sm:text-sm font-bold text-[#212A3E]">Akun aktif</span>
            </label>
        </div>
    </div>

    <div class="{{ $compact ? 'space-y-4' : 'grid grid-cols-1 sm:grid-cols-2 gap-4' }}">
        <div>
            <label for="password" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">
                Kata Sandi {{ $isEdit ? '(kosongkan jika tidak diubah)' : '' }}
            </label>
            <div class="relative">
                <input type="password" id="password" name="password" {{ $isEdit ? '' : 'required' }} autocomplete="new-password"
                    placeholder="Min. 8 karakter"
                    class="input-ice w-full rounded-xl px-3.5 pr-10 py-2 text-sm">
                <button type="button" data-password-toggle="password" aria-label="Tampilkan kata sandi" aria-pressed="false"
                    class="absolute inset-y-0 right-0 flex items-center pr-3 text-[#9BA4B5] hover:text-[#394867] transition-colors">
                    <svg data-eye-open class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                    </svg>
                    <svg data-eye-closed class="hidden h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                    </svg>
                </button>
            </div>
            <p class="text-[11px] text-[#9BA4B5] mt-1">Minimal 8 karakter, mengandung huruf dan angka.</p>
        </div>
        <div>
            <label for="password_confirmation" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">Konfirmasi Kata Sandi</label>
            <input type="password" id="password_confirmation" name="password_confirmation" {{ $isEdit ? '' : 'required' }} autocomplete="new-password"
                placeholder="Ulangi kata sandi"
                class="input-ice w-full rounded-xl px-3.5 py-2 text-sm">
        </div>
    </div>
</div>
