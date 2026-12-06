@extends('layouts.app', ['title' => 'Pendaftaran Biometrik Wajah'])

@section('content')
<div class="max-w-4xl mx-auto space-y-6">
    <!-- Header Section -->
    <div class="bg-white rounded-2xl p-6 sm:p-8 border border-slate-200 shadow-sm flex flex-col sm:flex-row sm:items-center justify-between gap-4">
        <div>
            <div class="flex items-center space-x-3 mb-1">
                <h1 class="text-2xl font-bold text-slate-900 tracking-tight">Pendaftaran Biometrik Wajah</h1>
                @if (! $isEnrolled)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-amber-100 text-amber-800 border border-amber-200">
                        <svg class="w-3.5 h-3.5 mr-1" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M8.257 3.099c.765-1.36 2.722-1.36 3.486 0l5.58 9.92c.75 1.334-.213 2.98-1.742 2.98H4.42c-1.53 0-2.493-1.646-1.743-2.98l5.58-9.92zM11 13a1 1 0 11-2 0 1 1 0 012 0zm-1-8a1 1 0 00-1 1v3a1 1 0 002 0V6a1 1 0 00-1-1z" clip-rule="evenodd" />
                        </svg>
                        Belum Didaftarkan
                    </span>
                @elseif ($isApproved)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-emerald-100 text-emerald-800 border border-emerald-200">
                        <svg class="w-3.5 h-3.5 mr-1" fill="currentColor" viewBox="0 0 20 20">
                            <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                        </svg>
                        Wajah Terverifikasi
                    </span>
                @elseif ($status === \App\Enums\FaceProfileStatus::Rejected)
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-red-100 text-red-800 border border-red-200">
                        Pendaftaran Ditolak
                    </span>
                @else
                    <span class="inline-flex items-center px-2.5 py-0.5 rounded-full text-xs font-semibold bg-blue-100 text-blue-800 border border-blue-200">
                        Menunggu Verifikasi TU
                    </span>
                @endif
            </div>
            <p class="text-sm text-slate-500">
                Pendidik: <span class="font-medium text-slate-800">{{ $user->name }}</span> (NIP: <span class="font-mono text-slate-700">{{ $user->nip }}</span>)
                @if ($faceProfile?->enrolled_at)
                    &bull; Terakhir didaftarkan: <span class="font-medium text-slate-700">{{ $faceProfile->enrolled_at->format('d M Y, H:i') }}</span>
                @endif
            </p>
        </div>

        <div class="flex items-center space-x-3">
            <span class="text-xs text-slate-400 max-w-[200px] text-right hidden sm:block">
                Pastikan pencahayaan cukup dan wajah tegak lurus menghadap kamera.
            </span>
        </div>
    </div>

    @if ($isEnrolled && ! $isApproved)
        <div class="bg-amber-50 border border-amber-200 rounded-2xl p-5 text-amber-800 text-sm">
            <div class="font-bold mb-1">
                @if ($status === \App\Enums\FaceProfileStatus::Rejected)
                    Pendaftaran wajah ditolak
                @else
                    Menunggu verifikasi Tata Usaha
                @endif
            </div>
            <p>
                @if ($status === \App\Enums\FaceProfileStatus::Rejected)
                    Alasan: {{ $rejectionReason ?: 'Tidak disebutkan' }}. Silakan rekam ulang wajah dengan pencahayaan yang lebih baik.
                @else
                    Profil wajah Anda sudah tersimpan. Presensi baru dapat dilakukan setelah Tata Usaha menyetujui profil tersebut.
                @endif
            </p>
        </div>
    @endif

    <!-- Scanner & Camera Card -->
    <div class="bg-white rounded-2xl border border-slate-200 shadow-sm overflow-hidden p-6 sm:p-8">
        <!-- Notification Box -->
        <div id="statusAlert" class="hidden mb-6 p-4 rounded-xl text-sm transition-all duration-200"></div>

        <!-- Video & Canvas Viewport -->
        <div class="relative w-full max-w-lg mx-auto aspect-[4/3] bg-slate-900 rounded-2xl overflow-hidden shadow-inner flex items-center justify-center border-4 border-slate-100">
            <!-- Loading Indicator Overlay -->
            <div id="modelLoadingState" class="absolute inset-0 z-20 bg-slate-900/90 backdrop-blur-sm flex flex-col items-center justify-center p-6 text-center text-white space-y-3">
                <div class="w-12 h-12 border-4 border-indigo-400 border-t-transparent rounded-full animate-spin"></div>
                <div class="font-semibold text-base" id="loadingText">Memuat Model AI Biometrik...</div>
                <p class="text-xs text-slate-400 max-w-xs">Menginisialisasi modul TinyFaceDetector, Landmark 68, dan Face Recognition dari repositori lokal.</p>
            </div>

            <!-- Face Oval Alignment Guide -->
            <div id="faceGuide" class="absolute z-10 w-48 h-64 border-2 border-dashed border-white/50 rounded-[50%] pointer-events-none transition-colors duration-300">
                <div class="absolute -top-3 left-1/2 -translate-x-1/2 bg-slate-900/80 text-[10px] uppercase font-semibold text-white px-2 py-0.5 rounded-full border border-white/20 whitespace-nowrap">
                    Posisikan Wajah Di Sini
                </div>
            </div>

            <!-- Video Stream -->
            <video id="webcamVideo" autoplay muted playsinline class="w-full h-full object-cover transform -scale-x-100"></video>

            <!-- Face Overlay Canvas -->
            <canvas id="overlayCanvas" class="absolute inset-0 w-full h-full object-cover pointer-events-none transform -scale-x-100"></canvas>
        </div>

        <!-- Progress Sample Bar -->
        <div id="progressContainer" class="max-w-lg mx-auto mt-6 hidden">
            <div class="flex justify-between items-center text-xs font-medium text-slate-600 mb-1.5">
                <span id="progressLabel">Mengambil sampel vektor wajah...</span>
                <span id="progressCount" class="font-mono text-indigo-600 font-bold">0 / 5 Frame</span>
            </div>
            <div class="w-full bg-slate-100 rounded-full h-2.5 overflow-hidden border border-slate-200">
                <div id="progressBar" class="bg-indigo-600 h-2.5 rounded-full transition-all duration-200" style="width: 0%"></div>
            </div>
        </div>

        <!-- Controls & Action Panel -->
        <div class="max-w-lg mx-auto mt-6 flex flex-col sm:flex-row items-center justify-center gap-3">
            <button id="btnStartCamera" type="button"
                class="w-full sm:w-auto px-6 py-2.5 rounded-xl text-sm font-semibold text-slate-700 bg-slate-100 hover:bg-slate-200 border border-slate-300 transition-colors flex items-center justify-center space-x-2">
                <svg class="w-4 h-4 text-slate-500" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
                </svg>
                <span>Buka Kamera</span>
            </button>

            <button id="btnCapture" type="button" disabled
                class="w-full sm:w-auto px-8 py-2.5 rounded-xl text-sm font-semibold text-white bg-indigo-600 hover:bg-indigo-700 disabled:opacity-50 disabled:cursor-not-allowed shadow-md shadow-indigo-100 transition-all flex items-center justify-center space-x-2">
                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3 9a2 2 0 012-2h.93a2 2 0 001.664-.89l.812-1.22A2 2 0 0110.07 4h3.86a2 2 0 011.664.89l.812 1.22A2 2 0 0018.07 7H19a2 2 0 012 2v9a2 2 0 01-2 2H5a2 2 0 01-2-2V9z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 13a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <span id="btnCaptureText">Rekam & Simpan Wajah</span>
            </button>
        </div>

        <!-- Instructions Guidance -->
        <div class="max-w-lg mx-auto mt-8 pt-6 border-t border-slate-100 grid grid-cols-1 sm:grid-cols-3 gap-4 text-center">
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                <div class="w-6 h-6 rounded-full bg-indigo-100 text-indigo-700 font-bold text-xs flex items-center justify-center mx-auto mb-1.5">1</div>
                <div class="text-xs font-semibold text-slate-800">Posisi Tegak</div>
                <div class="text-[11px] text-slate-500 mt-0.5">Wajah pas di dalam garis panduan oval.</div>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                <div class="w-6 h-6 rounded-full bg-indigo-100 text-indigo-700 font-bold text-xs flex items-center justify-center mx-auto mb-1.5">2</div>
                <div class="text-xs font-semibold text-slate-800">Cahaya Terang</div>
                <div class="text-[11px] text-slate-500 mt-0.5">Hindari backlight atau bayangan pekat.</div>
            </div>
            <div class="p-3 rounded-xl bg-slate-50 border border-slate-100">
                <div class="w-6 h-6 rounded-full bg-indigo-100 text-indigo-700 font-bold text-xs flex items-center justify-center mx-auto mb-1.5">3</div>
                <div class="text-xs font-semibold text-slate-800">Stabil 3 Detik</div>
                <div class="text-[11px] text-slate-500 mt-0.5">Sistem mengambil 5 sampel embedding rata-rata.</div>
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
