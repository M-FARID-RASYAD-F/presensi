@php
    $user = auth()->user();
    $tabs = [];

    if ($user?->hasRole(['admin', 'tu'])) {
        $tabs[] = [
            'label' => 'Rekap & Riwayat',
            'route' => route('reports.index'),
            'active' => request()->routeIs('reports.*'),
        ];
        $tabs[] = [
            'label' => 'Verifikasi Wajah',
            'route' => route('face-profiles.index'),
            'active' => request()->routeIs('face-profiles.*'),
        ];
    } else {
        $tabs[] = [
            'label' => 'Scan Presensi',
            'route' => route('attendance.scan'),
            'active' => request()->routeIs('attendance.scan'),
        ];
        $tabs[] = [
            'label' => 'Riwayat Saya',
            'route' => route('attendance.history'),
            'active' => request()->routeIs('attendance.history'),
        ];
    }

    if ($user?->isAdmin()) {
        $tabs[] = [
            'label' => 'Pengguna',
            'route' => route('users.index'),
            'active' => request()->routeIs('users.*'),
        ];
    }

    if ($user?->hasRole(['admin', 'tu'])) {
        $tabs[] = [
            'label' => 'Hari Libur',
            'route' => route('holidays.index'),
            'active' => request()->routeIs('holidays.*'),
        ];
    }

    if ($user?->isAdmin()) {
        $tabs[] = [
            'label' => 'Audit Log',
            'route' => route('audit-logs.index'),
            'active' => request()->routeIs('audit-logs.*'),
        ];
    }

    $tabs[] = [
        'label' => 'Daftar Wajah',
        'route' => route('profile.enroll-face'),
        'active' => request()->routeIs('profile.enroll-face*'),
    ];
@endphp

<nav aria-label="Sub navigasi halaman" class="inline-flex max-w-full flex-wrap items-center gap-1 rounded-2xl bg-[#F1F6F9] p-1 border border-[#9BA4B5]/25">
    @foreach ($tabs as $tab)
        <a href="{{ $tab['route'] }}"
            class="rounded-xl px-3.5 py-1.5 text-xs font-semibold transition-all duration-200 {{ $tab['active'] ? 'bg-white text-[#212A3E] shadow-sm shadow-[#212A3E]/10 font-bold' : 'text-[#394867] hover:text-[#212A3E] hover:bg-white/60' }}">
            {{ $tab['label'] }}
        </a>
    @endforeach
</nav>
