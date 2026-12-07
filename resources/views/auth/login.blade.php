@extends('layouts.app', ['title' => 'Masuk Sistem'])

@section('content')
@php
    $setting = $schoolSetting ?? null;
    $schoolName = $setting?->school_name ?: 'PKBM Tahfizh Attamam';
    $radiusMeter = $setting?->radius_meter ?? 50;
@endphp

<div class="anim-enter app-shell mx-auto max-w-5xl rounded-[28px] p-4 sm:p-6 lg:p-7">
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6 items-stretch">
        <!-- Left Hero Panel -->
        <div class="panel-navy-gradient lg:col-span-6 rounded-[22px] p-7 sm:p-9 text-white flex flex-col justify-between relative overflow-hidden">
            <div class="space-y-6">
                <!-- Brand Header -->
                <div class="flex items-center gap-3.5">
                    <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-white/15 text-white ring-1 ring-white/20">
                        <svg class="h-5 w-5" viewBox="0 0 24 24" fill="currentColor">
                            <path d="M12 3L3 20h4.5l4.5-9.2L16.5 20H21L12 3z" />
                        </svg>
                    </span>
                    <div>
                        <div class="text-base font-bold tracking-tight text-white">Presensi Guru</div>
                        <div class="text-xs text-[#F1F6F9]/85">Smart Teacher Attendance System &bull; {{ $schoolName }}</div>
                    </div>
                </div>

                <!-- Animated Semi-Circular Biometric Gauge -->
                <div class="pt-3 text-center">
                    <div class="relative mx-auto w-56 h-32 flex items-end justify-center" data-gauge-root data-gauge-rate="98">
                        <svg class="w-56 h-32 overflow-visible" viewBox="0 0 220 120" aria-hidden="true">
                            <defs>
                                <linearGradient id="loginGaugeGrad" x1="0%" y1="0%" x2="100%" y2="0%">
                                    <stop offset="0%" stop-color="#49E82E" />
                                    <stop offset="55%" stop-color="#BEF722" />
                                    <stop offset="100%" stop-color="#FACC15" />
                                </linearGradient>
                            </defs>
                            <path d="M 24 106 A 86 86 0 0 1 196 106" fill="none" stroke="rgba(255,255,255,0.92)" stroke-width="22" stroke-linecap="butt" />
                            <path d="M 24 106 A 86 86 0 0 1 196 106" fill="none" stroke="url(#loginGaugeGrad)" stroke-width="22" stroke-linecap="butt"
                                class="svg-gauge-arc" data-gauge-arc />
                        </svg>
                        <div class="absolute bottom-3 inset-x-0 text-center">
                            <span class="text-3xl font-extrabold tracking-tight text-white" data-countup="98" data-countup-suffix="%">98%</span>
                        </div>
                    </div>

                    <div class="mt-2 flex justify-center">
                        <span class="inline-flex h-9 w-9 items-center justify-center rounded-xl bg-white/10 text-white/90">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 3H5a2 2 0 00-2 2v2m14-4h2a2 2 0 012 2v2M3 17v2a2 2 0 002 2h2m10 0h2a2 2 0 002-2v-2M9 10h.01M15 10h.01M9.5 14a3.5 3.5 0 005 0" />
                            </svg>
                        </span>
                    </div>

                    <h2 class="mt-3 text-lg font-bold tracking-tight text-white">Verifikasi Wajah & Geofencing GPS</h2>
                    <p class="mt-1.5 text-xs leading-relaxed text-[#F1F6F9]/90 max-w-sm mx-auto">
                        Inferensi biometrik 128-dimensi langsung di peramban dengan deteksi kedipan mata (liveness) dan validasi radius sekolah.
                    </p>
                </div>
            </div>

            <!-- Staggered Feature Pills -->
            <div class="mt-6 space-y-2.5">
                <div style="--stagger: 1;" class="anim-enter flex items-center gap-3 rounded-2xl bg-white/10 border border-white/20 px-4 py-3 backdrop-blur-xs">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#49E82E]/20 text-[#49E82E]">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                        </svg>
                    </span>
                    <div>
                        <div class="text-xs font-bold text-white">Inferensi &lt; 500ms</div>
                        <div class="text-[11px] text-[#F1F6F9]/85">Cepat &amp; aman di sisi klien</div>
                    </div>
                </div>

                <div style="--stagger: 2;" class="anim-enter flex items-center gap-3 rounded-2xl bg-white/10 border border-white/20 px-4 py-3 backdrop-blur-xs">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#49E82E]/20 text-[#49E82E]">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                        </svg>
                    </span>
                    <div>
                        <div class="text-xs font-bold text-white">Anti-Spoofing Liveness</div>
                        <div class="text-[11px] text-[#F1F6F9]/85">Deteksi kedipan mata otomatis</div>
                    </div>
                </div>

                <div style="--stagger: 3;" class="anim-enter flex items-center gap-3 rounded-2xl bg-white/10 border border-white/20 px-4 py-3 backdrop-blur-xs">
                    <span class="flex h-6 w-6 shrink-0 items-center justify-center rounded-full bg-[#49E82E]/20 text-[#49E82E]">
                        <svg class="h-3.5 w-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                        </svg>
                    </span>
                    <div>
                        <div class="text-xs font-bold text-white">Radius Sekolah {{ $radiusMeter }}m</div>
                        <div class="text-[11px] text-[#F1F6F9]/85">Validasi Haversine GPS real-time</div>
                    </div>
                </div>
            </div>
        </div>

        <!-- Right Login Form Card -->
        <div class="card-surface lg:col-span-6 rounded-[22px] p-7 sm:p-10 flex flex-col justify-center">
            <div class="mx-auto w-full max-w-sm">
                <div class="text-center mb-7">
                    <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-full bg-[#F1F6F9] text-[#394867] ring-8 ring-[#F1F6F9]/60">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                        </svg>
                    </div>
                    <h1 class="text-2xl font-extrabold text-[#212A3E] tracking-tight">Masuk Sistem</h1>
                    <p class="mt-1 text-xs font-medium text-[#394867]">Silakan masukkan kredensial akun Guru, TU, atau Admin</p>
                </div>

                @if ($errors->any())
                    <div class="mb-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-xs text-red-700">
                        <ul class="space-y-1">
                            @foreach ($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                    </div>
                @endif

                <form method="POST" action="{{ route('login.post') }}" class="space-y-4">
                    @csrf

                    <div>
                        <label for="email" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">Email Guru / Staf</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#394867]">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 8l7.89 5.26a2 2 0 002.22 0L21 8M5 19h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v10a2 2 0 002 2z" />
                                </svg>
                            </span>
                            <input type="email" id="email" name="email" value="{{ old('email') }}" required autofocus
                                placeholder="contoh: guru@sekolah.sch.id"
                                class="input-ice w-full rounded-xl pl-10 pr-4 py-2.5 text-sm">
                        </div>
                    </div>

                    <div>
                        <label for="password" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">Kata Sandi</label>
                        <div class="relative">
                            <span class="pointer-events-none absolute inset-y-0 left-0 flex items-center pl-3.5 text-[#394867]">
                                <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z" />
                                </svg>
                            </span>
                            <input type="password" id="password" name="password" required
                                placeholder="••••••••••"
                                class="input-ice w-full rounded-xl pl-10 pr-10 py-2.5 text-sm">
                            <button type="button" data-password-toggle="password" aria-label="Tampilkan atau sembunyikan kata sandi" aria-pressed="false"
                                class="absolute inset-y-0 right-0 flex items-center pr-3.5 text-[#9BA4B5] hover:text-[#394867] transition-colors">
                                <svg data-eye-open class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                </svg>
                                <svg data-eye-closed class="hidden h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13.875 18.825A10.05 10.05 0 0112 19c-4.478 0-8.268-2.943-9.543-7a9.97 9.97 0 011.563-3.029m5.858.908a3 3 0 114.243 4.243M9.878 9.878l4.242 4.242M9.88 9.88l-3.29-3.29m7.532 7.532l3.29 3.29M3 3l3.59 3.59m0 0A9.953 9.953 0 0112 5c4.478 0 8.268 2.943 9.543 7a10.025 10.025 0 01-4.132 5.411m0 0L21 21" />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <div class="flex items-center justify-between pt-0.5">
                        <label class="inline-flex items-center gap-2 text-xs font-medium text-[#394867] cursor-pointer">
                            <input type="checkbox" name="remember" class="h-4 w-4 rounded border-[#9BA4B5] accent-[#394867] focus:ring-[#394867]">
                            <span>Ingat sesi saya di perangkat ini</span>
                        </label>
                    </div>

                    <button type="submit" class="btn-navy-gradient w-full rounded-full py-3 px-5 text-sm font-bold text-white flex items-center justify-center gap-2">
                        <span>Masuk Sekarang</span>
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14 5l7 7m0 0l-7 7m7-7H3" />
                        </svg>
                    </button>
                </form>

                <!-- Secondary Info Button + Collapsible Onboarding Flow -->
                <div class="mt-4">
                    <button type="button" data-collapse-toggle="newTeacherGuide" aria-expanded="false"
                        class="btn-ice-secondary w-full rounded-full py-2.5 px-4 text-xs font-bold flex items-center justify-center gap-1.5">
                        <span>Alur Guru Baru: Daftar Biometrik Wajah</span>
                        <svg data-collapse-chevron class="h-3.5 w-3.5 transition-transform duration-200 rotate-180" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                        </svg>
                    </button>

                    <div id="newTeacherGuide" class="collapsible-grid is-collapsed mt-2">
                        <div class="collapsible-inner">
                            <div class="rounded-2xl bg-[#F1F6F9] border border-[#9BA4B5]/35 p-3.5 text-[11px] text-[#394867] space-y-1">
                                <div class="font-bold text-[#212A3E]">3 Langkah Cepat Guru Baru:</div>
                                <div>1. Masuk dengan akun yang diberikan oleh Admin.</div>
                                <div>2. Rekam 5 sampel wajah di menu Pendaftaran Wajah.</div>
                                <div>3. Setelah disetujui TU, scan presensi harian aktif.</div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </div>
</div>
@endsection
