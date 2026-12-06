<!DOCTYPE html>
<html lang="id" class="h-full bg-[#F1F6F9]">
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
<body class="min-h-full bg-[#F1F6F9] font-sans text-[#212A3E] antialiased selection:bg-[#394867] selection:text-white">
    @auth
        @php
            $authUser = auth()->user();
            $roleLabel = match ($authUser->role) {
                'admin' => 'Administrator',
                'tu' => 'Tata Usaha',
                default => 'Guru',
            };
            $initials = collect(explode(' ', trim((string) $authUser->name)))
                ->filter()
                ->take(2)
                ->map(fn (string $part): string => mb_substr($part, 0, 1))
                ->implode('');
            $initials = $initials !== '' ? mb_strtoupper($initials) : '?';

            // FigCraft Left Curved Nav Rail items (exact top-to-bottom silhouette + role-aware links)
            $railNavItems = [
                [
                    'label' => 'Dashboard Utama',
                    'route' => route('dashboard'),
                    'active' => request()->routeIs('dashboard'),
                    'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.9" d="M12 13l3.5-3.5M4.5 16.5a8.5 8.5 0 1115 0" /><circle cx="12" cy="14" r="1.5" fill="currentColor" stroke="none" />',
                ],
                [
                    'label' => 'Scan Presensi Wajah',
                    'route' => route('attendance.scan'),
                    'active' => request()->routeIs('attendance.scan'),
                    'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M7 3H5a2 2 0 00-2 2v2m14-4h2a2 2 0 012 2v2M3 17v2a2 2 0 002 2h2m10 0h2a2 2 0 002-2v-2M9 10h.01M15 10h.01M9.5 14a3.5 3.5 0 005 0" />',
                ],
                [
                    'label' => 'Riwayat Saya',
                    'route' => route('attendance.history'),
                    'active' => request()->routeIs('attendance.history'),
                    'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12h6m-6 4h4M7 3h7l5 5v11a2 2 0 01-2 2H7a2 2 0 01-2-2V5a2 2 0 012-2z" />',
                ],
                [
                    'label' => 'Daftar Wajah',
                    'route' => route('profile.enroll-face'),
                    'active' => request()->routeIs('profile.enroll-face*'),
                    'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5.121 17.804A13.937 13.937 0 0112 16c2.5 0 4.847.655 6.879 1.804M15 10a3 3 0 11-6 0 3 3 0 016 0z" />',
                ],
            ];

            if ($authUser->hasRole(['admin', 'tu'])) {
                $railNavItems[] = [
                    'label' => 'Rekap Presensi',
                    'route' => route('reports.index'),
                    'active' => request()->routeIs('reports.*'),
                    'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 19v-6a2 2 0 00-2-2H5a2 2 0 00-2 2v6a2 2 0 002 2h2a2 2 0 002-2zm0 0V9a2 2 0 012-2h2a2 2 0 012 2v10m-6 0a2 2 0 002 2h2a2 2 0 002-2m0 0V5a2 2 0 012-2h2a2 2 0 012 2v14a2 2 0 01-2 2h-2a2 2 0 01-2-2z" />',
                ];
                $railNavItems[] = [
                    'label' => 'Verifikasi Profil Wajah',
                    'route' => route('face-profiles.index'),
                    'active' => request()->routeIs('face-profiles.*'),
                    'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />',
                ];
            }

            if ($authUser->isAdmin()) {
                $railNavItems[] = [
                    'label' => 'Manajemen Pengguna',
                    'route' => route('users.index'),
                    'active' => request()->routeIs('users.*', 'audit-logs.*'),
                    'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z" />',
                ];
            }

            $bottomNavItem = $authUser->hasRole(['admin', 'tu'])
                ? [
                    'label' => 'Pengaturan & Libur',
                    'route' => route('settings.edit'),
                    'active' => request()->routeIs('settings.*', 'holidays.*'),
                    'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M10.325 4.317c.426-1.756 2.924-1.756 3.35 0a1.724 1.724 0 002.573 1.066c1.543-.94 3.31.826 2.37 2.37a1.724 1.724 0 001.065 2.572c1.756.426 1.756 2.924 0 3.35a1.724 1.724 0 00-1.066 2.573c.94 1.543-.826 3.31-2.37 2.37a1.724 1.724 0 00-2.572 1.065c-.426 1.756-2.924 1.756-3.35 0a1.724 1.724 0 00-2.573-1.066c-1.543.94-3.31-.826-2.37-2.37a1.724 1.724 0 00-1.065-2.572c-1.756-.426-1.756-2.924 0-3.35a1.724 1.724 0 001.066-2.573c-.94-1.543.826-3.31 2.37-2.37.996.608 2.296.07 2.572-1.065z" /><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />',
                ]
                : [
                    'label' => 'Ganti Kata Sandi',
                    'route' => route('password.edit'),
                    'active' => request()->routeIs('password.*'),
                    'icon' => '<path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />',
                ];

            // Compute seamless curved rail height matching exact FigCraft S-curves (104px top & bottom shoulders)
            $itemCount = count($railNavItems);
            $railHeight = max(500, 290 + ($itemCount * 50));
            $railStraightEnd = $railHeight - 104;
            $railCurveBtm1 = $railHeight - 54;
            $railCurveBtm2 = $railHeight - 48;

            $pendingFaceAlerts = $pendingFaceAlerts ?? 0;
            $hasAlertDot = $pendingFaceAlerts > 0 || (! $authUser->isFaceApproved());
            $passwordModalHasErrors = $errors->hasAny(['current_password', 'password', 'password_confirmation']) && ! request()->routeIs('password.edit', 'users.*', 'login');
        @endphp

        <!-- Mobile Slide-Over Sidebar Drawer -->
        <aside id="app-sidebar"
            class="fixed inset-y-0 left-0 z-50 flex w-72 max-w-[85vw] -translate-x-full flex-col overflow-y-auto bg-[#212A3E] text-[#F1F6F9] transition-transform duration-200 ease-in-out lg:hidden"
            aria-label="Navigasi utama">
            <div class="flex items-center justify-between gap-3 px-5 py-5 border-b border-white/10">
                <a href="{{ route('dashboard') }}" class="flex min-w-0 items-center gap-3">
                    <span class="flex h-10 w-10 shrink-0 items-center justify-center rounded-xl bg-gradient-to-br from-[#394867] to-[#2B3752] text-white shadow-md">
                        <svg class="h-5 w-5" viewBox="0 0 22 22" fill="currentColor">
                            <path d="M11 0L22 22L14.3 22L11 14.3L5.5 22L0 22L11 0Z" />
                        </svg>
                    </span>
                    <span class="min-w-0">
                        <span class="block truncate text-base font-bold leading-tight text-white">Presensi Guru</span>
                        <span class="block truncate text-xs text-[#9BA4B5]">Smart Attendance</span>
                    </span>
                </a>
                <button type="button" data-sidebar-close aria-label="Tutup navigasi"
                    class="rounded-lg p-1.5 text-[#9BA4B5] transition-colors hover:bg-white/10 hover:text-white">
                    <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                    </svg>
                </button>
            </div>

            <nav class="flex-1 px-3 py-4 space-y-1.5">
                @foreach ($railNavItems as $item)
                    <a href="{{ $item['route'] }}"
                        class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-semibold transition-colors {{ $item['active'] ? 'bg-[#394867] text-white shadow-md' : 'text-[#9BA4B5] hover:bg-white/10 hover:text-white' }}">
                        <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">{!! $item['icon'] !!}</svg>
                        <span>{{ $item['label'] }}</span>
                    </a>
                @endforeach

                <a href="{{ $bottomNavItem['route'] }}"
                    class="flex items-center gap-3 rounded-xl px-3.5 py-2.5 text-sm font-semibold transition-colors {{ $bottomNavItem['active'] ? 'bg-[#394867] text-white shadow-md' : 'text-[#9BA4B5] hover:bg-white/10 hover:text-white' }}">
                    <svg class="h-5 w-5 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">{!! $bottomNavItem['icon'] !!}</svg>
                    <span>{{ $bottomNavItem['label'] }}</span>
                </a>
            </nav>

            <div class="border-t border-white/10 p-4 space-y-2">
                <a href="{{ route('password.edit') }}" class="flex items-center gap-3 rounded-xl bg-white/5 p-3 hover:bg-white/10 transition-colors">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-full bg-[#394867] text-xs font-bold text-white">{{ $initials }}</span>
                    <span class="min-w-0 flex-1">
                        <span class="block truncate text-sm font-semibold text-white">{{ $authUser->name }}</span>
                        <span class="block truncate text-xs text-[#9BA4B5]">{{ $roleLabel }} &bull; {{ $authUser->nip }}</span>
                    </span>
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="w-full rounded-xl border border-red-400/30 bg-red-500/10 py-2 text-xs font-semibold text-red-200 hover:bg-red-500/20 transition-colors">
                        Keluar
                    </button>
                </form>
            </div>
        </aside>
        <div id="app-sidebar-overlay" class="fixed inset-0 z-40 hidden bg-[#212A3E]/45 backdrop-blur-xs lg:hidden"></div>

        <!-- Centered Desktop Shell with Floating Left Curved Nav Rail (Exact FigCraft Geometry) -->
        <div class="mx-auto max-w-[1380px] lg:py-6 lg:px-6">
            <div class="relative flex items-start">
                <!-- FigCraft Curved Floating Left Rail -->
                <aside aria-label="Menu utama"
                    class="hidden lg:flex w-[71px] shrink-0 sticky top-20 z-20 -mr-[1px] flex-col items-center justify-between select-none"
                    style="height: {{ $railHeight }}px;">
                    <!-- Exact FigCraft Curved SVG Backdrop -->
                    <svg class="nav-rail-svg pointer-events-none absolute inset-0 h-full w-full"
                        viewBox="0 0 71 {{ $railHeight }}" fill="none" preserveAspectRatio="none" aria-hidden="true">
                        <defs>
                            <linearGradient id="figcraftRailGrad" x1="0" y1="0" x2="71" y2="{{ $railHeight }}" gradientUnits="userSpaceOnUse">
                                <stop offset="0%" stop-color="#F1F6F9" />
                                <stop offset="100%" stop-color="#E6EEF4" />
                            </linearGradient>
                        </defs>
                        <path
                            d="M71 0 C71 48 0 54 0 104 L0 {{ $railStraightEnd }} C0 {{ $railCurveBtm1 }} 71 {{ $railCurveBtm2 }} 71 {{ $railHeight }} Z"
                            fill="url(#figcraftRailGrad)"
                        />
                        <path
                            d="M71 0 C71 48 0 54 0 104 L0 {{ $railStraightEnd }} C0 {{ $railCurveBtm1 }} 71 {{ $railCurveBtm2 }} 71 {{ $railHeight }}"
                            stroke="#FFFFFF" stroke-width="1.3" fill="none"
                        />
                    </svg>

                    <!-- Rail Content (Brand Emblem + Primary Nav + Bottom Settings) -->
                    <div class="relative z-10 flex h-full w-full flex-col items-center justify-between pt-[70px] pb-[68px]">
                        <!-- Top Brand Logo Emblem -->
                        <a href="{{ route('dashboard') }}" aria-label="Dashboard Presensi Guru"
                            class="group relative flex h-[42px] w-[42px] items-center justify-center rounded-[12px] transition-transform duration-200 hover:scale-105">
                            <svg class="h-[22px] w-[22px]" viewBox="0 0 22 22" fill="none" aria-hidden="true">
                                <defs>
                                    <linearGradient id="brandPrismGrad" x1="0" y1="0" x2="22" y2="22" gradientUnits="userSpaceOnUse">
                                        <stop offset="0%" stop-color="#394867" />
                                        <stop offset="100%" stop-color="#212A3E" />
                                    </linearGradient>
                                </defs>
                                <path d="M11 0L22 22L14.3 22L11 14.3L5.5 22L0 22L11 0Z" fill="url(#brandPrismGrad)" />
                            </svg>
                            <span class="rail-tooltip absolute left-14 top-1/2 z-50 whitespace-nowrap rounded-lg bg-[#212A3E] px-2.5 py-1 text-xs font-semibold text-[#F1F6F9] shadow-lg">
                                Smart Attendance
                            </span>
                        </a>

                        <!-- Center Navigation Icons -->
                        <nav class="flex flex-col items-center gap-3">
                            @foreach ($railNavItems as $item)
                                <a href="{{ $item['route'] }}"
                                    aria-label="{{ $item['label'] }}"
                                    class="group relative flex h-[40px] w-[42px] items-center justify-center rounded-[12px] transition-all duration-200 {{ $item['active'] ? 'nav-rail-btn-active' : 'nav-rail-btn-idle hover:-translate-y-0.5' }}">
                                    <svg class="h-[18px] w-[18px]" fill="none" stroke="currentColor" viewBox="0 0 24 24">{!! $item['icon'] !!}</svg>
                                    <span class="rail-tooltip absolute left-14 top-1/2 z-50 whitespace-nowrap rounded-lg bg-[#212A3E] px-2.5 py-1 text-xs font-semibold text-[#F1F6F9] shadow-lg">
                                        {{ $item['label'] }}
                                    </span>
                                </a>
                            @endforeach
                        </nav>

                        <!-- Bottom Settings / Account Gear -->
                        <a href="{{ $bottomNavItem['route'] }}"
                            aria-label="{{ $bottomNavItem['label'] }}"
                            class="group relative flex h-[40px] w-[42px] items-center justify-center rounded-[12px] transition-all duration-200 {{ $bottomNavItem['active'] ? 'nav-rail-btn-active' : 'nav-rail-btn-idle hover:-translate-y-0.5' }}">
                            <svg class="h-[19px] w-[19px]" fill="none" stroke="currentColor" viewBox="0 0 24 24">{!! $bottomNavItem['icon'] !!}</svg>
                            <span class="rail-tooltip absolute left-14 top-1/2 z-50 whitespace-nowrap rounded-lg bg-[#212A3E] px-2.5 py-1 text-xs font-semibold text-[#F1F6F9] shadow-lg">
                                {{ $bottomNavItem['label'] }}
                            </span>
                        </a>
                    </div>
                </aside>

                <!-- Main App Window Shell -->
                <div class="app-shell flex-1 min-w-0 min-h-screen lg:min-h-[calc(100vh-3rem)] lg:rounded-[28px] flex flex-col overflow-x-clip">
                    <!-- Top Header Row: Page Title Slot (Left) + Search & Utilities (Right) -->
                    <header class="px-5 pt-5 pb-4 sm:px-9 sm:pt-7 flex flex-col gap-4 md:flex-row md:items-start md:justify-between">
                        <!-- Mobile Bar + Desktop Page Title -->
                        <div class="flex items-start gap-3 min-w-0">
                            <button type="button" data-sidebar-toggle aria-controls="app-sidebar" aria-expanded="false" aria-label="Buka navigasi"
                                class="mt-0.5 rounded-xl bg-white p-2 text-[#394867] shadow-sm border border-[#9BA4B5]/30 hover:text-[#212A3E] transition-colors lg:hidden">
                                <svg class="h-5 w-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M4 6h16M4 12h16M4 18h16" />
                                </svg>
                            </button>

                            <div class="min-w-0">
                                @hasSection('page-header')
                                    @yield('page-header')
                                @else
                                    <h1 class="text-xl sm:text-2xl font-extrabold text-[#212A3E] tracking-tight">{{ $title ?? 'Presensi Guru' }}</h1>
                                    <p class="mt-0.5 text-xs text-[#394867]">{{ $authUser->name }} &bull; {{ $roleLabel }}</p>
                                @endif
                            </div>
                        </div>

                        <!-- Right Global Utility Bar (Search + ? + Bell + Avatar BS) -->
                        <div class="flex items-center gap-2.5 shrink-0 self-end md:self-auto">
                            <!-- Search Box -->
                            <div class="relative hidden sm:block">
                                @if ($authUser->hasRole(['admin', 'tu']))
                                    <form method="GET" action="{{ route('reports.index') }}" class="relative">
                                        <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-[#394867]">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                            </svg>
                                        </span>
                                        <input type="text" name="search" data-global-search
                                            value="{{ request()->routeIs('reports.*') ? request()->query('search', '') : '' }}"
                                            placeholder="Cari guru atau NIP..."
                                            class="w-56 md:w-64 rounded-xl bg-white py-2.5 pl-10 pr-4 text-xs text-[#212A3E] placeholder-[#9BA4B5] border border-[#9BA4B5]/30 shadow-sm shadow-[#212A3E]/5 focus:outline-none focus:border-[#394867] focus:ring-2 focus:ring-[#394867]/15 transition-all" />
                                    </form>
                                @else
                                    <div class="relative">
                                        <span class="pointer-events-none absolute inset-y-0 left-3.5 flex items-center text-[#394867]">
                                            <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 21l-6-6m2-5a7 7 0 11-14 0 7 7 0 0114 0z" />
                                            </svg>
                                        </span>
                                        <input type="text" data-global-search placeholder="Cari halaman cepat ( / )..."
                                            class="w-52 md:w-60 rounded-xl bg-white py-2.5 pl-10 pr-4 text-xs text-[#212A3E] placeholder-[#9BA4B5] border border-[#9BA4B5]/30 shadow-sm shadow-[#212A3E]/5 focus:outline-none focus:border-[#394867] focus:ring-2 focus:ring-[#394867]/15 transition-all" />
                                    </div>
                                @endif

                                <!-- Quick Navigation Suggestions -->
                                <div id="globalSearchSuggestions"
                                    class="popover-panel absolute right-0 top-12 z-40 w-64 rounded-2xl bg-white p-2 border border-[#9BA4B5]/30 shadow-xl shadow-[#212A3E]/12">
                                    <div class="px-2.5 py-1 text-[10px] font-bold uppercase tracking-wider text-[#9BA4B5]">Navigasi Cepat</div>
                                    @foreach ($railNavItems as $sItem)
                                        <a href="{{ $sItem['route'] }}" data-search-item data-search-text="{{ $sItem['label'] }}"
                                            class="flex items-center gap-2.5 rounded-xl px-2.5 py-2 text-xs font-semibold text-[#394867] hover:bg-[#F1F6F9] hover:text-[#212A3E] transition-colors">
                                            <svg class="h-4 w-4 shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">{!! $sItem['icon'] !!}</svg>
                                            <span>{{ $sItem['label'] }}</span>
                                        </a>
                                    @endforeach
                                </div>
                            </div>

                            <!-- Help Button & Popover -->
                            <div class="relative">
                                <button type="button" data-popover-trigger="helpPopover" aria-expanded="false" aria-label="Bantuan sistem"
                                    class="flex h-9 w-9 items-center justify-center rounded-full bg-white text-[#394867] border border-[#9BA4B5]/30 shadow-sm shadow-[#212A3E]/5 hover:text-[#212A3E] hover:border-[#394867]/40 transition-all">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M8.228 9c.549-1.165 2.03-2 3.772-2 2.21 0 4 1.343 4 3 0 1.4-1.278 2.575-3.006 2.907-.542.104-.994.54-.994 1.093m0 3h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                </button>
                                <div id="helpPopover"
                                    class="popover-panel absolute right-0 top-11 z-40 w-72 rounded-2xl bg-white p-4 border border-[#9BA4B5]/30 shadow-xl shadow-[#212A3E]/12">
                                    <div class="text-xs font-bold text-[#212A3E]">Panduan Presensi Cepat</div>
                                    <ul class="mt-2 space-y-1.5 text-[11px] text-[#394867]">
                                        <li>&bull; Pastikan GPS aktif dalam radius sekolah saat pemindaian.</li>
                                        <li>&bull; Berkedip alami 1&times; di dalam oval kamera untuk liveness check.</li>
                                        <li>&bull; Tekan <kbd class="rounded bg-[#F1F6F9] px-1.5 py-0.5 font-mono text-[10px] text-[#212A3E]">/</kbd> untuk fokus ke pencarian cepat.</li>
                                    </ul>
                                </div>
                            </div>

                            <!-- Notification Bell Button & Popover -->
                            <div class="relative">
                                <button type="button" data-popover-trigger="notifPopover" aria-expanded="false" aria-label="Notifikasi"
                                    class="relative flex h-9 w-9 items-center justify-center rounded-full bg-white text-[#394867] border border-[#9BA4B5]/30 shadow-sm shadow-[#212A3E]/5 hover:text-[#212A3E] hover:border-[#394867]/40 transition-all">
                                    <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 17h5l-1.405-1.405A2.032 2.032 0 0118 14.158V11a6.002 6.002 0 00-4-5.659V5a2 2 0 10-4 0v.341C7.67 6.165 6 8.388 6 11v3.159c0 .538-.214 1.055-.595 1.436L4 17h5m6 0v1a3 3 0 11-6 0v-1m6 0H9" />
                                    </svg>
                                    @if ($hasAlertDot)
                                        <span class="absolute right-1.5 top-1.5 flex h-2 w-2">
                                            <span class="animate-ping absolute inline-flex h-full w-full rounded-full bg-red-400 opacity-75"></span>
                                            <span class="relative inline-flex rounded-full h-2 w-2 bg-red-500"></span>
                                        </span>
                                    @endif
                                </button>
                                <div id="notifPopover"
                                    class="popover-panel absolute right-0 top-11 z-40 w-72 rounded-2xl bg-white p-4 border border-[#9BA4B5]/30 shadow-xl shadow-[#212A3E]/12 space-y-2.5">
                                    <div class="flex items-center justify-between">
                                        <span class="text-xs font-bold text-[#212A3E]">Notifikasi Sistem</span>
                                        <span class="rounded-full bg-[#F1F6F9] px-2 py-0.5 text-[10px] font-semibold text-[#394867]">Live</span>
                                    </div>
                                    @if ($authUser->hasRole(['admin', 'tu']) && $pendingFaceAlerts > 0)
                                        <a href="{{ route('face-profiles.index', ['status' => 'pending']) }}"
                                            class="block rounded-xl bg-[#F1F6F9] p-3 hover:bg-[#E6EEF4] transition-colors">
                                            <div class="text-xs font-bold text-[#212A3E]">{{ $pendingFaceAlerts }} Profil Wajah Menunggu</div>
                                            <div class="text-[11px] text-[#394867] mt-0.5">Klik untuk meninjau &amp; menyetujui pendaftaran guru.</div>
                                        </a>
                                    @endif
                                    @unless ($authUser->isFaceApproved())
                                        <a href="{{ route('profile.enroll-face') }}"
                                            class="block rounded-xl bg-amber-50 border border-amber-200 p-3 hover:bg-amber-100/70 transition-colors">
                                            <div class="text-xs font-bold text-amber-900">Status Biometrik Wajah</div>
                                            <div class="text-[11px] text-amber-800 mt-0.5">Profil wajah Anda belum disetujui untuk presensi.</div>
                                        </a>
                                    @else
                                        <div class="rounded-xl bg-emerald-50 border border-emerald-200 p-3">
                                            <div class="text-xs font-bold text-emerald-900">Biometrik Aktif</div>
                                            <div class="text-[11px] text-emerald-700 mt-0.5">Akun Anda siap melakukan scan presensi wajah.</div>
                                        </div>
                                    @endunless
                                </div>
                            </div>

                            <!-- User Avatar Circle -> Opens Modal Ganti Kata Sandi & Logout -->
                            <button type="button" data-modal-open="passwordModal" aria-label="Menu akun dan ganti kata sandi"
                                class="relative flex h-9 w-9 items-center justify-center rounded-full bg-gradient-to-br from-[#394867] to-[#212A3E] text-xs font-bold text-white shadow-md shadow-[#212A3E]/20 ring-2 ring-white hover:scale-105 transition-transform">
                                {{ $initials }}
                                <span class="absolute -bottom-0.5 -right-0.5 h-2.5 w-2.5 rounded-full bg-emerald-500 ring-2 ring-white"></span>
                            </button>
                        </div>
                    </header>

                    <!-- Main Content Body -->
                    <main class="flex-1 px-5 pb-8 pt-1 sm:px-9">
                        <div class="w-full space-y-5">
                            @if (session('status'))
                                <div class="anim-enter flex items-start gap-3 rounded-2xl border border-emerald-200 bg-emerald-50 px-5 py-3.5 text-xs sm:text-sm text-emerald-800 shadow-sm">
                                    <svg class="mt-0.5 h-5 w-5 shrink-0 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                                    </svg>
                                    <span>{{ session('status') }}</span>
                                </div>
                            @endif

                            @if ($errors->any())
                                <div class="anim-enter rounded-2xl border border-red-200 bg-red-50 px-5 py-3.5 text-xs sm:text-sm text-red-800 shadow-sm">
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

                    <footer class="border-t border-[#9BA4B5]/20 px-5 py-4 sm:px-9 text-center text-xs text-[#9BA4B5]">
                        &copy; {{ date('Y') }} Smart Teacher Attendance System &bull; Versi 1.0.0
                    </footer>
                </div>
            </div>
        </div>

        <!-- 12 - Modal Ganti Kata Sandi & Logout -->
        <div id="passwordModal" data-modal data-auto-open="{{ $passwordModalHasErrors ? 'true' : 'false' }}" aria-hidden="true"
            class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
            <div data-modal-backdrop class="anim-backdrop fixed inset-0 bg-[#212A3E]/45 backdrop-blur-xs"></div>

            <div class="anim-modal-panel relative z-10 w-full max-w-md overflow-hidden rounded-[24px] bg-white border border-[#9BA4B5]/40 shadow-2xl shadow-[#212A3E]/25">
                <div class="panel-navy-gradient px-6 py-6 text-center text-white relative">
                    <button type="button" data-modal-close aria-label="Tutup modal"
                        class="absolute right-4 top-4 rounded-full p-1.5 text-[#F1F6F9]/80 hover:bg-white/10 hover:text-white transition-colors">
                        <svg class="h-4 w-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12" />
                        </svg>
                    </button>
                    <div class="mx-auto mb-3 flex h-12 w-12 items-center justify-center rounded-full bg-white/15 ring-4 ring-white/10">
                        <svg class="h-5 w-5 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 7a2 2 0 012 2m4 0a6 6 0 01-7.743 5.743L11 17H9v2H7v2H4a1 1 0 01-1-1v-2.586a1 1 0 01.293-.707l5.964-5.964A6 6 0 1121 9z" />
                        </svg>
                    </div>
                    <h2 class="text-lg font-bold tracking-tight">Ganti Kata Sandi</h2>
                    <p class="mt-0.5 text-xs text-[#F1F6F9]">{{ $authUser->name }} &bull; NIP {{ $authUser->nip }}</p>
                </div>

                <div class="p-6 space-y-4">
                    <form method="POST" action="{{ route('password.update') }}" class="space-y-4">
                        @csrf
                        @method('PUT')

                        <div>
                            <label for="modal_current_password" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">Kata Sandi Saat Ini</label>
                            <input type="password" id="modal_current_password" name="current_password" required autocomplete="current-password"
                                placeholder="••••••••••"
                                class="input-ice w-full rounded-xl px-3.5 py-2.5 text-sm">
                        </div>

                        <div>
                            <label for="modal_new_password" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">Kata Sandi Baru (Min 8 Karakter)</label>
                            <input type="password" id="modal_new_password" name="password" required autocomplete="new-password"
                                placeholder="••••••••••••"
                                class="input-ice w-full rounded-xl px-3.5 py-2.5 text-sm">
                        </div>

                        <div>
                            <label for="modal_confirm_password" class="block text-[11px] font-bold uppercase tracking-wider text-[#394867] mb-1.5">Konfirmasi Kata Sandi Baru</label>
                            <input type="password" id="modal_confirm_password" name="password_confirmation" required autocomplete="new-password"
                                placeholder="••••••••••••"
                                class="input-ice w-full rounded-xl px-3.5 py-2.5 text-sm">
                            <p class="mt-1 text-[11px] text-[#9BA4B5]">Gunakan kombinasi huruf dan angka yang tidak dipakai di layanan lain.</p>
                        </div>

                        <div class="grid grid-cols-2 gap-3 pt-1">
                            <button type="button" data-modal-close class="btn-ice-secondary rounded-xl py-2.5 text-xs font-bold">
                                Batal
                            </button>
                            <button type="submit" class="btn-navy-gradient rounded-xl py-2.5 text-xs font-bold text-white">
                                Perbarui Kata Sandi
                            </button>
                        </div>
                    </form>

                    <form method="POST" action="{{ route('logout') }}" class="pt-1">
                        @csrf
                        <button type="submit"
                            class="w-full rounded-xl border border-red-200 bg-red-50 py-2.5 text-xs font-bold text-red-600 hover:bg-red-100 transition-colors">
                            Keluar dari Akun (Logout)
                        </button>
                    </form>
                </div>
            </div>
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
        <div class="min-h-screen bg-[#F1F6F9] flex flex-col justify-center">
            <main class="flex-1 flex items-center justify-center px-4 py-6 sm:px-6 lg:px-8">
                <div class="mx-auto w-full max-w-6xl">
                    {{ $slot ?? '' }}
                    @yield('content')
                </div>
            </main>
        </div>
    @endauth

    @stack('scripts')
</body>
</html>
