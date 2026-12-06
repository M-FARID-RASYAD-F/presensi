@extends('layouts.app', ['title' => 'Scan Presensi Wajah'])

@section('page-header')
    <div class="flex flex-wrap items-center gap-2.5">
        <h1 class="text-xl sm:text-2xl font-extrabold text-[#212A3E] tracking-tight">Presensi Wajah Guru</h1>
        @if (! $hasFaceProfile)
            <span class="inline-flex items-center px-3 py-0.5 rounded-full text-xs font-bold bg-red-100 text-red-700 border border-red-200">
                Wajah Belum Terdaftar
            </span>
        @elseif (! $isFaceApproved)
            <span class="inline-flex items-center px-3 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">
                Menunggu Verifikasi Wajah
            </span>
        @elseif ($todayAttendance && $todayAttendance->check_out_time)
            <span class="inline-flex items-center px-3 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 border border-emerald-200">
                Selesai Hari Ini
            </span>
        @elseif ($todayAttendance)
            <span class="inline-flex items-center px-3 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-700 border border-blue-200">
                Sudah Masuk (Menunggu Pulang)
            </span>
        @else
            <span class="inline-flex items-center px-3 py-0.5 rounded-full text-xs font-bold bg-[#F1F6F9] text-[#394867] border border-[#9BA4B5]/50">
                Belum Presensi Masuk
            </span>
        @endif
    </div>
    <p class="mt-0.5 text-xs text-[#394867]">
        <span class="font-bold text-[#212A3E]">{{ $user->name }}</span> &bull; NIP <span class="font-mono">{{ $user->nip }}</span>
        &bull; Masuk {{ $schoolSetting?->work_start_time ?? '06:30:00' }} (Toleransi {{ $schoolSetting?->late_threshold ?? '07:15:00' }})
    </p>
@endsection

