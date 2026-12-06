/**
 * Presensi Wajah Guru - Client-Side Face Enrollment Module
 * Menggunakan face-api.js (TinyFaceDetector, FaceLandmark68Net, FaceRecognitionNet)
 */

document.addEventListener('DOMContentLoaded', () => {
    // 1. Inisialisasi Elemen DOM
    const video = document.getElementById('webcamVideo');
    const canvas = document.getElementById('overlayCanvas');
    const btnStartCamera = document.getElementById('btnStartCamera');
    const btnCapture = document.getElementById('btnCapture');
    const btnCaptureText = document.getElementById('btnCaptureText');
    const modelLoadingState = document.getElementById('modelLoadingState');
    const loadingText = document.getElementById('loadingText');
    const progressContainer = document.getElementById('progressContainer');
    const progressBar = document.getElementById('progressBar');
    const progressCount = document.getElementById('progressCount');
    const statusAlert = document.getElementById('statusAlert');
    const faceGuide = document.getElementById('faceGuide');

    if (!video || !canvas) {
        return;
    }

    // 2. State & Konfigurasi
    const MODEL_URL = '/models';
    const TARGET_SAMPLES = 5;
    const CSRF_TOKEN = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
    const STORE_URL = '/profile/enroll-face';

    let modelsLoaded = false;
    let cameraActive = false;
    let isDetecting = false;
    let isEnrolling = false;
    let isProcessingFrame = false;
    let detectionInterval = null;
    let currentStream = null;
    let collectedDescriptors = [];
    let latestDetection = null;

    // Helper: Tampilkan Alert
    function showAlert(type, message) {
        statusAlert.classList.remove('hidden', 'bg-emerald-50', 'text-emerald-800', 'border-emerald-200', 'bg-red-50', 'text-red-800', 'border-red-200', 'bg-amber-50', 'text-amber-800', 'border-amber-200');
        
        let borderClass = 'border-emerald-200';
        let bgClass = 'bg-emerald-50 text-emerald-800';

        if (type === 'error') {
            borderClass = 'border-red-200';
            bgClass = 'bg-red-50 text-red-800';
        } else if (type === 'warning') {
            borderClass = 'border-amber-200';
            bgClass = 'bg-amber-50 text-amber-800';
        }

        statusAlert.className = `p-4 rounded-xl text-sm border ${borderClass} ${bgClass} transition-all duration-200`;
        statusAlert.innerHTML = message;
    }

    // Helper: Sembunyikan Alert
    function hideAlert() {
        statusAlert.classList.add('hidden');
    }

    // 3. Muat Model Pre-trained face-api.js
    async function loadModels() {
        try {
            if (typeof faceapi === 'undefined') {
                throw new Error('Pustaka face-api.js belum dimuat di peramban.');
            }

            loadingText.textContent = 'Memuat TinyFaceDetector...';
            await faceapi.nets.tinyFaceDetector.loadFromUri(MODEL_URL);

            loadingText.textContent = 'Memuat FaceLandmark68Net...';
            await faceapi.nets.faceLandmark68Net.loadFromUri(MODEL_URL);

            loadingText.textContent = 'Memuat FaceRecognitionNet...';
            await faceapi.nets.faceRecognitionNet.loadFromUri(MODEL_URL);

            modelsLoaded = true;
            modelLoadingState.classList.add('hidden');
            showAlert('success', 'Model AI biometrik berhasil dimuat. Silakan klik <strong>Buka Kamera</strong>.');
        } catch (error) {
            console.error('Error saat memuat model:', error);
            loadingText.textContent = 'Gagal Memuat Model AI';
            showAlert('error', `Gagal memuat model biometrik: ${error.message}. Pastikan file di folder <code>/public/models/</code> tersedia.`);
        }
    }

    // 4. Inisialisasi Akses Kamera (WebRTC getUserMedia)
    async function startCamera() {
        if (!modelsLoaded) {
            showAlert('warning', 'Harap tunggu hingga model AI selesai dimuat.');
            return;
        }

        if (!navigator.mediaDevices || !navigator.mediaDevices.getUserMedia) {
            showAlert('error', 'Browser memblokir akses kamera. Pastikan aplikasi dibuka melalui <strong>HTTPS</strong> atau <strong>localhost</strong>.');
            return;
        }

        try {
            btnStartCamera.disabled = true;
            btnStartCamera.classList.add('opacity-50');

            const constraints = {
                video: {
                    width: { ideal: 640 },
                    height: { ideal: 480 },
                    facingMode: 'user',
                },
                audio: false,
            };

            const stream = await navigator.mediaDevices.getUserMedia(constraints);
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
            btnStartCamera.innerHTML = `
                <svg class="w-4 h-4 text-emerald-600" fill="none" stroke="currentColor" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7" />
                </svg>
                <span>Kamera Aktif</span>
            `;

            startDetectionLoop();
            showAlert('info', 'Kamera siap. Posisikan wajah tepat di area oval.');
        } catch (error) {
            console.error('Error saat membuka kamera:', error);
            btnStartCamera.disabled = false;
            btnStartCamera.classList.remove('opacity-50');

            let errMessage = 'Tidak dapat mengakses kamera perangkat.';
            if (error.name === 'NotAllowedError') {
                errMessage = 'Izin akses kamera ditolak oleh peramban. Silakan izinkan akses kamera.';
            } else if (error.name === 'NotFoundError') {
                errMessage = 'Perangkat kamera tidak ditemukan.';
            }

            showAlert('error', errMessage);
        }
    }

    // 5. Loop Deteksi & Visualisasi Landmark
    function startDetectionLoop() {
        if (isDetecting) return;
        isDetecting = true;

        const displaySize = {
            width: video.videoWidth || 640,
            height: video.videoHeight || 480,
        };

        faceapi.matchDimensions(canvas, displaySize);

        const options = new faceapi.TinyFaceDetectorOptions({
            inputSize: 320,
            scoreThreshold: 0.5,
        });

        detectionInterval = setInterval(async () => {
            if (!cameraActive || video.paused || video.ended || isProcessingFrame) return;
            isProcessingFrame = true;

            try {
                // Deteksi wajah tunggal, landmark 68 titik, dan ekstraksi descriptor 128 float
                const detection = await faceapi
                    .detectSingleFace(video, options)
                    .withFaceLandmarks()
                    .withFaceDescriptor();

                latestDetection = detection;

                const ctx = canvas.getContext('2d');
                ctx.clearRect(0, 0, canvas.width, canvas.height);

                if (detection) {
                    const resizedDetection = faceapi.resizeResults(detection, displaySize);

                    // Gambar bounding box & landmark titik wajah
                    faceapi.draw.drawDetections(canvas, resizedDetection);
                    faceapi.draw.drawFaceLandmarks(canvas, resizedDetection);

                    // Update styling indikator panduan
                    faceGuide.classList.remove('border-white/50', 'border-red-400');
                    faceGuide.classList.add('border-emerald-400');

                    if (!isEnrolling) {
                        btnCapture.disabled = false;
                    }

                    // Jika sedang dalam proses rekam (Enrollment Sampling)
                    if (isEnrolling && detection.descriptor) {
                        sampleFaceFrame(detection.descriptor);
                    }
                } else {
                    faceGuide.classList.remove('border-emerald-400');
                    faceGuide.classList.add('border-white/50');

                    if (!isEnrolling) {
                        btnCapture.disabled = true;
                    }
                }
            } catch (err) {
                console.warn('Deteksi frame gagal:', err);
            } finally {
                isProcessingFrame = false;
            }
        }, 120);
    }

    // 6. Pengambilan Sampel Multi-Frame Stabil
    function sampleFaceFrame(descriptor) {
        if (!isEnrolling || collectedDescriptors.length >= TARGET_SAMPLES) {
            return;
        }

        // Salin nilai float array
        collectedDescriptors.push(Array.from(descriptor));

        const count = collectedDescriptors.length;
        const percent = Math.min(100, Math.round((count / TARGET_SAMPLES) * 100));

        progressBar.style.width = `${percent}%`;
        progressCount.textContent = `${count} / ${TARGET_SAMPLES} Frame`;

        if (count >= TARGET_SAMPLES) {
            isEnrolling = false;
            finalizeEnrollment();
        }
    }

    // Mulai Proses Perekaman Wajah
    function startEnrollment() {
        if (!latestDetection || !latestDetection.descriptor) {
            showAlert('warning', 'Wajah belum terdeteksi secara stabil. Hadap lurus ke kamera.');
            return;
        }

        isEnrolling = true;
        collectedDescriptors = [];
        btnCapture.disabled = true;
        btnCaptureText.textContent = 'Merekam Sampel Wajah...';
        progressContainer.classList.remove('hidden');
        progressBar.style.width = '0%';
        progressCount.textContent = `0 / ${TARGET_SAMPLES} Frame`;
        showAlert('warning', 'Tahan posisi wajah Anda selama 2 detik...');
    }

    // 7. Hitung Rata-rata Vektor & Kirimkan ke Backend
    async function finalizeEnrollment() {
        btnCaptureText.textContent = 'Memproses Vektor...';
        showAlert('warning', 'Menghitung rata-rata vektor deskriptor biometrik 128-dimensi...');

        // Hitung rata-rata tiap elemen vektor (128 dimensi)
        const averagedDescriptor = new Array(128).fill(0);
        const total = collectedDescriptors.length;

        for (let i = 0; i < total; i++) {
            const desc = collectedDescriptors[i];
            for (let j = 0; j < 128; j++) {
                averagedDescriptor[j] += desc[j];
            }
        }

        for (let j = 0; j < 128; j++) {
            averagedDescriptor[j] = Number((averagedDescriptor[j] / total).toFixed(6));
        }

        try {
            const response = await fetch(STORE_URL, {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                    'Accept': 'application/json',
                    'X-CSRF-TOKEN': CSRF_TOKEN,
                },
                body: JSON.stringify({
                    face_descriptor: averagedDescriptor,
                }),
            });

            const result = await response.json();

            if (!response.ok) {
                const message = result.message || 'Gagal menyimpan profil wajah.';
                throw new Error(message);
            }

            const statusLabel = result.data?.status_label || 'Tersimpan';
            const isApproved = result.data?.is_approved === true;

            showAlert(isApproved ? 'success' : 'warning', `
                <div class="flex items-center space-x-2">
                    <svg class="w-5 h-5 ${isApproved ? 'text-emerald-600' : 'text-amber-600'}" fill="currentColor" viewBox="0 0 20 20">
                        <path fill-rule="evenodd" d="M10 18a8 8 0 100-16 8 8 0 000 16zm3.707-9.293a1 1 0 00-1.414-1.414L9 10.586 7.707 9.293a1 1 0 00-1.414 1.414l2 2a1 1 0 001.414 0l4-4z" clip-rule="evenodd" />
                    </svg>
                    <span><strong>${statusLabel}!</strong> ${result.message}</span>
                </div>
            `);

            btnCaptureText.textContent = 'Perbarui Wajah Lagi';
            btnCapture.disabled = false;
            progressContainer.classList.add('hidden');
        } catch (error) {
            console.error('Gagal mengirimkan profil wajah:', error);
            showAlert('error', `Gagal menyimpan profil: ${error.message}`);
            btnCaptureText.textContent = 'Coba Rekam Ulang';
            btnCapture.disabled = false;
        }
    }

    // 8. Event Listeners
    btnStartCamera.addEventListener('click', startCamera);
    btnCapture.addEventListener('click', startEnrollment);

    window.addEventListener('beforeunload', () => {
        if (detectionInterval !== null) {
            clearInterval(detectionInterval);
        }
        if (currentStream) {
            currentStream.getTracks().forEach((track) => track.stop());
        }
    });

    // Otomatis memuat model AI saat halaman dibuka
    loadModels();
});
