@extends('layouts.app', ['title' => 'Pendaftaran Biometrik Wajah'])

@section('page-header')
    <div class="flex flex-wrap items-center gap-2.5">
        <h1 class="text-xl sm:text-2xl font-extrabold text-[#212A3E] tracking-tight">Pendaftaran Biometrik Wajah</h1>
        @if (! $isEnrolled)
            <span id="enrollStatusPill" class="inline-flex items-center px-3 py-0.5 rounded-full text-xs font-bold bg-amber-100 text-amber-800 border border-amber-200">
                Belum Didaftarkan
            </span>
        @elseif ($isApproved)
            <span id="enrollStatusPill" class="inline-flex items-center px-3 py-0.5 rounded-full text-xs font-bold bg-emerald-100 text-emerald-700 border border-emerald-200">
                Wajah Terverifikasi
            </span>
        @elseif ($status === \App\Enums\FaceProfileStatus::Rejected)
            <span id="enrollStatusPill" class="inline-flex items-center px-3 py-0.5 rounded-full text-xs font-bold bg-red-100 text-red-700 border border-red-200">
                Pendaftaran Ditolak
            </span>
        @else
            <span id="enrollStatusPill" class="inline-flex items-center px-3 py-0.5 rounded-full text-xs font-bold bg-blue-100 text-blue-700 border border-blue-200">
                Menunggu Verifikasi TU
            </span>
        @endif
    </div>
    <p class="mt-0.5 text-xs text-[#394867]">
        <span class="font-bold text-[#212A3E]">{{ $user->name }}</span> &bull; NIP <span class="font-mono">{{ $user->nip }}</span>
        @if ($faceProfile?->enrolled_at)
            &bull; Terakhir didaftarkan {{ $faceProfile->enrolled_at->format('d M Y, H:i') }}
        @endif
    </p>
@endsection