@section('content')
<div class="space-y-5">
    <!-- Subheader: Section Title + Subnav / Pendaftaran Wajah Shortcut -->
    <div class="anim-enter flex flex-col lg:flex-row lg:items-center justify-between gap-3" style="--stagger: 0;">
        <div class="text-sm font-bold tracking-tight text-[#212A3E]">Status Verifikasi Real-Time</div>
        <div class="flex flex-wrap items-center gap-2.5">
            <x-subnav />
            <a href="{{ route('profile.enroll-face') }}" class="btn-ice-secondary rounded-xl px-3.5 py-1.5 text-xs font-bold">
                Perbarui Wajah
            </a>
        </div>
    </div>

    <!-- Contextual Notices -->
    @if (! $hasFaceProfile)
        <div class="anim-enter rounded-2xl border border-amber-200 bg-amber-50 p-4 sm:p-5 text-amber-900 flex items-start gap-4" style="--stagger: 1;">
            <svg class="h-6 w-6 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <div>
                <h3 class="font-bold text-sm">Vektor Wajah Belum Terdaftar</h3>
                <p class="text-xs mt-1">Anda belum mendaftarkan biometrik wajah. Harap lakukan pendaftaran wajah terlebih dahulu sebelum menggunakan pemindai presensi.</p>
                <div class="mt-3">
                    <a href="{{ route('profile.enroll-face') }}" class="btn-navy-gradient inline-flex items-center px-4 py-2 rounded-full text-xs font-bold text-white">
                        Daftarkan Wajah Sekarang &rarr;
                    </a>
                </div>
            </div>
        </div>
    @elseif (! $isFaceApproved)
        <div class="anim-enter rounded-2xl border border-amber-200 bg-amber-50 p-4 sm:p-5 text-amber-900 flex items-start gap-4" style="--stagger: 1;">
            <svg class="h-6 w-6 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <div>
                <h3 class="font-bold text-sm">Profil Wajah Menunggu Verifikasi</h3>
                <p class="text-xs mt-1">Profil wajah Anda sudah terdaftar, tetapi belum diverifikasi oleh Tata Usaha. Presensi baru dapat dilakukan setelah profil disetujui.</p>
                <div class="mt-3">
                    <a href="{{ route('profile.enroll-face') }}" class="btn-ice-secondary inline-flex items-center px-4 py-2 rounded-full text-xs font-bold">
                        Lihat Status Pendaftaran &rarr;
                    </a>
                </div>
            </div>
        </div>
    @elseif ($todayAttendance && $todayAttendance->check_out_time)
        <div class="anim-enter rounded-2xl border border-emerald-200 bg-emerald-50 p-4 sm:p-5 text-emerald-900 flex items-start gap-4" style="--stagger: 1;">
            <svg class="h-6 w-6 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div>
                <h3 class="font-bold text-sm">Presensi Hari Ini Sudah Lengkap</h3>
                <p class="text-xs mt-1">Anda sudah mencatat presensi masuk ({{ $todayAttendance->check_in_time }}) dan presensi pulang ({{ $todayAttendance->check_out_time }}) untuk hari ini.</p>
            </div>
        </div>
    @endif

    @if ($todayHoliday || ! $isWorkday)
        <div class="anim-enter rounded-2xl border border-[#9BA4B5]/40 bg-[#F1F6F9] p-4 text-[#212A3E] text-xs flex items-center gap-3" style="--stagger: 1;">
            <svg class="h-5 w-5 text-[#394867] shrink-0" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M13 16h-1v-4h-1m1-4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div>
                @if ($todayHoliday)
                    Hari ini tercatat sebagai <strong>{{ $todayHoliday->name }}</strong> ({{ $todayHoliday->type->label() }}).
                @else
                    Hari ini berada di luar jadwal hari kerja reguler sekolah.
                @endif
            </div>
        </div>
    @endif

    <!-- 3 Real-Time Verification Metric Cards -->
    <div class="grid grid-cols-1 md:grid-cols-3 gap-4">
        <!-- 1. Geofencing GPS -->
        <div style="--stagger: 2;" class="anim-enter card-surface card-surface-interactive relative overflow-hidden rounded-[20px] p-5 flex items-center justify-between gap-3">
            <div class="min-w-0 flex-1 pr-2">
                <div class="flex items-center gap-2 mb-2.5">
                    <div id="gpsIcon" class="w-8 h-8 shrink-0 rounded-xl bg-[#F1F6F9] text-[#394867] flex items-center justify-center transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <button id="btnRetryGps" type="button" title="Muat ulang koordinat GPS"
                        class="hidden px-2.5 py-1 rounded-full text-[11px] font-bold text-[#394867] bg-[#F1F6F9] hover:bg-[#E6EEF4] border border-[#9BA4B5]/40 transition-colors">
                        Ulangi GPS
                    </button>
                </div>
                <div class="text-xs font-semibold text-[#394867]">Geofencing GPS</div>
                <div id="gpsStatusText" class="mt-0.5 text-lg font-extrabold text-[#212A3E] truncate">Mencari Koordinat...</div>
                <div id="gpsCaptionText" class="mt-1 text-[11px] text-[#9BA4B5] truncate">
                    Dari {{ $schoolSetting?->school_name ?: 'Sekolah' }} (Batas {{ $schoolSetting?->radius_meter ?? 50 }}m)
                </div>
            </div>
            <div class="relative flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-[#F1F6F9]">
                <svg class="h-11 w-11 -rotate-90" viewBox="0 0 44 44" aria-hidden="true">
                    <circle cx="22" cy="22" r="18" fill="none" stroke="#9BA4B5" stroke-opacity="0.28" stroke-width="3.5" />
                    <circle id="gpsRing" cx="22" cy="22" r="18" fill="none" stroke="#10B981" stroke-width="3.5" stroke-linecap="round" class="svg-ring-progress" data-ring-progress="15" />
                </svg>
                <span id="gpsRingLabel" class="absolute text-[10px] font-bold text-[#212A3E]">...</span>
            </div>
            <span aria-hidden="true" class="absolute right-0 top-1/2 h-11 w-1.5 -translate-y-1/2 rounded-l-full bg-[#10B981]"></span>
        </div>

        <!-- 2. Deteksi Kedipan (Liveness) -->
        <div style="--stagger: 3;" class="anim-enter card-surface card-surface-interactive relative overflow-hidden rounded-[20px] p-5 flex items-center justify-between gap-3">
            <div class="min-w-0 flex-1 pr-2">
                <div class="mb-2.5">
                    <div id="livenessIcon" class="w-8 h-8 shrink-0 rounded-xl bg-[#F1F6F9] text-[#394867] flex items-center justify-center transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                    </div>
                </div>
                <div class="text-xs font-semibold text-[#394867]">Deteksi Kedipan</div>
                <div id="livenessStatusText" class="mt-0.5 text-lg font-extrabold text-[#212A3E] truncate">
                    {{ ($schoolSetting?->require_liveness ?? true) ? 'Menunggu Deteksi Wajah' : 'Liveness Nonaktif (Opsional)' }}
                </div>
                <div class="mt-1 text-[11px] text-[#9BA4B5] truncate">Liveness EAR anti-spoofing</div>
            </div>
            <div class="relative flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-[#F1F6F9]">
                <svg class="h-11 w-11 -rotate-90" viewBox="0 0 44 44" aria-hidden="true">
                    <circle cx="22" cy="22" r="18" fill="none" stroke="#9BA4B5" stroke-opacity="0.28" stroke-width="3.5" />
                    <circle id="livenessRing" cx="22" cy="22" r="18" fill="none" stroke="#394867" stroke-width="3.5" stroke-linecap="round" class="svg-ring-progress" data-ring-progress="{{ ($schoolSetting?->require_liveness ?? true) ? 20 : 100 }}" />
                </svg>
                <span id="livenessRingLabel" class="absolute text-[10px] font-bold text-[#212A3E]">{{ ($schoolSetting?->require_liveness ?? true) ? '0%' : '100%' }}</span>
            </div>
            <span aria-hidden="true" class="absolute right-0 top-1/2 h-11 w-1.5 -translate-y-1/2 rounded-l-full bg-[#394867]"></span>
        </div>

        <!-- 3. Kecocokan Wajah -->
        <div style="--stagger: 4;" class="anim-enter card-surface card-surface-interactive relative overflow-hidden rounded-[20px] p-5 flex items-center justify-between gap-3">
            <div class="min-w-0 flex-1 pr-2">
                <div class="mb-2.5">
                    <div id="matchIcon" class="w-8 h-8 shrink-0 rounded-xl bg-[#F1F6F9] text-[#394867] flex items-center justify-center transition-colors">
                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                        </svg>
                    </div>
                </div>
                <div class="text-xs font-semibold text-[#394867]">Kecocokan Wajah</div>
                <div id="matchStatusText" class="mt-0.5 text-lg font-extrabold text-[#212A3E] truncate">-</div>
                <div class="mt-1 text-[11px] text-[#9BA4B5] truncate">Jarak Euclidean (&lt; {{ number_format($schoolSetting?->faceMatchThreshold() ?? 0.55, 2) }})</div>
            </div>
            <div class="relative flex h-12 w-12 shrink-0 items-center justify-center rounded-full bg-[#F1F6F9]">
                <svg class="h-11 w-11 -rotate-90" viewBox="0 0 44 44" aria-hidden="true">
                    <circle cx="22" cy="22" r="18" fill="none" stroke="#9BA4B5" stroke-opacity="0.28" stroke-width="3.5" />
                    <circle id="matchRing" cx="22" cy="22" r="18" fill="none" stroke="#38B2AC" stroke-width="3.5" stroke-linecap="round" class="svg-ring-progress" data-ring-progress="0" />
                </svg>
                <span id="matchRingLabel" class="absolute text-[10px] font-bold text-[#212A3E]">0%</span>
            </div>
            <span aria-hidden="true" class="absolute right-0 top-1/2 h-11 w-1.5 -translate-y-1/2 rounded-l-full bg-[#38B2AC]"></span>
        </div>
    </div>

    <!-- Main 12-Col Camera Scanner + Dark Guidance Panel -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
        <!-- Left 7/12 Camera Viewport Card -->
        <div style="--stagger: 5;" class="anim-enter card-surface lg:col-span-7 rounded-[24px] p-5 sm:p-6 flex flex-col justify-between">
            <div>
                <div id="statusAlert" class="hidden mb-4 p-3.5 rounded-2xl text-xs sm:text-sm transition-all duration-200"></div>

                <!-- Video & Canvas Viewport -->
                <div class="viewport-navy-gradient relative w-full aspect-[4/3] rounded-[20px] overflow-hidden border border-[#9BA4B5]/40 shadow-inner flex items-center justify-center">
                    <!-- Live Scan Chip -->
                    <div id="cameraLiveChip" class="absolute left-3.5 top-3.5 z-20 inline-flex items-center gap-2 rounded-xl bg-[#212A3E]/75 border border-[#9BA4B5]/40 px-3 py-1 backdrop-blur-xs transition-colors">
                        <span id="cameraLiveDotWrap" class="relative flex h-2 w-2">
                            <span id="cameraLivePing" class="hidden animate-ping absolute inline-flex h-full w-full rounded-full bg-emerald-400 opacity-75"></span>
                            <span id="cameraLiveDot" class="relative inline-flex rounded-full h-2 w-2 bg-[#9BA4B5]"></span>
                        </span>
                        <span id="cameraLiveLabel" class="text-[10px] font-bold tracking-wider text-[#F1F6F9] uppercase">STANDBY &bull; 60ms</span>
                    </div>

                    <!-- Loading Indicator Overlay -->
                    <div id="modelLoadingState" class="absolute inset-0 z-30 bg-[#212A3E]/90 backdrop-blur-sm flex flex-col items-center justify-center p-6 text-center text-white space-y-3">
                        <div id="loadingSpinner" class="w-11 h-11 border-4 border-[#9BA4B5] border-t-white rounded-full animate-spin"></div>
                        <div class="font-bold text-sm" id="loadingText">Memuat Model AI Biometrik...</div>
                        <p class="text-xs text-[#9BA4B5] max-w-xs">Mengunduh TinyFaceDetector, FaceLandmark68, dan FaceRecognition model weights.</p>
                        <button id="btnRetryModels" type="button" class="hidden btn-ice-secondary px-4 py-2 rounded-full text-xs font-bold">
                            Muat Ulang Model
                        </button>
                    </div>

                    <!-- Face Oval Alignment Guide + Standby Silhouette + Laser Scan Beam -->
                    <div id="faceGuide" class="relative z-10 w-44 h-60 sm:w-48 sm:h-64 border-2 border-dashed border-[#9BA4B5] bg-[#9BA4B5]/10 rounded-[50%] pointer-events-none transition-colors duration-300 flex items-center justify-center">
                        <div class="absolute inset-0 rounded-[50%] overflow-hidden flex items-center justify-center pointer-events-none">
                            <svg id="scanFaceSilhouette" class="h-16 w-16 text-white/40 transition-opacity duration-300" viewBox="0 0 67.5 67.5" fill="none" aria-hidden="true">
                                <path transform="matrix(1 0 0 1 0.75 0.75)" d="M0 14.667L0 7.333C0 3.283 3.283 0 7.333 0L14.667 0M51.333 0L58.667 0C62.717 0 66 3.283 66 7.333L66 14.667M66 51.333L66 58.667C66 62.717 62.717 66 58.667 66L51.333 66M14.667 66L7.333 66C3.283 66 0 62.717 0 58.667L0 51.333M18.333 40.333C18.333 40.333 23.833 47.667 33 47.667C42.167 47.667 47.667 40.333 47.667 40.333M22 22L22.037 22M44 22L44.037 22" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                            </svg>
                            <div id="scanLaserLine" class="hidden absolute w-4/5 h-0.5 bg-gradient-to-r from-transparent via-emerald-400 to-transparent shadow-[0_0_12px_#34D399] anim-scan-beam"></div>
                        </div>
                        <div id="guideBadge" class="absolute -top-3.5 left-1/2 z-20 -translate-x-1/2 bg-[#212A3E]/90 text-[10px] uppercase font-bold text-[#F1F6F9] px-3.5 py-1 rounded-full border border-white/25 shadow-md whitespace-nowrap">
                            {{ ($schoolSetting?->require_liveness ?? true) ? 'Posisikan Wajah & Berkedip' : 'Posisikan Wajah Di Sini' }}
                        </div>
                    </div>

                    <!-- Video Stream -->
                    <video id="webcamVideo" autoplay muted playsinline class="absolute inset-0 z-0 w-full h-full object-cover transform -scale-x-100"></video>

                    <!-- Face Overlay Canvas -->
                    <canvas id="overlayCanvas" class="absolute inset-0 z-[5] w-full h-full object-cover pointer-events-none transform -scale-x-100"></canvas>
                </div>
            </div>

            <!-- Action Controls -->
            <div class="mt-5 flex flex-col sm:flex-row items-center justify-center gap-3">
                <button id="btnStartCamera" type="button" {{ ($todayAttendance && $todayAttendance->check_out_time) ? 'disabled' : '' }}
                    class="btn-ice-secondary w-full sm:w-auto px-6 py-3 rounded-xl text-xs font-bold disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                    </svg>
                    <span>Buka Kamera</span>
                </button>

                <button id="btnSubmitAttendance" type="button" disabled
                    class="btn-navy-gradient w-full sm:w-auto px-7 py-3 rounded-xl text-xs font-bold text-white disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" />
                    </svg>
                    <span id="btnSubmitText">
                        @if ($todayAttendance && $todayAttendance->check_out_time)
                            Presensi Hari Ini Selesai
                        @elseif ($todayAttendance)
                            Catat Presensi Pulang
                        @else
                            Catat Presensi Masuk
                        @endif
                    </span>
                </button>
            </div>
        </div>

        <!-- Right 5/12 Dark Guidance & Reactive Verification Steps Panel -->
        <div style="--stagger: 6;" class="anim-enter panel-navy-gradient lg:col-span-5 rounded-[24px] p-6 sm:p-7 text-white flex flex-col justify-between">
            <div>
                <h2 class="text-lg font-extrabold tracking-tight text-white">Alur Verifikasi Biometrik</h2>
                <p class="mt-1 text-xs text-[#F1F6F9]/85">Client-side face-api.js + Server Haversine</p>

                <div class="mt-5 space-y-3">
                    <div class="rounded-2xl bg-white/10 border border-white/15 p-4 flex items-start gap-3.5 transition-colors" id="stepCard1">
                        <span id="stepBadge1" class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-white text-xs font-extrabold text-[#212A3E] transition-colors">1</span>
                        <div>
                            <div class="text-xs font-bold text-white">Validasi Radius GPS</div>
                            <div class="mt-0.5 text-[11px] leading-relaxed text-[#F1F6F9]/85">
                                Sistem memverifikasi koordinat berada &le; {{ $schoolSetting?->radius_meter ?? 50 }}m dari titik sekolah.
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl bg-white/10 border border-white/15 p-4 flex items-start gap-3.5 transition-colors" id="stepCard2">
                        <span id="stepBadge2" class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-white text-xs font-extrabold text-[#212A3E] transition-colors">2</span>
                        <div>
                            <div class="text-xs font-bold text-white">Deteksi Liveness Mata</div>
                            <div class="mt-0.5 text-[11px] leading-relaxed text-[#F1F6F9]/85">
                                Lakukan kedipan alami untuk memastikan keaslian biometrik.
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl bg-white/10 border border-white/15 p-4 flex items-start gap-3.5 transition-colors" id="stepCard3">
                        <span id="stepBadge3" class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-white text-xs font-extrabold text-[#212A3E] transition-colors">3</span>
                        <div>
                            <div class="text-xs font-bold text-white">Pencocokan 128-D Vektor</div>
                            <div class="mt-0.5 text-[11px] leading-relaxed text-[#F1F6F9]/85">
                                Jarak Euclidean &lt; {{ number_format($schoolSetting?->faceMatchThreshold() ?? 0.55, 2) }} dengan skor keyakinan &ge; {{ number_format($schoolSetting?->minConfidenceScore() ?? 0.85, 2) }}.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <!-- Today Attendance Summary Box -->
            <div class="mt-5 rounded-2xl bg-[#212A3E]/55 border border-white/15 p-4 space-y-1.5">
                <div class="text-[11px] font-semibold uppercase tracking-wider text-[#F1F6F9]/80">Status Kehadiran Hari Ini</div>
                @if ($todayAttendance)
                    <div class="text-sm font-extrabold text-[#49E82E]">
                        Masuk: {{ $todayAttendance->check_in_time }} ({{ ucfirst((string) $todayAttendance->status) }})
                    </div>
                    <div class="text-xs font-medium text-[#9BA4B5]">
                        Pulang: {{ $todayAttendance->check_out_time ?? 'Belum Check-out' }}
                    </div>
                @else
                    <div class="text-sm font-extrabold text-white" id="todaySummaryLiveHint">Masuk: Belum Rekam</div>
                    <div class="text-xs font-medium text-[#9BA4B5]">Pulang: Belum Check-out</div>
                @endif
            </div>
        </div>
    </div>
</div>

<!-- 04 - Overlay Sukses Presensi -->
<div id="attendanceSuccessModal" data-modal aria-hidden="true"
    class="fixed inset-0 z-50 hidden flex items-center justify-center p-4">
    <div class="anim-backdrop fixed inset-0 bg-[#212A3E]/50 backdrop-blur-xs"></div>

    <div class="anim-modal-panel relative z-10 w-full max-w-md overflow-hidden rounded-[24px] bg-white border border-[#9BA4B5]/40 shadow-2xl shadow-[#212A3E]/30">
        <div class="panel-navy-gradient px-6 py-7 text-center text-white">
            <div class="mx-auto mb-3.5 flex h-16 w-16 items-center justify-center rounded-full bg-[#49E82E] text-white shadow-lg shadow-[#49E82E]/30 ring-4 ring-white/25">
                <svg class="h-8 w-8" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path class="anim-check-path" stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" />
                </svg>
            </div>
            <h2 id="successModalTitle" class="text-xl font-extrabold tracking-tight">Presensi Masuk Berhasil!</h2>
            <p id="successModalSubtitle" class="mt-1 text-xs text-[#F1F6F9]">Tercatat otomatis pada sistem presensi sekolah</p>
        </div>

        <div class="p-6 space-y-3">
            <div class="rounded-xl bg-[#F1F6F9] border border-[#9BA4B5]/35 px-4 py-2.5 flex items-center justify-between gap-3 text-xs">
                <span class="font-semibold text-[#394867]">Pendidik</span>
                <span id="successModalTeacher" class="font-bold text-[#212A3E] text-right">{{ $user->name }}</span>
            </div>
            <div class="rounded-xl bg-[#F1F6F9] border border-[#9BA4B5]/35 px-4 py-2.5 flex items-center justify-between gap-3 text-xs">
                <span class="font-semibold text-[#394867]">Waktu Rekam</span>
                <span id="successModalTime" class="font-bold text-[#212A3E] text-right">-</span>
            </div>
            <div class="rounded-xl bg-[#F1F6F9] border border-[#9BA4B5]/35 px-4 py-2.5 flex items-center justify-between gap-3 text-xs">
                <span class="font-semibold text-[#394867]">Verifikasi Biometrik</span>
                <span id="successModalBio" class="font-bold text-[#212A3E] text-right">-</span>
            </div>
            <div class="rounded-xl bg-[#F1F6F9] border border-[#9BA4B5]/35 px-4 py-2.5 flex items-center justify-between gap-3 text-xs">
                <span class="font-semibold text-[#394867]">Liveness &amp; Geofence</span>
                <span id="successModalGeo" class="font-bold text-[#212A3E] text-right">-</span>
            </div>

            <div class="grid grid-cols-2 gap-3 pt-3">
                <a href="{{ route('dashboard') }}" class="btn-ice-secondary rounded-xl py-2.5 text-center text-xs font-bold">
                    Kembali ke Dashboard
                </a>
                <a href="{{ route('attendance.history') }}" class="btn-navy-gradient rounded-xl py-2.5 text-center text-xs font-bold text-white">
                    Lihat Riwayat Saya
                </a>
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<script>
    window.ATTENDANCE_CONFIG = {
        userId: {{ $user->id }},
        referenceDescriptor: @json($faceDescriptor),
        hasFaceProfile: {{ $hasFaceProfile ? 'true' : 'false' }},
        isFaceApproved: {{ $isFaceApproved ? 'true' : 'false' }},
        isCompletedToday: {{ ($todayAttendance && $todayAttendance->check_out_time) ? 'true' : 'false' }},
        requireLiveness: {{ ($schoolSetting?->require_liveness ?? true) ? 'true' : 'false' }},
        schoolSetting: @json($schoolSetting),
        thresholdDistance: {{ $schoolSetting?->faceMatchThreshold() ?? 0.55 }},
        minConfidenceScore: {{ $schoolSetting?->minConfidenceScore() ?? 0.85 }},
        storeUrl: "{{ route('attendance.record') }}"
    };
</script>
<!-- face-api.js library -->
<script src="{{ asset('js/face-api.min.js') }}"></script>
<!-- Attendance Client Logic via Vite -->
@vite(['resources/js/face-attendance.js'])
@endpush
