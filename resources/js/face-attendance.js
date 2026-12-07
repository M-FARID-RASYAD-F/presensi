/**
 * Presensi Wajah Guru - Client-Side Attendance Scanner & Liveness Detection
 * Menghitung Eye Aspect Ratio (EAR) pada frame cepat dan Euclidean Distance Vektor 128-dimensi.
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Elemen DOM
    const video = document.getElementById('webcamVideo');
    const canvas = document.getElementById('overlayCanvas');
    const btnStartCamera = document.getElementById('btnStartCamera');
    const btnSubmitAttendance = document.getElementById('btnSubmitAttendance');
    const btnSubmitText = document.getElementById('btnSubmitText');
    const btnRetryGps = document.getElementById('btnRetryGps');
    const modelLoadingState = document.getElementById('modelLoadingState');
    const loadingText = document.getElementById('loadingText');
    const statusAlert = document.getElementById('statusAlert');
    const faceGuide = document.getElementById('faceGuide');
    const guideBadge = document.getElementById('guideBadge');

    // Indikator Metrik
    const gpsIcon = document.getElementById('gpsIcon');
    const gpsStatusText = document.getElementById('gpsStatusText');
    const gpsCaptionText = document.getElementById('gpsCaptionText');
    const gpsRing = document.getElementById('gpsRing');
    const gpsRingLabel = document.getElementById('gpsRingLabel');
    const livenessIcon = document.getElementById('livenessIcon');
    const livenessStatusText = document.getElementById('livenessStatusText');
    const livenessRing = document.getElementById('livenessRing');
    const livenessRingLabel = document.getElementById('livenessRingLabel');
    const matchIcon = document.getElementById('matchIcon');
    const matchStatusText = document.getElementById('matchStatusText');
    const matchRing = document.getElementById('matchRing');
    const matchRingLabel = document.getElementById('matchRingLabel');
    const scanLaserLine = document.getElementById('scanLaserLine');
    const scanFaceSilhouette = document.getElementById('scanFaceSilhouette');
    const cameraLiveChip = document.getElementById('cameraLiveChip');
    const cameraLivePing = document.getElementById('cameraLivePing');
    const cameraLiveDot = document.getElementById('cameraLiveDot');
    const cameraLiveLabel = document.getElementById('cameraLiveLabel');
    const btnRetryModels = document.getElementById('btnRetryModels');
    const loadingSpinner = document.getElementById('loadingSpinner');
    const stepBadge1 = document.getElementById('stepBadge1');
    const stepBadge2 = document.getElementById('stepBadge2');
    const stepBadge3 = document.getElementById('stepBadge3');
    const todaySummaryLiveHint = document.getElementById('todaySummaryLiveHint');

    if (!video || !canvas) {
        return;
    }

    // 2. Konfigurasi & State
    const config = window.ATTENDANCE_CONFIG || {};
    const referenceDescriptor = config.referenceDescriptor ? new Float32Array(config.referenceDescriptor) : null;
    const MATCH_THRESHOLD = Number(config.thresholdDistance ?? 0.55);
    const MIN_CONFIDENCE = Number(config.minConfidenceScore ?? 0.85);
    const IS_FACE_APPROVED = config.isFaceApproved === true;
    const IS_COMPLETED_TODAY = config.isCompletedToday === true;
    const REQUIRE_LIVENESS = config.requireLiveness !== false && config.schoolSetting?.require_liveness !== false;
    const STORE_URL = config.storeUrl || '/attendance/record';
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';

    const MODEL_URL = '/models';
    const SCAN_INTERVAL_MS = 60;
    const DESCRIPTOR_REFRESH_MS = 450;
    const FACE_LOSS_LIVENESS_GRACE_MS = 2500;
    const BLINK_STUCK_TIMEOUT_MS = 3500;
    const WARMUP_FRAMES = 4;

    let modelsLoaded = false;
    let cameraActive = false;
    let isDetecting = false;
    let isSubmitting = false;
    let scanIntervalId = null;
    let currentStream = null;

    // State Geolocation
    let currentLatitude = null;
    let currentLongitude = null;
    let currentGpsDistance = null;
    let isGpsWithinRadius = true;
    let isGpsReady = false;
    let isFetchingGps = false;

    // State Liveness Blink & Baseline Adaptif
    let livenessVerified = !REQUIRE_LIVENESS;
    let eyeClosedDetected = false;
    let eyeClosedAt = 0;
    let minClosedEAR = null;
    let openBaselineEAR = null;
    let warmupSamples = [];

    // State Matcher & Timing
    let isFaceMatched = false;
    let latestDistance = null;
    let latestDescriptor = null;
    let latestConfidence = null;
    let lastDescriptorCheckAt = 0;
    let lastFaceSeenAt = 0;
    let lastAlertKey = '';

    // Helper: Alert Box
    function showAlert(type, message, key = '') {
        if (key && key === lastAlertKey) {
            return;
        }
        lastAlertKey = key;

        statusAlert.classList.remove(
            'hidden',
            'bg-emerald-50',
            'text-emerald-800',
            'border-emerald-200',
            'bg-red-50',
            'text-red-800',
            'border-red-200',
            'bg-amber-50',
            'text-amber-800',
            'border-amber-200',
            'bg-blue-50',
            'text-blue-800',
            'border-blue-200'
        );

        let borderClass = 'border-emerald-200';
        let bgClass = 'bg-emerald-50 text-emerald-800';

        if (type === 'error') {
            borderClass = 'border-red-200';
            bgClass = 'bg-red-50 text-red-800';
        } else if (type === 'warning') {
            borderClass = 'border-amber-200';
            bgClass = 'bg-amber-50 text-amber-800';
        } else if (type === 'info') {
            borderClass = 'border-blue-200';
            bgClass = 'bg-blue-50 text-blue-800';
        }

        statusAlert.className = `mb-6 p-4 rounded-xl text-sm border ${borderClass} ${bgClass} transition-all duration-200`;
        statusAlert.innerHTML = message;
    }

    function setStepComplete(badgeEl, num, completed) {
        if (!badgeEl) return;
        if (completed) {
            badgeEl.className = 'flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-[#49E82E] text-xs font-extrabold text-[#212A3E] transition-colors shadow-sm';
            badgeEl.innerHTML = '<svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="3" d="M5 13l4 4L19 7" /></svg>';
        } else {
            badgeEl.className = 'flex h-7 w-7 shrink-0 items-center justify-center rounded-full bg-white text-xs font-extrabold text-[#212A3E] transition-colors';
            badgeEl.textContent = String(num);
        }
    }

    function calculateHaversineMeters(lat1, lon1, lat2, lon2) {
        const toRad = (deg) => (deg * Math.PI) / 180;
        const R = 6371000;
        const dLat = toRad(lat2 - lat1);
        const dLon = toRad(lon2 - lon1);
        const a = Math.sin(dLat / 2) ** 2 + Math.cos(toRad(lat1)) * Math.cos(toRad(lat2)) * Math.sin(dLon / 2) ** 2;
        return R * (2 * Math.atan2(Math.sqrt(a), Math.sqrt(1 - a)));
    }

    function setCameraLiveUI(active) {
        if (scanLaserLine) scanLaserLine.classList.toggle('hidden', !active);
        if (scanFaceSilhouette) scanFaceSilhouette.classList.toggle('opacity-0', active);
        if (cameraLivePing) cameraLivePing.classList.toggle('hidden', !active);
        if (cameraLiveDot) {
            cameraLiveDot.classList.toggle('bg-emerald-400', active);
            cameraLiveDot.classList.toggle('bg-[#9BA4B5]', !active);
        }
        if (cameraLiveChip) {
            cameraLiveChip.classList.toggle('bg-emerald-500/15', active);
            cameraLiveChip.classList.toggle('border-emerald-400/50', active);
            cameraLiveChip.classList.toggle('bg-[#212A3E]/70', !active);
            cameraLiveChip.classList.toggle('border-[#9BA4B5]/40', !active);
        }
        if (cameraLiveLabel) {
            cameraLiveLabel.textContent = active ? 'LIVE SCAN • 60ms' : 'STANDBY • 60ms';
            cameraLiveLabel.classList.toggle('text-emerald-300', active);
            cameraLiveLabel.classList.toggle('text-[#F1F6F9]', !active);
        }
    }

    function stopCameraStream() {
        if (scanIntervalId !== null) {
            clearInterval(scanIntervalId);
            scanIntervalId = null;
        }
        if (currentStream) {
            currentStream.getTracks().forEach((track) => track.stop());
            currentStream = null;
        }
        video.srcObject = null;
        const ctx = canvas.getContext('2d');
        if (ctx) ctx.clearRect(0, 0, canvas.width, canvas.height);
        cameraActive = false;
        isDetecting = false;
        setCameraLiveUI(false);
        setGuideState('border-[#9BA4B5] border-dashed bg-[#9BA4B5]/10', REQUIRE_LIVENESS ? 'Posisikan Wajah & Berkedip' : 'Posisikan Wajah Di Sini', 'bg-[#212A3E]/85 border-white/20');
        btnStartCamera.disabled = false;
        btnStartCamera.classList.remove('opacity-50');
        btnStartCamera.innerHTML = `
            <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 10l4.553-2.276A1 1 0 0121 8.618v6.764a1 1 0 01-1.447.894L15 14M5 18h8a2 2 0 002-2V8a2 2 0 00-2-2H5a2 2 0 00-2 2v8a2 2 0 002 2z" />
            </svg>
            <span>Buka Kamera</span>
        `;
    }

    function updateMetricRing(ringEl, labelEl, pct, text) {
        if (ringEl && window.AppUI?.setRingProgress) {
            window.AppUI.setRingProgress(ringEl, pct);
        }
        if (labelEl && text !== undefined) {
            labelEl.textContent = text;
        }
    }

    function setGuideState(borderClass, badgeText, badgeClass) {
        faceGuide.classList.remove('border-[#9BA4B5]', 'border-dashed', 'bg-[#9BA4B5]/10', 'border-emerald-400', 'border-amber-400', 'border-red-400', 'bg-emerald-500/10', 'bg-amber-500/10', 'bg-red-500/10');
        faceGuide.classList.add(...borderClass.split(' '));
        guideBadge.textContent = badgeText;
        guideBadge.className = `absolute -top-3.5 left-1/2 z-20 -translate-x-1/2 ${badgeClass} text-[10px] uppercase font-bold text-white px-3.5 py-1 rounded-full border shadow-md whitespace-nowrap`;
    }

    function setNeutralIcon(el) {
        el.className = 'w-8 h-8 shrink-0 rounded-xl bg-[#F1F6F9] text-[#394867] flex items-center justify-center transition-colors';
    }

    function setSuccessIcon(el) {
        el.className = 'w-8 h-8 shrink-0 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center transition-colors';
    }

    function setWarningIcon(el) {
        el.className = 'w-8 h-8 shrink-0 rounded-xl bg-amber-100 text-amber-600 flex items-center justify-center transition-colors';
    }

    function setErrorIcon(el) {
        el.className = 'w-8 h-8 shrink-0 rounded-xl bg-red-100 text-red-600 flex items-center justify-center transition-colors';
    }

    function applyLivenessIdleUI() {
        if (!REQUIRE_LIVENESS) {
            livenessVerified = true;
            livenessStatusText.textContent = 'Liveness Nonaktif (Opsional)';
            setSuccessIcon(livenessIcon);
            updateMetricRing(livenessRing, livenessRingLabel, 100, '100%');
            return;
        }

        if (livenessVerified) {
            livenessStatusText.textContent = 'Liveness Lolos (Berkedip)';
            setSuccessIcon(livenessIcon);
            updateMetricRing(livenessRing, livenessRingLabel, 100, '100%');
        } else {
            livenessStatusText.textContent = 'Menunggu Deteksi Wajah';
            setNeutralIcon(livenessIcon);
            updateMetricRing(livenessRing, livenessRingLabel, 20, '0%');
        }
    }

    function resetFaceMatchState() {
        isFaceMatched = false;
        latestDistance = null;
        latestDescriptor = null;
        latestConfidence = null;
        lastDescriptorCheckAt = 0;
        matchStatusText.textContent = '-';
        setNeutralIcon(matchIcon);
        updateMetricRing(matchRing, matchRingLabel, 0, '0%');
        btnSubmitAttendance.disabled = true;
    }

    function resetLivenessCalibration() {
        eyeClosedDetected = false;
        eyeClosedAt = 0;
        minClosedEAR = null;
        openBaselineEAR = null;
        warmupSamples = [];
    }

    // 3. Permintaan Akses Geolocation GPS (dengan fallback akurasi standar)
    function initGeolocation(highAccuracy = true) {
        if (!navigator.geolocation) {
            gpsStatusText.textContent = 'GPS Tidak Didukung';
            setErrorIcon(gpsIcon);
            return;
        }

        if (isFetchingGps) {
            return;
        }

        isFetchingGps = true;
        gpsStatusText.textContent = highAccuracy ? 'Mencari Lokasi GPS...' : 'Mencari Lokasi Jaringan...';
        setNeutralIcon(gpsIcon);
        if (btnRetryGps) {
            btnRetryGps.classList.add('hidden');
        }

        navigator.geolocation.getCurrentPosition(
            (position) => {
                isFetchingGps = false;
                currentLatitude = position.coords.latitude;
                currentLongitude = position.coords.longitude;
                isGpsReady = true;

                const sLat = Number(config.schoolSetting?.school_latitude ?? 0);
                const sLon = Number(config.schoolSetting?.school_longitude ?? 0);
                const maxRadius = Number(config.schoolSetting?.radius_meter ?? 50);

                if (sLat !== 0 || sLon !== 0) {
                    currentGpsDistance = calculateHaversineMeters(currentLatitude, currentLongitude, sLat, sLon);
                    const roundedMeters = Math.round(currentGpsDistance);
                    isGpsWithinRadius = currentGpsDistance <= maxRadius;
                    gpsStatusText.textContent = `${roundedMeters} Meter`;
                    if (gpsCaptionText) {
                        gpsCaptionText.textContent = isGpsWithinRadius
                            ? `Dalam radius ${maxRadius}m (${currentLatitude.toFixed(4)}, ${currentLongitude.toFixed(4)})`
                            : `Di luar batas ${maxRadius}m (${currentLatitude.toFixed(4)}, ${currentLongitude.toFixed(4)})`;
                    }
                    if (isGpsWithinRadius) {
                        setSuccessIcon(gpsIcon);
                        updateMetricRing(gpsRing, gpsRingLabel, 100, '100%');
                        if (btnRetryGps) btnRetryGps.classList.add('hidden');
                    } else {
                        setWarningIcon(gpsIcon);
                        updateMetricRing(gpsRing, gpsRingLabel, 35, 'Luar');
                        if (btnRetryGps) btnRetryGps.classList.remove('hidden');
                    }
                } else {
                    currentGpsDistance = null;
                    isGpsWithinRadius = true;
                    gpsStatusText.textContent = `${currentLatitude.toFixed(4)}, ${currentLongitude.toFixed(4)}`;
                    setSuccessIcon(gpsIcon);
                    updateMetricRing(gpsRing, gpsRingLabel, 100, '100%');
                    if (btnRetryGps) btnRetryGps.classList.add('hidden');
                }
                setStepComplete(stepBadge1, 1, isGpsReady && isGpsWithinRadius);
                evaluateReadinessUI();
            },
            (error) => {
                isFetchingGps = false;
                // Jika high accuracy gagal/timeout di laptop atau indoor, coba fallback ke akurasi standar
                if (highAccuracy && error.code !== error.PERMISSION_DENIED) {
                    initGeolocation(false);
                    return;
                }

                console.error('GPS Error:', error.code, error.message);
                isGpsReady = false;
                gpsStatusText.textContent = error.code === error.PERMISSION_DENIED ? 'Izin GPS Ditolak' : 'GPS Gagal Dimuat';
                setWarningIcon(gpsIcon);
                updateMetricRing(gpsRing, gpsRingLabel, 15, '!');
                if (btnRetryGps) {
                    btnRetryGps.classList.remove('hidden');
                }
                showAlert(
                    'warning',
                    'Akses lokasi GPS perangkat belum tersedia atau belum diizinkan. Aktifkan izin lokasi lalu klik tombol <strong>Ulangi</strong> pada kartu Geofencing GPS.',
                    'gps-error'
                );
            },
            {
                enableHighAccuracy: highAccuracy,
                timeout: highAccuracy ? 10000 : 12000,
                maximumAge: highAccuracy ? 0 : 60000,
            }
        );
    }

    // 4. Hitung Jarak Euclidean 2D Landmark Mata
    function dist2D(p1, p2) {
        return Math.hypot(p1.x - p2.x, p1.y - p2.y);
    }

    // 5. Hitung Eye Aspect Ratio (EAR)
    // Left eye indices: 36..41 | Right eye indices: 42..47
    function calculateEAR(eyeLandmarks) {
        const p1 = eyeLandmarks[0];
        const p2 = eyeLandmarks[1];
        const p3 = eyeLandmarks[2];
        const p4 = eyeLandmarks[3];
        const p5 = eyeLandmarks[4];
        const p6 = eyeLandmarks[5];

        const vertical1 = dist2D(p2, p6);
        const vertical2 = dist2D(p3, p5);
        const horizontal = dist2D(p1, p4);

        if (horizontal === 0) return 0;
        return (vertical1 + vertical2) / (2.0 * horizontal);
    }

    // 6. Hitung Jarak Euclidean Antara Dua Vektor 128 Float
    function calculateEuclideanDistance(vecA, vecB) {
        let sum = 0.0;
        for (let i = 0; i < 128; i++) {
            const diff = vecA[i] - vecB[i];
            sum += diff * diff;
        }
        return Math.sqrt(sum);
    }

    // 7. Evaluasi Liveness Kedipan Mata (Adaptive EAR, tanpa cap 0.24 yang kaku)
    function processLivenessFrame(avgEAR, now) {
        if (!REQUIRE_LIVENESS || livenessVerified) {
            return;
        }

        // Kumpulkan sampel awal dan ambil rata-rata bagian atas agar kedipan saat awal tidak merusak baseline
        if (openBaselineEAR === null) {
            warmupSamples.push(avgEAR);
            if (warmupSamples.length < WARMUP_FRAMES) {
                livenessStatusText.textContent = `Kalibrasi Mata (${warmupSamples.length}/${WARMUP_FRAMES})...`;
                return;
            }
            const sorted = [...warmupSamples].sort((a, b) => a - b);
            const upperHalf = sorted.slice(Math.floor(sorted.length / 2));
            openBaselineEAR = upperHalf.reduce((a, b) => a + b, 0) / upperHalf.length;
        }

        // Jika terlalu lama tertahan pada state terpejam (mis. posisi kepala berubah), kalibrasi ulang otomatis
        if (eyeClosedDetected && now - eyeClosedAt > BLINK_STUCK_TIMEOUT_MS) {
            resetLivenessCalibration();
            livenessStatusText.textContent = 'Kedipkan mata sekali secara alami...';
            return;
        }

        // Adaptasikan baseline secara halus saat mata terbuka normal
        if (!eyeClosedDetected && avgEAR > openBaselineEAR * 0.90) {
            openBaselineEAR = openBaselineEAR * 0.85 + avgEAR * 0.15;
        }

        // Ambang tutup: penurunan >= 15% dari baseline terbuka (atau EAR sangat rendah <= 0.19)
        const closeThreshold = Math.max(0.18, Math.min(0.29, openBaselineEAR * 0.85));

        if (!eyeClosedDetected) {
            if (avgEAR <= closeThreshold || avgEAR <= 0.19) {
                eyeClosedDetected = true;
                eyeClosedAt = now;
                minClosedEAR = avgEAR;
                setWarningIcon(livenessIcon);
                updateMetricRing(livenessRing, livenessRingLabel, 65, '65%');
                livenessStatusText.textContent = `Kedipan Terdeteksi — Buka Mata (${avgEAR.toFixed(2)})`;
            } else {
                updateMetricRing(livenessRing, livenessRingLabel, 40, '40%');
                livenessStatusText.textContent = `Berkedip Sekali Sekarang (EAR: ${avgEAR.toFixed(2)})`;
            }
            return;
        }

        // Perbarui titik terendah selama mata terpejam
        if (minClosedEAR === null || avgEAR < minClosedEAR) {
            minClosedEAR = avgEAR;
        }

        // Ambang buka kembali: naik melewati closeThreshold dan mendekati baseline terbuka
        const openThreshold = Math.max(
            closeThreshold + 0.015,
            Math.min(openBaselineEAR * 0.92, minClosedEAR + 0.035)
        );

        if (avgEAR >= openThreshold) {
            livenessVerified = true;
            eyeClosedDetected = false;
            livenessStatusText.textContent = 'Liveness Lolos (Berkedip ✓)';
            setSuccessIcon(livenessIcon);
            updateMetricRing(livenessRing, livenessRingLabel, 100, '100%');
        } else {
            livenessStatusText.textContent = `Buka Mata Kembali (${avgEAR.toFixed(2)})`;
        }
    }

    // 8. Evaluasi Gabungan Status Tombol & Panduan Pesan untuk Pengguna
    function evaluateReadinessUI() {
        if (IS_COMPLETED_TODAY) {
            btnSubmitAttendance.disabled = true;
            return;
        }

        const confidenceReady = (latestConfidence ?? 0) >= MIN_CONFIDENCE;
        const gpsReadyAndValid = isGpsReady && isGpsWithinRadius;
        const allReady = IS_FACE_APPROVED && livenessVerified && isFaceMatched && gpsReadyAndValid && confidenceReady;

        setStepComplete(stepBadge1, 1, gpsReadyAndValid);
        setStepComplete(stepBadge2, 2, livenessVerified);
        setStepComplete(stepBadge3, 3, isFaceMatched && confidenceReady);

        if (todaySummaryLiveHint) {
            todaySummaryLiveHint.textContent = allReady ? 'Siap: Klik Catat Presensi!' : 'Masuk: Belum Rekam';
            todaySummaryLiveHint.classList.toggle('text-[#49E82E]', allReady);
        }

        btnSubmitAttendance.disabled = !allReady;

        if (!cameraActive) {
            return;
        }

        if (!IS_FACE_APPROVED) {
            showAlert('warning', 'Profil wajah Anda belum diverifikasi oleh Tata Usaha. Presensi belum dapat dilakukan.', 'not-approved');
            return;
        }

        if (latestDistance === null) {
            return;
        }

        if (!isFaceMatched) {
            showAlert('warning', `Wajah belum cocok dengan profil terdaftar (jarak ${latestDistance.toFixed(2)}, batas < ${MATCH_THRESHOLD.toFixed(2)}). Pastikan pencahayaan cukup dan hadap lurus ke kamera.`, 'face-mismatch');
        } else if (!confidenceReady) {
            showAlert('warning', `Kualitas deteksi wajah terlalu rendah (${(latestConfidence ?? 0).toFixed(2)} &lt; ${MIN_CONFIDENCE.toFixed(2)}). Dekatkan wajah ke kamera atau tambah pencahayaan.`, 'low-confidence');
        } else if (!livenessVerified) {
            showAlert('info', 'Wajah valid! Sekarang silakan <strong>berkedip sekali secara alami</strong> untuk menyelesaikan verifikasi liveness.', 'need-blink');
        } else if (!isGpsReady) {
            showAlert('warning', 'Wajah &amp; liveness valid! Menunggu lokasi GPS aktif. Jika GPS tertahan, klik <strong>Ulangi GPS</strong>.', 'need-gps');
        } else if (!isGpsWithinRadius) {
            showAlert('warning', `Posisi Anda (${Math.round(currentGpsDistance ?? 0)}m) masih di luar radius sekolah. Dekatkan ke area sekolah lalu klik <strong>Ulangi GPS</strong>.`, 'outside-gps');
        } else {
            showAlert('success', 'Semua verifikasi valid! Klik tombol <strong>Catat Presensi</strong> di bawah untuk menyimpan kehadiran.', 'all-ready');
        }
    }

    // 9. Muat Model Pre-Trained face-api.js
    async function loadModels() {
        if (IS_COMPLETED_TODAY) {
            modelLoadingState.classList.add('hidden');
            showAlert('info', 'Presensi masuk dan pulang untuk hari ini sudah tercatat lengkap.', 'completed-today');
            return;
        }

        try {
            if (typeof faceapi === 'undefined') {
                throw new Error('Pustaka face-api.js tidak ditemukan.');
            }
            if (btnRetryModels) btnRetryModels.classList.add('hidden');
            if (loadingSpinner) loadingSpinner.classList.remove('hidden');

            loadingText.textContent = 'Memuat Model (1/3) TinyFaceDetector...';
            await faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL);

            loadingText.textContent = 'Memuat Model (2/3) FaceLandmark68Net...';
            await faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL);

            loadingText.textContent = 'Memuat Model (3/3) FaceRecognitionNet...';
            await faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL);

            modelsLoaded = true;
            modelLoadingState.classList.add('hidden');
            showAlert(
                'info',
                REQUIRE_LIVENESS
                    ? 'Model AI biometrik siap. Klik <strong>Buka Kamera</strong> untuk memulai pemindaian presensi.'
                    : 'Model AI biometrik siap. Klik <strong>Buka Kamera</strong> untuk memindai wajah.',
                'models-ready'
            );
        } catch (error) {
            console.error('Gagal memuat model:', error);
            loadingText.textContent = 'Gagal Memuat Model AI';
            if (loadingSpinner) loadingSpinner.classList.add('hidden');
            if (btnRetryModels) btnRetryModels.classList.remove('hidden');
            showAlert('error', `Gagal memuat bobot model AI: ${error.message}`, 'model-error');
        }
    }

    // 10. Buka / Hentikan Aliran Kamera Webcam
    async function startCamera() {
        if (cameraActive) {
            stopCameraStream();
            showAlert('info', 'Kamera dijeda. Klik <strong>Buka Kamera</strong> untuk melanjutkan pemindaian.', 'camera-paused');
            return;
        }

        if (IS_COMPLETED_TODAY) {
            showAlert('info', 'Presensi hari ini sudah lengkap.', 'completed-today');
            return;
        }

        if (!modelsLoaded) {
            showAlert('warning', 'Menunggu pemuatan model selesai.', 'wait-models');
            return;
        }

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            showAlert('error', 'Browser memblokir akses kamera. Pastikan aplikasi dibuka melalui <strong>HTTPS</strong> atau <strong>localhost</strong>.', 'no-media-devices');
            return;
        }

        try {
            btnStartCamera.disabled = true;
            btnStartCamera.classList.add('opacity-50');

            const stream = await navigator.mediaDevices.getUserMedia({
                video: {
                    width: { ideal: 640 },
                    height: { ideal: 480 },
                    facingMode: 'user',
                },
                audio: false,
            });

            currentStream = stream;
            video.srcObject = stream;

            await new Promise((resolve, reject) => {
                const onReady = async () => {
                    try {
                        await video.play();
                        resolve();
                    } catch (playErr) {
                        reject(playErr);
                    }
                };

                if (video.readyState >= 1) {
                    onReady();
                } else {
                    video.onloadedmetadata = onReady;
                }
            });

            cameraActive = true;
            lastFaceSeenAt = Date.now();
            setCameraLiveUI(true);
            btnStartCamera.disabled = false;
            btnStartCamera.classList.remove('opacity-50');
            btnStartCamera.innerHTML = `
                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 10a1 1 0 011-1h4a1 1 0 011 1v4a1 1 0 01-1 1h-4a1 1 0 01-1-1v-4z" />
                </svg>
                <span>Jeda Kamera</span>
            `;

            if (!isGpsReady && !isFetchingGps) {
                initGeolocation(true);
            }

            startScanLoop();
            showAlert(
                'info',
                REQUIRE_LIVENESS
                    ? 'Kamera aktif. Posisikan wajah di dalam oval dan <strong>berkedip sekali</strong> secara alami.'
                    : 'Kamera aktif. Posisikan wajah di dalam oval untuk verifikasi identitas.',
                'camera-started'
            );
        } catch (err) {
            console.error('Kamera gagal dibuka:', err);
            btnStartCamera.disabled = false;
            btnStartCamera.classList.remove('opacity-50');
            showAlert('error', 'Tidak dapat mengakses webcam perangkat. Periksa izin kamera peramban.', 'camera-error');
        }
    }

    // 11. Loop Utama Deteksi Cepat (Landmark/EAR ~15 FPS) & Ekstraksi Descriptor Periodik
    function startScanLoop() {
        if (isDetecting) return;
        isDetecting = true;

        const displaySize = {
            width: video.videoWidth || 640,
            height: video.videoHeight || 480,
        };

        faceapi.matchDimensions(canvas, displaySize);

        const detectorOptions = new faceapi.TinyFaceDetectorOptions({
            inputSize: 320,
            scoreThreshold: 0.5,
        });

        let isProcessingFrame = false;

        scanIntervalId = setInterval(async () => {
            if (!cameraActive || video.paused || video.ended || isSubmitting || isProcessingFrame) return;
            isProcessingFrame = true;

            try {
                const now = Date.now();
                // Jangan jalankan descriptor ResNet yang berat saat mata sedang proses berkedip agar frame terpejam tidak terlewat
                const shouldComputeDescriptor =
                    Boolean(referenceDescriptor) &&
                    !eyeClosedDetected &&
                    (latestDescriptor === null || now - lastDescriptorCheckAt >= DESCRIPTOR_REFRESH_MS);

                const task = faceapi.detectSingleFace(video, detectorOptions).withFaceLandmarks();
                const detection = shouldComputeDescriptor ? await task.withFaceDescriptor() : await task;

                const ctx = canvas.getContext('2d');
                ctx.clearRect(0, 0, canvas.width, canvas.height);

                if (!detection) {
                    const missingDuration = now - lastFaceSeenAt;
                    if (missingDuration > 350) {
                        resetFaceMatchState();
                        setGuideState('border-[#9BA4B5] border-dashed bg-[#9BA4B5]/10', 'Posisikan Wajah Di Sini', 'bg-[#212A3E]/85 border-white/20');
                    }

                    if (REQUIRE_LIVENESS && missingDuration > FACE_LOSS_LIVENESS_GRACE_MS) {
                        livenessVerified = false;
                        resetLivenessCalibration();
                        applyLivenessIdleUI();
                    }
                    return;
                }

                lastFaceSeenAt = now;

                const resizedDetection = faceapi.resizeResults(detection, displaySize);
                faceapi.draw.drawDetections(canvas, resizedDetection);
                faceapi.draw.drawFaceLandmarks(canvas, resizedDetection);

                // Perbarui skor deteksi wajah dari setiap frame
                latestConfidence = Number((detection.detection?.score ?? 0).toFixed(4));

                // A. Deteksi Liveness Kedipan Mata Adaptif
                const landmarks = detection.landmarks.positions;
                const leftEye = landmarks.slice(36, 42);
                const rightEye = landmarks.slice(42, 48);
                const avgEAR = (calculateEAR(leftEye) + calculateEAR(rightEye)) / 2.0;

                processLivenessFrame(avgEAR, now);

                // B. Pencocokan Vektor (Euclidean Distance) pada frame descriptor
                if (referenceDescriptor && detection.descriptor) {
                    lastDescriptorCheckAt = now;
                    latestDescriptor = Array.from(detection.descriptor);
                    latestDistance = calculateEuclideanDistance(detection.descriptor, referenceDescriptor);
                    isFaceMatched = latestDistance < MATCH_THRESHOLD;
                }

                // Perbarui UI pencocokan berdasarkan jarak & skor keyakinan terbaru
                if (!referenceDescriptor) {
                    matchStatusText.textContent = 'Vektor Acuan Kosong';
                    setWarningIcon(matchIcon);
                    updateMetricRing(matchRing, matchRingLabel, 0, '0%');
                } else if (latestDistance !== null) {
                    const confidenceReady = (latestConfidence ?? 0) >= MIN_CONFIDENCE;
                    const matchPct = Math.max(0, Math.min(100, Math.round((latestConfidence ?? 0) * 100)));

                    if (isFaceMatched && confidenceReady) {
                        matchStatusText.textContent = `Skor ${latestConfidence.toFixed(2)} (Dist: ${latestDistance.toFixed(2)})`;
                        setSuccessIcon(matchIcon);
                        updateMetricRing(matchRing, matchRingLabel, matchPct, `${matchPct}%`);
                        setGuideState('border-emerald-400 bg-emerald-500/10', livenessVerified ? 'Wajah Sesuai & Valid' : 'Wajah Cocok — Silakan Berkedip', 'bg-emerald-600 border-emerald-400');
                    } else if (isFaceMatched && !confidenceReady) {
                        matchStatusText.textContent = `Skor Rendah (${latestConfidence.toFixed(2)} < ${MIN_CONFIDENCE.toFixed(2)})`;
                        setWarningIcon(matchIcon);
                        updateMetricRing(matchRing, matchRingLabel, matchPct, `${matchPct}%`);
                        setGuideState('border-amber-400 bg-amber-500/10', 'Dekatkan Wajah / Tambah Cahaya', 'bg-amber-600 border-amber-400');
                    } else {
                        matchStatusText.textContent = `Tidak Cocok (${latestDistance.toFixed(2)} >= ${MATCH_THRESHOLD.toFixed(2)})`;
                        setErrorIcon(matchIcon);
                        updateMetricRing(matchRing, matchRingLabel, Math.min(40, matchPct), `${Math.min(40, matchPct)}%`);
                        setGuideState('border-red-400 bg-red-500/10', 'Wajah Berbeda', 'bg-red-600 border-red-400');
                    }
                }

                // C. Evaluasi Tombol Kirim Presensi & Pesan Panduan
                evaluateReadinessUI();
            } catch (err) {
                console.warn('Scan iteration error:', err);
            } finally {
                isProcessingFrame = false;
            }
        }, SCAN_INTERVAL_MS);
    }

    // 12. Pengiriman Data Presensi ke Backend
    async function submitAttendance() {
        if (!IS_FACE_APPROVED) {
            showAlert('warning', 'Profil wajah Anda belum diverifikasi oleh Tata Usaha. Presensi belum dapat dilakukan.');
            return;
        }

        if (!isGpsReady || currentLatitude === null || currentLongitude === null) {
            showAlert('warning', 'Menunggu titik koordinat GPS akurat...');
            return;
        }

        if (REQUIRE_LIVENESS && !livenessVerified) {
            showAlert('warning', 'Harap lakukan kedipan mata terlebih dahulu untuk verifikasi liveness.');
            return;
        }

        if (!isFaceMatched || !latestDescriptor) {
            showAlert('error', 'Wajah belum cocok dengan profil biometrik Anda.');
            return;
        }

        if ((latestConfidence ?? 0) < MIN_CONFIDENCE) {
            showAlert('warning', `Skor keyakinan deteksi wajah terlalu rendah (${latestConfidence ?? 0}). Minimal ${MIN_CONFIDENCE}.`);
            return;
        }

        isSubmitting = true;
        btnSubmitAttendance.disabled = true;
        btnSubmitText.textContent = 'Menyimpan Presensi...';
        showAlert('info', 'Mengirim data presensi dan memvalidasi geofencing sekolah...', 'submitting');

        try {
            const payload = {
                user_id: config.userId,
                latitude: currentLatitude,
                longitude: currentLongitude,
                face_descriptor: latestDescriptor,
                confidence_score: latestConfidence ?? 0,
                liveness_passed: REQUIRE_LIVENESS ? livenessVerified : true,
            };

            const response = await fetch(STORE_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
                body: JSON.stringify(payload),
            });

            const result = await response.json();

            if (!response.ok) {
                if (result.code === 'LIVENESS_FAILED' && REQUIRE_LIVENESS) {
                    livenessVerified = false;
                    resetLivenessCalibration();
                    applyLivenessIdleUI();
                }
                const code = result.code ? `[${result.code}] ` : '';
                throw new Error(`${code}${result.message || 'Gagal merekam presensi.'}`);
            }

            const successType = result.type === 'check_out' ? 'Check-Out (Pulang)' : 'Check-In (Masuk)';

            showAlert(
                'success',
                `
                <div class="flex items-center space-x-2">
                    <svg class="w-5 h-5 text-emerald-600" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                    </svg>
                    <span><strong>${successType} Berhasil!</strong> ${result.message}</span>
                </div>
            `,
                'submit-success'
            );

            btnSubmitText.textContent = 'Presensi Tercatat';

            if (scanIntervalId !== null) {
                clearInterval(scanIntervalId);
                scanIntervalId = null;
            }
            if (scanLaserLine) {
                scanLaserLine.classList.add('hidden');
            }
            if (currentStream) {
                currentStream.getTracks().forEach((track) => track.stop());
            }

            // Populate & Show 04 - Overlay Sukses Presensi Modal
            const successModal = document.getElementById('attendanceSuccessModal');
            if (successModal && window.AppUI?.openModal) {
                const att = result.data?.attendance || {};
                const usr = result.data?.user || {};
                const ver = result.data?.verification || {};
                const geo = result.data?.geofence || {};

                const titleEl = document.getElementById('successModalTitle');
                const teacherEl = document.getElementById('successModalTeacher');
                const timeEl = document.getElementById('successModalTime');
                const bioEl = document.getElementById('successModalBio');
                const geoEl = document.getElementById('successModalGeo');

                if (titleEl) {
                    titleEl.textContent = result.type === 'check_out' ? 'Presensi Pulang Berhasil!' : 'Presensi Masuk Berhasil!';
                }
                if (teacherEl) {
                    teacherEl.textContent = `${usr.name || '-'} (${usr.nip || '-'})`;
                }
                if (timeEl) {
                    const recTime = result.type === 'check_out' ? (att.check_out_time || '-') : (att.check_in_time || '-');
                    const statusLabel = att.status === 'terlambat' ? 'Terlambat' : 'Hadir Tepat Waktu';
                    timeEl.textContent = `${recTime} WIB • ${statusLabel}`;
                }
                if (bioEl) {
                    const sc = ver.confidence_score ?? latestConfidence ?? 0;
                    const ds = ver.distance ?? latestDistance ?? 0;
                    bioEl.textContent = `Skor ${Number(sc).toFixed(2)} • Jarak ${Number(ds).toFixed(2)}`;
                }
                if (geoEl) {
                    const distM = geo.distance !== undefined ? `${Math.round(Number(geo.distance))}m` : 'Valid';
                    geoEl.textContent = `${REQUIRE_LIVENESS ? 'Kedipan Valid' : 'Liveness Opsional'} • Radius ${distM}`;
                }

                window.AppUI.openModal('attendanceSuccessModal');
            } else {
                setTimeout(() => {
                    window.location.reload();
                }, 2000);
            }
        } catch (error) {
            console.error('Error saat submit presensi:', error);
            showAlert('error', `Presensi gagal: ${error.message}`, 'submit-error');
            isSubmitting = false;
            btnSubmitText.textContent = 'Coba Kirim Ulang';
            evaluateReadinessUI();
        }
    }

    // Cleanup kamera saat meninggalkan halaman
    window.addEventListener('beforeunload', () => {
        if (scanIntervalId !== null) {
            clearInterval(scanIntervalId);
        }
        if (currentStream) {
            currentStream.getTracks().forEach((track) => track.stop());
        }
    });

    // 13. Event Listeners & Inisialisasi Awal
    btnStartCamera.addEventListener('click', startCamera);
    btnSubmitAttendance.addEventListener('click', submitAttendance);
    if (btnRetryGps) {
        btnRetryGps.addEventListener('click', () => initGeolocation(true));
    }
    if (btnRetryModels) {
        btnRetryModels.addEventListener('click', () => loadModels());
    }

    applyLivenessIdleUI();
    initGeolocation(true);
    loadModels();
});
