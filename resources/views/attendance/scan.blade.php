@extends('layouts.app', ['title' => 'Scan Presensi Wajah'])

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header Section -->
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-3 mb-1">
                <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Presensi Wajah Guru</h1>
                @if (! $hasFaceProfile)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-800 border border-red-200">
                        Wajah Belum Terdaftar
                    </span>
                @elseif (! $isFaceApproved)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                        Menunggu Verifikasi Wajah
                    </span>
                @elseif ($todayAttendance && $todayAttendance->check_out_time)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                        Selesai Hari Ini
                    </span>
                @elseif ($todayAttendance)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-800 border border-blue-200">
                        Sudah Masuk (Menunggu Pulang)
                    </span>
                @else
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                        Belum Presensi Masuk
                    </span>
                @endif
            </div>

            <p class="text-sm text-slate-500">
                Pendidik: <span class="font-medium text-slate-800">{{ $user->name }}</span> (NIP: <span class="font-mono text-slate-700">{{ $user->nip }}</span>)
                &bull; Jam Masuk: <span class="font-semibold text-slate-700">{{ $schoolSetting?->work_start_time ?? '06:30:00' }}</span>
                (Toleransi: <span class="font-semibold text-amber-600">{{ $schoolSetting?->late_threshold ?? '07:15:00' }}</span>)
            </p>
        </div>

        <!-- Live Status Hari Ini -->
        <div class="flex flex-col sm:items-end text-xs space-y-1">
            @if ($todayAttendance)
                <div class="text-slate-600">
                    Masuk: <span class="font-mono font-bold text-emerald-600">{{ $todayAttendance->check_in_time }}</span>
                    ({{ ucfirst($todayAttendance->status) }})
                </div>
                <div class="text-slate-600">
                    Pulang: <span class="font-mono font-bold {{ $todayAttendance->check_out_time ? 'text-indigo-600' : 'text-slate-400' }}">
                        {{ $todayAttendance->check_out_time ?? 'Belum Check-out' }}
                    </span>
                </div>
            @else
                <div class="text-slate-400 italic">Belum ada catatan presensi hari ini.</div>
            @endif
        </div>
    </div>

    @if (! $hasFaceProfile)
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-6 text-amber-800 flex items-start space-x-4">
            <svg class="w-6 h-6 text-amber-600 flex-shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <div>
                <h3 class="font-bold text-base mb-1">Vektor Wajah Belum Terdaftar</h3>
                <p class="text-sm">Anda belum mendaftarkan biometrik wajah. Harap lakukan pendaftaran wajah terlebih dahulu sebelum dapat menggunakan fitur pemindai presensi.</p>
                <div class="mt-4">
                    <a href="{{ route('profile.enroll-face') }}" class="inline-flex items-center px-4 py-2 rounded-xl text-xs font-semibold text-white bg-amber-600 hover:bg-amber-700 shadow-sm transition-colors">
                        Daftarkan Wajah Sekarang &rarr;
                    </a>
                </div>
            </div>
        </div>
    @elseif (! $isFaceApproved)
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-6 text-amber-800 flex items-start space-x-4">
            <svg class="w-6 h-6 text-amber-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 9v2m0 4h.01m-6.938 4h13.856c1.54 0 2.502-1.667 1.732-3L13.732 4c-.77-1.333-2.694-1.333-3.464 0L3.34 16c-.77 1.333.192 3 1.732 3z" />
            </svg>
            <div>
                <h3 class="font-bold text-base mb-1">Profil Wajah Menunggu Verifikasi</h3>
                <p class="text-sm">Profil wajah Anda sudah terdaftar, tetapi belum diverifikasi oleh Tata Usaha. Presensi baru dapat dilakukan setelah profil disetujui.</p>
                <div class="mt-4">
                    <a href="{{ route('profile.enroll-face') }}" class="inline-flex items-center px-4 py-2 rounded-xl text-xs font-semibold text-white bg-amber-600 hover:bg-amber-700 shadow-sm transition-colors">
                        Lihat Status Pendaftaran &rarr;
                    </a>
                </div>
            </div>
        </div>
    @elseif ($todayAttendance && $todayAttendance->check_out_time)
        <div class="bg-emerald-50 border border-emerald-200 rounded-2xl p-6 text-emerald-800 flex items-start space-x-4">
            <svg class="w-6 h-6 text-emerald-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div>
                <h3 class="font-bold text-base mb-1">Presensi Hari Ini Sudah Lengkap</h3>
                <p class="text-sm">Anda sudah mencatat presensi masuk ({{ $todayAttendance->check_in_time }}) dan presensi pulang ({{ $todayAttendance->check_out_time }}) untuk hari ini.</p>
            </div>
        </div>
    @endif

    @if ($todayHoliday || ! $isWorkday)
        <div class="bg-blue-50 border border-blue-200 rounded-2xl p-4 text-blue-800 text-sm flex items-start space-x-3">
            <svg class="w-5 h-5 text-blue-600 shrink-0 mt-0.5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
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

    <!-- Scanner & Camera Card -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden p-6 sm:p-8">
        <!-- Notification Box -->
        <div id="statusAlert" class="hidden mb-6 p-4 rounded-xl text-sm transition-all duration-200"></div>

        <!-- Metric Badges Row -->
        <div class="grid grid-cols-1 sm:grid-cols-3 gap-3 mb-6">
            <!-- 1. GPS Status -->
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between gap-2">
                <div class="flex items-center space-x-3 min-w-0">
                    <div id="gpsIcon" class="w-9 h-9 shrink-0 rounded-lg bg-slate-200 text-slate-500 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <div class="text-[11px] uppercase tracking-wider text-slate-500 font-semibold">Geofencing GPS</div>
                        <div id="gpsStatusText" class="text-xs font-bold text-slate-700 truncate">Mencari Koordinat...</div>
                    </div>
                </div>
                <button id="btnRetryGps" type="button" title="Muat ulang koordinat GPS"
                    class="hidden shrink-0 px-2 py-1 rounded-lg text-[11px] font-semibold text-indigo-700 bg-indigo-50 hover:bg-indigo-100 border border-indigo-200 transition-colors">
                    Ulangi
                </button>
            </div>

            <!-- 2. Liveness Blink Check -->
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center justify-between">
                <div class="flex items-center space-x-3 min-w-0">
                    <div id="livenessIcon" class="w-9 h-9 shrink-0 rounded-lg bg-slate-200 text-slate-500 flex items-center justify-center">
                        <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                        </svg>
                    </div>
                    <div class="min-w-0">
                        <div class="text-[11px] uppercase tracking-wider text-slate-500 font-semibold">Deteksi Kedipan (Liveness)</div>
                        <div id="livenessStatusText" class="text-xs font-bold text-slate-700 truncate">
                            {{ ($schoolSetting?->require_liveness ?? true) ? 'Menunggu Deteksi Wajah' : 'Liveness Nonaktif (Opsional)' }}
                        </div>
                    </div>
                </div>
            </div>

            <!-- 3. Face Match Distance -->
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-200 flex items-center space-x-3">
                <div id="matchIcon" class="w-9 h-9 shrink-0 rounded-lg bg-slate-200 text-slate-500 flex items-center justify-center">
                    <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m6 2a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                </div>
                <div class="min-w-0">
                    <div class="text-[11px] uppercase tracking-wider text-slate-500 font-semibold">Kecocokan Identitas</div>
                    <div id="matchStatusText" class="text-xs font-bold text-slate-700 truncate">-</div>
                </div>
            </div>
        </div>

        <!-- Video & Canvas Viewport -->
        <div class="relative w-full max-w-lg mx-auto aspect-[4/3] bg-slate-900 rounded-2xl overflow-hidden shadow-inner flex items-center justify-center border-4 border-slate-100">
            <!-- Loading Indicator Overlay -->
            <div id="modelLoadingState" class="absolute inset-0 z-20 bg-slate-900/90 backdrop-blur-sm flex flex-col items-center justify-center p-6 text-center text-white space-y-3">
                <div class="w-12 h-12 border-4 border-indigo-400 border-t-transparent rounded-full animate-spin"></div>
                <div class="font-semibold text-base" id="loadingText">Memuat Model AI Biometrik...</div>
                <p class="text-xs text-slate-400 max-w-xs">Mengunduh TinyFaceDetector, FaceLandmark68, dan FaceRecognition model weights.</p>
            </div>

            <!-- Face Oval Alignment Guide -->
            <div id="faceGuide" class="absolute z-10 w-48 h-64 border-2 border-dashed border-white/50 rounded-[50%] pointer-events-none transition-colors duration-300">
                <div id="guideBadge" class="absolute -top-3 left-1/2 -translate-x-1/2 bg-slate-900/80 text-[10px] uppercase font-semibold text-white px-2.5 py-0.5 rounded-full border border-white/20 whitespace-nowrap">
                    {{ ($schoolSetting?->require_liveness ?? true) ? 'Posisikan Wajah & Berkedip' : 'Posisikan Wajah Di Sini' }}
                </div>
            </div>

            <!-- Video Stream -->
            <video id="webcamVideo" autoplay muted playsinline class="w-full h-full object-cover transform -scale-x-100"></video>

            <!-- Face Overlay Canvas -->
            <canvas id="overlayCanvas" class="absolute inset-0 w-full h-full object-cover pointer-events-none transform -scale-x-100"></canvas>
        </div>

        <!-- Controls & Action Panel -->
        <div class="max-w-lg mx-auto mt-6 flex flex-col sm:flex-row items-center justify-center gap-3">
            <button id="btnStartCamera" type="button" {{ ($todayAttendance && $todayAttendance->check_out_time) ? 'disabled' : '' }}
                class="w-full sm:w-auto px-6 py-2.5 rounded-xl text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 disabled:opacity-50 disabled:cursor-not-allowed border border-slate-300 transition-colors flex items-center justify-center space-x-2">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                </svg>
                <span>Buka Kamera</span>
            </button>

            <button id="btnSubmitAttendance" type="button" disabled
                class="w-full sm:w-auto px-8 py-2.5 rounded-xl text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed shadow-md shadow-indigo-100 transition-all flex items-center justify-center space-x-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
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

        <!-- Petunjuk Verifikasi -->
        <div class="max-w-lg mx-auto mt-8 pt-6 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-3 gap-4 text-center">
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                <div class="w-6 h-6 rounded-full bg-indigo-100 text-indigo-700 font-bold text-xs flex items-center justify-center mx-auto mb-1.5">1</div>
                <div class="text-xs font-semibold text-slate-800">Izin GPS Aktif</div>
                <div class="text-[11px] text-slate-500 mt-0.5">Sistem memverifikasi radius sekolah.</div>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                <div class="w-6 h-6 rounded-full bg-indigo-100 text-indigo-700 font-bold text-xs flex items-center justify-center mx-auto mb-1.5">2</div>
                <div class="text-xs font-semibold text-slate-800">Berkedip Alami</div>
                <div class="text-[11px] text-slate-500 mt-0.5">Liveness check mencegah spoofing foto.</div>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                <div class="w-6 h-6 rounded-full bg-indigo-100 text-indigo-700 font-bold text-xs flex items-center justify-center mx-auto mb-1.5">3</div>
                <div class="text-xs font-semibold text-slate-800">Pencocokan Cepat</div>
                <div class="text-[11px] text-slate-500 mt-0.5">Jarak Euclidean biometrik &lt; {{ number_format($schoolSetting?->faceMatchThreshold() ?? 0.55, 2) }}.</div>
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