@section('content')
<div class="space-y-5">
    <!-- Subnav Bar -->
    <div class="anim-enter flex justify-end" style="--stagger: 0;">
        <x-subnav />
    </div>

    <!-- Verification Banner -->
    @if ($isEnrolled && ! $isApproved)
        <div class="anim-enter rounded-2xl border {{ $status === \App\Enums\FaceProfileStatus::Rejected ? 'border-red-200 bg-red-50 text-red-800' : 'border-amber-200 bg-amber-50 text-amber-900' }} p-4 text-xs sm:text-sm flex items-start gap-3" style="--stagger: 1;">
            <svg class="h-5 w-5 shrink-0 mt-0.5 {{ $status === \App\Enums\FaceProfileStatus::Rejected ? 'text-red-600' : 'text-amber-600' }}" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 8v4m0 4h.01M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
            </svg>
            <div>
                <div class="font-bold">
                    @if ($status === \App\Enums\FaceProfileStatus::Rejected)
                        Pendaftaran wajah ditolak
                    @else
                        Menunggu verifikasi Tata Usaha
                    @endif
                </div>
                <p class="mt-0.5">
                    @if ($status === \App\Enums\FaceProfileStatus::Rejected)
                        Alasan: {{ $rejectionReason ?: 'Tidak disebutkan' }}. Silakan rekam ulang wajah dengan pencahayaan yang lebih baik.
                    @else
                        Profil wajah Anda sudah tersimpan. Presensi baru dapat dilakukan setelah Tata Usaha menyetujui profil tersebut.
                    @endif
                </p>
            </div>
        </div>
    @endif

    <!-- Main 12-Col Enrollment Card + Guidance Panel -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-5 items-stretch">
        <!-- Left 7/12 Viewport & Progress Card -->
        <div style="--stagger: 2;" class="anim-enter card-surface lg:col-span-7 rounded-[24px] p-5 sm:p-6 flex flex-col justify-between">
            <div>
                <div id="statusAlert" class="hidden mb-4 p-3.5 rounded-2xl text-xs sm:text-sm transition-all duration-200"></div>

                <!-- Video & Canvas Viewport -->
                <div class="viewport-navy-gradient relative w-full aspect-[4/3] rounded-[20px] overflow-hidden border border-[#9BA4B5]/40 shadow-inner flex items-center justify-center">
                    <!-- Loading Indicator Overlay -->
                    <div id="modelLoadingState" class="absolute inset-0 z-30 bg-[#212A3E]/90 backdrop-blur-sm flex flex-col items-center justify-center p-6 text-center text-white space-y-3">
                        <div id="enrollLoadingSpinner" class="w-11 h-11 border-4 border-[#9BA4B5] border-t-white rounded-full animate-spin"></div>
                        <div class="font-bold text-sm" id="loadingText">Memuat Model AI Biometrik...</div>
                        <p class="text-xs text-[#9BA4B5] max-w-xs">Menginisialisasi modul TinyFaceDetector, Landmark 68, dan Face Recognition dari repositori lokal.</p>
                        <button id="btnRetryEnrollModels" type="button" class="hidden btn-ice-secondary px-4 py-2 rounded-full text-xs font-bold">
                            Muat Ulang Model
                        </button>
                    </div>

                    <!-- Face Oval Alignment Guide + Standby Silhouette + Laser Beam -->
                    <div id="faceGuide" class="relative z-10 w-44 h-60 sm:w-48 sm:h-64 border-2 border-dashed border-[#34D399]/80 rounded-[50%] pointer-events-none transition-colors duration-300 flex items-center justify-center">
                        <div class="absolute inset-0 rounded-[50%] overflow-hidden flex items-center justify-center pointer-events-none">
                            <svg id="enrollFaceSilhouette" class="h-16 w-16 text-white/40 transition-opacity duration-300" viewBox="0 0 67.5 67.5" fill="none" aria-hidden="true">
                                <path transform="matrix(1 0 0 1 0.75 0.75)" d="M0 14.667L0 7.333C0 3.283 3.283 0 7.333 0L14.667 0M51.333 0L58.667 0C62.717 0 66 3.283 66 7.333L66 14.667M66 51.333L66 58.667C66 62.717 62.717 66 58.667 66L51.333 66M14.667 66L7.333 66C3.283 66 0 62.717 0 58.667L0 51.333M18.333 40.333C18.333 40.333 23.833 47.667 33 47.667C42.167 47.667 47.667 40.333 47.667 40.333M22 22L22.037 22M44 22L44.037 22" stroke="currentColor" stroke-width="2" stroke-linecap="round" />
                            </svg>
                            <div id="enrollScanBeam" class="hidden absolute w-4/5 h-0.5 bg-gradient-to-r from-transparent via-emerald-400 to-transparent shadow-[0_0_12px_#34D399] anim-scan-beam"></div>
                        </div>
                        <div class="absolute -top-3.5 left-1/2 z-20 -translate-x-1/2 bg-[#212A3E]/90 text-[10px] uppercase font-bold text-[#F1F6F9] px-3.5 py-1 rounded-full border border-white/25 shadow-md whitespace-nowrap">
                            Posisikan Wajah Di Sini
                        </div>
                    </div>

                    <video id="webcamVideo" autoplay muted playsinline class="absolute inset-0 z-0 w-full h-full object-cover transform -scale-x-100"></video>
                    <canvas id="overlayCanvas" class="absolute inset-0 z-[5] w-full h-full object-cover pointer-events-none transform -scale-x-100"></canvas>
                </div>

                <!-- Always-Visible 5-Sample Progress Bar + Frame Dots -->
                <div id="progressContainer" class="mt-5">
                    <div class="flex justify-between items-center text-xs font-semibold text-[#394867] mb-2">
                        <span id="progressLabel">Siap mengambil 5 sampel vektor wajah</span>
                        <div class="flex items-center gap-2">
                            <div id="sampleDots" class="flex items-center gap-1" aria-hidden="true">
                                @for ($d = 1; $d <= 5; $d++)
                                    <span data-sample-dot="{{ $d }}" class="h-2 w-2 rounded-full bg-[#9BA4B5]/40 transition-colors duration-200"></span>
                                @endfor
                            </div>
                            <span id="progressCount" class="font-mono font-bold text-[#212A3E]">0 / 5 Frame</span>
                        </div>
                    </div>
                    <div class="w-full bg-[#F1F6F9] rounded-full h-3 overflow-hidden border border-[#9BA4B5]/40">
                        <div id="progressBar" class="h-3 rounded-full bg-gradient-to-r from-[#394867] to-[#212A3E] transition-all duration-300" style="width: 0%"></div>
                    </div>
                </div>
            </div>

            <!-- Controls -->
            <div class="mt-5 flex flex-col sm:flex-row items-center justify-center gap-3">
                <button id="btnStartCamera" type="button"
                    class="btn-ice-secondary w-full sm:w-auto px-6 py-3 rounded-xl text-xs font-bold flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                    </svg>
                    <span>Buka Kamera</span>
                </button>

                <button id="btnCapture" type="button" disabled
                    class="btn-navy-gradient w-full sm:w-auto px-7 py-3 rounded-xl text-xs font-bold text-white disabled:opacity-50 disabled:cursor-not-allowed flex items-center justify-center gap-2">
                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                    </svg>
                    <span id="btnCaptureText">Rekam &amp; Simpan Wajah</span>
                </button>
            </div>
        </div>

        <!-- Right 5/12 Dark Sampling Guidance Panel -->
        <div style="--stagger: 3;" class="anim-enter panel-navy-gradient lg:col-span-5 rounded-[24px] p-6 sm:p-7 text-white flex flex-col justify-between">
            <div>
                <h2 class="text-lg font-extrabold tracking-tight text-white">Panduan Pengambilan Sampel</h2>
                <p class="mt-1 text-xs text-[#F1F6F9]/85">Ekstraksi rata-rata 5 sampel embedding 128-D</p>

                <div class="mt-6 space-y-3">
                    <div class="rounded-2xl bg-white/10 border border-white/15 p-4 flex items-start gap-3.5">
                        <span id="enrollStepBadge1" class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-white text-xs font-extrabold text-[#212A3E] transition-colors">1</span>
                        <div>
                            <div class="text-xs font-bold text-white">Posisi Tegak Lurus</div>
                            <div class="mt-0.5 text-[11px] leading-relaxed text-[#F1F6F9]/85">
                                Wajah sejajar kamera dan tepat berada dalam garis oval.
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl bg-white/10 border border-white/15 p-4 flex items-start gap-3.5">
                        <span id="enrollStepBadge2" class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-white text-xs font-extrabold text-[#212A3E] transition-colors">2</span>
                        <div>
                            <div class="text-xs font-bold text-white">Pencahayaan Merata</div>
                            <div class="mt-0.5 text-[11px] leading-relaxed text-[#F1F6F9]/85">
                                Hindari cahaya berlebih dari belakang atau bayangan pekat.
                            </div>
                        </div>
                    </div>

                    <div class="rounded-2xl bg-white/10 border border-white/15 p-4 flex items-start gap-3.5">
                        <span id="enrollStepBadge3" class="flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-white text-xs font-extrabold text-[#212A3E] transition-colors">3</span>
                        <div>
                            <div class="text-xs font-bold text-white">Tahan Stabil 3 Detik</div>
                            <div class="mt-0.5 text-[11px] leading-relaxed text-[#F1F6F9]/85">
                                Sistem menghitung rata-rata 5 frame embedding agar akurat.
                            </div>
                        </div>
                    </div>
                </div>
            </div>

            <div class="mt-6">
                @if ($user->hasRole(['admin', 'tu']))
                    <a href="{{ route('face-profiles.index') }}"
                        class="block w-full rounded-xl bg-white py-3 text-center text-xs font-extrabold text-[#212A3E] shadow-lg hover:bg-[#F1F6F9] transition-colors">
                        Lanjut ke Verifikasi TU &rarr;
                    </a>
                @else
                    <a href="{{ route('attendance.scan') }}"
                        class="block w-full rounded-xl bg-white py-3 text-center text-xs font-extrabold text-[#212A3E] shadow-lg hover:bg-[#F1F6F9] transition-colors">
                        Buka Scan Presensi &rarr;
                    </a>
                @endif
            </div>
        </div>
    </div>
</div>
@endsection

@push('scripts')
<!-- face-api.js library -->
<script src="{{ asset('js/face-api.min.js') }}"></script>
<!-- Face Enrollment Client Logic via Vite -->
@vite(['resources/js/face-enrollment.js'])
@endpush
