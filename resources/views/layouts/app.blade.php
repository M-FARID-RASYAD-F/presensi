<!DOCTYPE html>
<html lang="id" class="h-full bg-slate-100">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Sistem Presensi Wajah Guru' }} - Smart Attendance</title>

    <!-- Fonts -->
    <link rel="preconnect" href="https://fonts.bunny.net">
    <link href="https://fonts.bunny.net/css?family=instrument-sans:400,500,600,700&display=swap" rel="stylesheet" />

    <!-- Scripts & Styles via Vite -->
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    @stack('styles')
</head>
<body class="min-h-full font-sans text-slate-800 antialiased selection:bg-indigo-500 selection:text-white">
    @auth
        @php
            $navBase = 'group flex items-center gap-3 rounded-xl px-3 py-2.5 text-sm font-semibold transition-colors';
            $navActive = 'bg-indigo-600 text-white shadow-lg shadow-indigo-950/40';
            $navIdle = 'text-slate-400 hover:bg-slate-800/70 hover:text-white';
            $sectionLabel = 'px-3 pt-5 pb-2 text-[11px] font-bold uppercase tracking-wider text-slate-500';

            $roleLabel = match (auth()->user()->role) {
                'admin' => 'Administrator',
                'tu' => 'Tata Usaha',
                default => 'Guru',
            };
            $initials = collect(explode(' ', trim((string) auth()->user()->name)))
                ->filter()
                ->take(2)
                ->map(fn (string $part): string => mb_substr($part, 0, 1))
                ->implode('');
        @endphp

        <!-- Sidebar -->
        <aside id="app-sidebar"
            class="fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] -translate-x-full flex-col overflow-y-auto bg-slate-900 text-slate-300 transition-transform duration-200 ease-in-out lg:translate-x-0"
            aria-label="Navigasi utama">
            <div class="flex items-center justify-between gap-3 px-5 py-5">
                <a href="{{ route('attendance.scan') }}" class="flex min-w-0 items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-lg shadow-indigo-950/50">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 004 11m0 0a8 8 0 0012 6.928" />
                        </svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block truncate text-base font-bold leading-tight text-white">Presensi Guru</span>
                        <span class="block truncate text-xs text-slate-400">Smart Attendance System</span>
                    </span>
                </a>

                <button type="button" data-sidebar-close aria-label="Tutup navigasi"
                    class="rounded-lg p-1.5 text-slate-400 transition-colors hover:bg-slate-800 hover:text-white lg:hidden">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <nav class="flex-1 px-3 pb-4">
                <p class="{{ $sectionLabel }}">Presensi</p>
                <div class="space-y-1">
                    <a href="{{ route('attendance.scan') }}" class="{{ $navBase }} {{ request()->routeIs('attendance.scan') ? $navActive : $navIdle }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                        <span>Scan Presensi</span>
                    </a>

                    <a href="{{ route('attendance.history') }}" class="{{ $navBase }} {{ request()->routeIs('attendance.history') ? $navActive : $navIdle }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Riwayat Saya</span>
                    </a>

                    <a href="{{ route('profile.enroll-face') }}" class="{{ $navBase }} {{ request()->routeIs('profile.enroll-face*') ? $navActive : $navIdle }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M14.828 14.828a4 4 0 01-5.656 0M9 10h.01M15 10h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                        <span>Pendaftaran Wajah</span>
                    </a>
                </div>

                @if (auth()->user()->hasRole(['admin', 'tu']))
                    <p class="{{ $sectionLabel }}">Manajemen</p>
                    <div class="space-y-1">
                        <a href="{{ route('reports.index') }}" class="{{ $navBase }} {{ request()->routeIs('reports.*') ? $navActive : $navIdle }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />
                            </svg>
                            <span>Rekap Presensi</span>
                        </a>

                        <a href="{{ route('face-profiles.index') }}" class="{{ $navBase }} {{ request()->routeIs('face-profiles.*') ? $navActive : $navIdle }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                            </svg>
                            <span>Verifikasi Wajah</span>
                        </a>

                        <a href="{{ route('settings.edit') }}" class="{{ $navBase }} {{ request()->routeIs('settings.*') ? $navActive : $navIdle }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" />
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            </svg>
                            <span>Pengaturan</span>
                        </a>

                        <a href="{{ route('holidays.index') }}" class="{{ $navBase }} {{ request()->routeIs('holidays.*') ? $navActive : $navIdle }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8 7V3m8 4V3m-9 8h10M5 21h14a2 2 0 002-2V7a2 2 0 00-2-2H5a2 2 0 00-2 2v12a2 2 0 002 2z" />
                            </svg>
                            <span>Hari Libur</span>
                        </a>
                    </div>
                @endif

                @if (auth()->user()->isAdmin())
                    <p class="{{ $sectionLabel }}">Administrasi</p>
                    <div class="space-y-1">
                        <a href="{{ route('users.index') }}" class="{{ $navBase }} {{ request()->routeIs('users.*') ? $navActive : $navIdle }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0zm6 3a2 2 0 11-4 0 2 2 0 014 0zM7 10a2 2 0 11-4 0 2 2 0 014 0z" />
                            </svg>
                            <span>Pengguna</span>
                        </a>

                        <a href="{{ route('audit-logs.index') }}" class="{{ $navBase }} {{ request()->routeIs('audit-logs.*') ? $navActive : $navIdle }}">
                            <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12h6m-6 4h6m2 5H7a2 2 0 01-2-2V5a2 2 0 012-2h5.586a1 1 0 01.707.293l5.414 5.414a1 1 0 01.293.707V19a2 2 0 01-2 2z" />
                            </svg>
                            <span>Audit Log</span>
                        </a>
                    </div>
                @endif
            </nav>

            <div class="border-t border-slate-800 p-3">
                <a href="{{ route('password.edit') }}"
                    class="flex items-center gap-3 rounded-xl bg-slate-800/60 p-3 transition-colors hover:bg-slate-800">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-full bg-indigo-500/15 text-sm font-bold text-indigo-300">
                        {{ $initials !== '' ? $initials : '?' }}
                    </span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold text-white">{{ auth()->user()->name }}</span>
                        <span class="block truncate text-xs text-slate-400">{{ $roleLabel }}</span>
                        <span class="block truncate font-mono text-[11px] text-slate-500">NIP {{ auth()->user()->nip }}</span>
                    </span>
                    <svg class="h-4 w-4 shrink-0 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                    </svg>
                </a>

                <form method="POST" action="{{ route('logout') }}" class="mt-2">
                    @csrf
                    <button type="submit"
                        class="flex w-full items-center justify-center gap-2 rounded-xl border border-slate-800 px-3 py-2.5 text-xs font-semibold text-slate-400 transition-colors hover:border-red-500/40 hover:bg-red-500/10 hover:text-red-300">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 16l4-4m0 0l-4-4m4 4H7m6 4v1a3 3 0 01-3 3H6a3 3 0 01-3-3V7a3 3 0 013-3h4a3 3 0 013 3v1" />
                        </svg>
                        <span>Keluar</span>
                    </button>
                </form>
            </div>
        </aside>

        <!-- Overlay for mobile drawer -->
        <div id="app-sidebar-overlay" class="fixed inset-0 z-40 hidden bg-slate-900/60 backdrop-blur-sm lg:hidden"></div>

        <div class="flex min-h-screen flex-col lg:pl-72">
            <!-- Mobile top bar -->
            <header class="sticky top-0 z-30 flex h-16 items-center justify-between gap-3 border-b border-slate-200 bg-white/95 px-4 backdrop-blur lg:hidden">
                <div class="flex min-w-0 items-center gap-2">
                    <button type="button" data-sidebar-toggle aria-controls="app-sidebar" aria-expanded="false" aria-label="Buka navigasi"
                        class="rounded-lg p-2 text-slate-600 transition-colors hover:bg-slate-100 hover:text-slate-900">
                        <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                        </svg>
                    </button>
                    <a href="{{ route('attendance.scan') }}" class="flex min-w-0 items-center gap-2">
                        <span class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-600 text-white">
                            <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 004 11m0 0a8 8 0 0012 6.928" />
                            </svg>
                        </span>
                        <span class="truncate text-sm font-bold text-slate-900">Presensi Guru</span>
                    </a>
                </div>

                <a href="{{ route('password.edit') }}" aria-label="Akun saya"
                    class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-indigo-50 text-xs font-bold text-indigo-700 ring-1 ring-indigo-100">
                    {{ $initials !== '' ? $initials : '?' }}
                </a>
            </header>

            <main class="flex-1 px-4 py-6 sm:px-6 lg:px-8 lg:py-8">
                <div class="mx-auto w-full max-w-6xl">
                    @if (session('status'))
                        <div class="mb-6 flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-4 text-sm text-emerald-800">
                            <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                            </svg>
                            <span>{{ session('status') }}</span>
                        </div>
                    @endif

                    @if ($errors->any())
                        <div class="mb-6 rounded-2xl border border-red-200 bg-red-50 px-5 py-4 text-sm text-red-800">
                            <div class="mb-1 font-semibold">Terjadi kesalahan pada data yang dikirim:</div>
                            <ul class="list-inside list-disc space-y-0.5">
                                @foreach ($errors->all() as $error)
                                    <li>{{ $error }}</li>
                                @endforeach
                            </ul>
                        </div>
                    @endif

                    {{ $slot ?? '' }}
                    @yield('content')
                </div>
            </main>

            <footer class="border-t border-slate-200 bg-white py-4 text-center text-xs text-slate-400">
                &copy; {{ date('Y') }} Smart Teacher Attendance System &bull; Versi 1.0.0
            </footer>
        </div>

        <script>
            (() => {
                const sidebar = document.getElementById('app-sidebar');
                const overlay = document.getElementById('app-sidebar-overlay');
                const toggles = document.querySelectorAll('[data-sidebar-toggle]');
                const closers = document.querySelectorAll('[data-sidebar-close]');

                if (!sidebar || !overlay) {
                    return;
                }

                const open = () => {
                    sidebar.classList.remove('-translate-x-full');
                    overlay.classList.remove('hidden');
                    document.body.classList.add('overflow-hidden');
                    toggles.forEach((toggle) => toggle.setAttribute('aria-expanded', 'true'));
                };

                const close = () => {
                    sidebar.classList.add('-translate-x-full');
                    overlay.classList.add('hidden');
                    document.body.classList.remove('overflow-hidden');
                    toggles.forEach((toggle) => toggle.setAttribute('aria-expanded', 'false'));
                };

                toggles.forEach((toggle) => toggle.addEventListener('click', open));
                closers.forEach((closer) => closer.addEventListener('click', close));
                overlay.addEventListener('click', close);

                document.addEventListener('keydown', (event) => {
                    if (event.key === 'Escape') {
                        close();
                    }
                });

                window.addEventListener('resize', () => {
                    if (window.innerWidth >= 1024) {
                        close();
                    }
                });
            })();
        </script>
    @else
        <div class="flex min-h-screen flex-col">
            <header class="border-b border-slate-200 bg-white">
                <div class="mx-auto flex h-16 max-w-6xl items-center px-4 sm:px-6 lg:px-8">
                    <a href="{{ route('login') }}" class="flex items-center gap-3">
                        <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-indigo-600 text-white shadow-md shadow-indigo-100">
                            <svg class="h-6 w-6" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 11c0 3.517-1.009 6.799-2.753 9.571m-3.44-2.04l.054-.09A13.916 13.916 0 008 11a4 4 0 118 0c0 1.017-.07 2.019-.203 3m-2.118 6.844A21.88 21.88 0 0015.171 17m3.839 1.132c.645-2.266.99-4.659.99-7.132A8 8 0 004 11m0 0a8 8 0 0012 6.928" />
                            </svg>
                        </span>
                        <span>
                            <span class="block text-base font-bold leading-tight text-slate-900">Presensi Guru</span>
                            <span class="block text-xs text-slate-500">Smart Attendance System</span>
                        </span>
                    </a>
                </div>
            </header>

            <main class="flex-1 px-4 py-10 sm:px-6 lg:px-8">
                <div class="mx-auto w-full max-w-6xl">
                    {{ $slot ?? '' }}
                    @yield('content')
                </div>
            </main>

            <footer class="border-t border-slate-200 bg-white py-4 text-center text-xs text-slate-400">
                &copy; {{ date('Y') }} Smart Teacher Attendance System &bull; Versi 1.0.0
            </footer>
        </div>
    @endauth

    @stack('scripts')
</body>
</html>
