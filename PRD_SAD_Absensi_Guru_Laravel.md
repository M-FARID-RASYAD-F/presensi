# Dokumen Spesifikasi Sistem: Presensi Wajah Guru (Smart Attendance)

Dokumen ini memuat **Product Requirements Document (PRD)** dan **Software Architecture Document (SAD)** untuk sistem absensi digital guru berbasis web dengan kombinasi **Laravel** dan pemrosesan biometrik wajah di sisi klien (*Client-Side AI* menggunakan `face-api.js` / MediaPipe).

---

# BAGIAN 1: Product Requirements Document (PRD)

## 1. Informasi Dokumen
* **Nama Proyek:** Presensi Wajah Guru (*Smart Teacher Attendance System*)
* **Versi:** 1.0.0
* **Status:** Draft / Review
* **Target Rilis:** Q4 2026
* **Penanggung Jawab:** Tim Pengembang & Tim Tata Usaha Sekolah

---

## 2. Latar Belakang & Tujuan

### 2.1 Latar Belakang
Metode presensi konvensional di lingkungan sekolah (seperti tanda tangan manual, kartu RFID, atau mesin *fingerprint*) memiliki beberapa kelemahan:
* Rentan titip absen atau pemalsuan tanda tangan.
* Antrean panjang di depan satu perangkat fisik pada jam sibuk masuk sekolah.
* Risiko kerusakan perangkat fisik biometrik eksternal dan biaya perawatan berkala.

### 2.2 Tujuan Produk
1. **Efisiensi:** Menyediakan sistem absensi cepat ($< 3$ detik per guru) menggunakan kamera perangkat peramban (*webcam* laptop/tablet kios/smartphone).
2. **Integritas Data:** Mencegah kecurangan presensi melalui verifikasi biometrik wajah dan deteksi keaslian fisik (*liveness detection*).
3. **Efisiensi Infrastruktur:** Mengurangi beban komputasi server sekolah dengan memindahkan inferensi model AI ke peramban (*browser*) pengguna.
4. **Otomasi Pelaporan:** Menyediakan rekapitulasi kehadiran *real-time* untuk Kepala Sekolah dan staf Tata Usaha (TU).

---

## 3. Persona Pengguna

| Persona | Peran | Tanggung Jawab & Kebutuhan |
| :--- | :--- | :--- |
| **Guru** | Pengguna Akhir | Mendaftarkan wajah biometrik, melakukan absensi harian (*check-in* & *check-out*), memantau riwayat kehadiran, serta mengajukan izin/cuti. |
| **Staf Tata Usaha (TU)** | Administrator Operasional | Memvalidasi data registrasi biometrik guru, mengelola jadwal dinas/piket, memantau absensi harian, dan mencetak laporan bulanan. |
| **Kepala Sekolah** | Pimpinan / Manajerial | Memantau ringkasan persentase kehadiran guru secara berkala melalui dashboard analitik. |

---

## 4. Ruang Lingkup Proyek (*Project Scope*)

### 4.1 In-Scope
* Registrasi wajah guru (*face enrollment*) dan ekstraksi menjadi vektor fitur 128-dimensi.
* Presensi mandiri atau mode kios sekolah dengan deteksi wajah dan verifikasi *liveness* pasif/aktif (kedipan mata).
* Pembatasan radius lokasi (*geofencing*) berbasis koordinat GPS sekolah.
* Manajemen jadwal masuk, pulang, dan batas toleransi keterlambatan.
* Ekspor laporan presensi periodik ke format Excel dan PDF.

### 4.2 Out-of-Scope
* Integrasi penggajian otomatis (*payroll engine* kompleks).
* Sinkronisasi data ke mesin biometrik fisik lama (*legacy fingerprint hardware*).

---

## 5. Kebutuhan Fungsional (*Functional Requirements*)

| ID | Fitur | Deskripsi | Prioritas |
| :--- | :--- | :--- | :--- |
| **FR-01** | **Face Enrollment** | Guru mendaftarkan wajah di hadapan kamera. Sistem mengekstrak vektor deskriptor (128 nilai float) dan menyimpannya ke profil guru. | P0 (*Must-Have*) |
| **FR-02** | **Face Scan Attendance** | Kamera mendeteksi wajah guru, mencocokkan kemiripan vektor di sisi klien, dan mengirim data presensi ke server. | P0 (*Must-Have*) |
| **FR-03** | **Liveness Detection** | Mendeteksi kedipan mata (*Eye Blink Detection*) sebelum proses pencocokan untuk mencegah spoofing foto/video layar. | P1 (*High*) |
| **FR-04** | **Geofencing GPS** | Memverifikasi koordinat lokasi perangkat saat absensi agar berada di dalam batas radius sekolah. | P1 (*High*) |
| **FR-05** | **Manajemen Jadwal** | Admin dapat mengatur jam masuk, batas toleransi keterlambatan (*late threshold*), dan jam pulang. | P0 (*Must-Have*) |
| **FR-06** | **Manajemen Izin/Sakit** | Guru dapat mengunggah bukti surat izin/sakit, dan admin dapat menyetujui atau menolak permohonan. | P2 (*Medium*) |
| **FR-07** | **Laporan & Rekapitulasi** | Rekap kehadiran per guru, per periode tanggal, serta statistik keterlambatan dalam format XLSX/PDF. | P1 (*High*) |

---

## 6. Kebutuhan Non-Fungsional (*Non-Functional Requirements*)

1. **Kecepatan Inferensi & Latensi:**
   * Waktu *cold-load* bobot model AI di browser maksimal 3–5 detik pada koneksi internet standar (di-cache untuk pemuatan berikutnya).
   * Proses verifikasi wajah di browser berjalan $\le 500 \text{ ms}$.
2. **Keamanan & Perlindungan Privasi:**
   * **Privasi Biometrik:** Database tidak menyimpan foto mentah beresolusi tinggi, hanya menyimpan representasi matematis (*face embedding*).
   * **Protokol:** Wajib menggunakan HTTPS untuk enkripsi data in-transit dan pemenuhan izin browser terhadap Media Capture API.
3. **Kompatibilitas Peramban:**
   * Kompatibel dengan browser modern yang mendukung WebGL dan WebRTC (Google Chrome, Mozilla Firefox, Microsoft Edge, Safari iOS/macOS).

---

# BAGIAN 2: Software Architecture Document (SAD)

## 1. Arsitektur Tingkat Tinggi (*High-Level Architecture*)

Aplikasi menggunakan pola **Decoupled Client-Side Inferencing with Monolithic Business Engine**. Seluruh beban komputasi visual (deteksi, *landmark*, dan deskriptor) dijalankan di peramban pengguna melalui WebGL/TensorFlow.js, sedangkan Laravel mengelola autentikasi, validasi geolokasi, pencatatan waktu, dan penyimpanan database.

```
+-------------------------------------------------------------------------+
|                              CLIENT BROWSER                             |
|                                                                         |
|  [Webcam Video Stream]                                                  |
|          │                                                              |
|          ▼                                                              |
|  [face-api.js / TensorFlow.js WebGL Engine]                             |
|   ├── Tiny Face Detector (Deteksi bounding box wajah)                   |
|   ├── Face Landmark 68 Net (Deteksi koordinat mata -> Liveness Check)   |
|   └── Face Recognition Net (Ekstraksi 128-d Float Vector)               |
|          │                                                              |
|          ▼                                                              |
|  [Client Matching / Serialization]                                      |
+─────────────────────────────────────────────────────────────────────────+
                           │
                           │ HTTPS POST Payload:
                           │ {
                           │   "user_id": 12,
                           │   "matched_distance": 0.38,
                           │   "latitude": -0.51234,
                           │   "longitude": 101.44567,
                           │   "_token": "csrf_token..."
                           │ }
                           ▼
+-------------------------------------------------------------------------+
|                       LARAVEL APPLICATION SERVER                        |
|                                                                         |
|  [Routing & Middleware (VerifyCsrfToken, Authenticate, RateLimiter)]    |
|          │                                                              |
|          ▼                                                              |
|  [AttendanceController]                                                 |
|   ├── Validasi Geofencing (Formula Haversine vs School Coordinate)      |
|   ├── Validasi Ambang Batas Kecocokan (Threshold Distance <= 0.55)      |
|   └── Pengecekan Aturan Waktu (Hadir Tepat Waktu / Terlambat)           |
|          │                                                              |
|          ▼                                                              |
|  [Database Engine: MySQL / MariaDB]                                     |
|   ├── users                                                             |
|   ├── teacher_face_profiles (Vektor JSON)                               |
|   ├── attendances                                                       |
|   └── school_settings                                                   |
+-------------------------------------------------------------------------+
```

---

## 2. Alur Teknis & Algoritma (*Technical Workflows*)

### 2.1 Alur Registrasi Wajah (*Face Enrollment*)
1. Guru atau admin membuka halaman pendaftaran biometrik.
2. Browser mengunduh model pra-terlatih (`tiny_face_detector`, `face_landmark_68`, `face_recognition`) dari direktori static `/public/models/`.
3. Guru memposisikan wajah di area pandang kamera.
4. Sistem mengambil 3–5 tangkapan frame wajah stabil dan menghitung nilai rata-rata dari vektor embedding 128-dimensi:
   $$V = \begin{bmatrix} v_1, v_2, v_3, \dots, v_{128} \end{bmatrix}$$
5. Array dikirim ke endpoint Laravel `POST /teacher/face-profile` dan disimpan ke dalam kolom berformat `JSON`.

### 2.2 Alur Presensi & Deteksi Keaslian (*Liveness & Attendance*)
1. Halaman scan absensi memuat data vektor referensi milik guru yang sedang login (atau seluruh vektor guru aktif jika menggunakan tablet/kios bersama).
2. **Pemeriksaan Liveness (Kedipan Mata):**
   * Menghitung nilai *Eye Aspect Ratio* (EAR) berdasarkan 6 titik koordinat landmark mata:
     $$EAR = \frac{|p_2 - p_6| + |p_3 - p_5|}{2 \cdot |p_1 - p_4|}$$
   * Jika nilai $EAR$ turun di bawah ambang batas ($< 0.20$) kemudian kembali normal dalam rentang 3 detik, subjek dinyatakan valid (berkedip).
3. **Pencocokan Wajah (Euclidean Distance):**
   * Sistem menghitung jarak antara vektor hasil pemindaian langsung ($A$) dan vektor master yang terdaftar ($B$):
     $$\text{Distance} = \sqrt{\sum_{i=1}^{128} (A_i - B_i)^2}$$
   * **Ketentuan:**
     * $\text{Distance} < 0.55 \rightarrow$ Identitas dinyatakan **Cocok / Valid**.
     * $\text{Distance} \ge 0.55 \rightarrow$ Identitas ditolak / Wajah tidak sesuai.
4. Browser mengambil koordinat GPS melalui `navigator.geolocation.getCurrentPosition`.
5. Data dikirim ke endpoint Laravel `POST /attendance/store`.
6. Laravel memverifikasi radius lokasi via rumus Haversine, mencocokkan waktu masuk dengan jadwal, dan mencatat log kehadiran.

---

## 3. Desain Skema Database (*Database Schema*)

### Tabel: `users`
Menyimpan identitas umum akun pendidik dan staf.
| Nama Kolom | Tipe Data | Keterangan |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED (PK)` | Identifier unik pengguna |
| `nip` | `VARCHAR(30)` | Nomor Induk Pegawai (Unique, Indexed) |
| `name` | `VARCHAR(100)` | Nama lengkap guru |
| `email` | `VARCHAR(100)` | Alamat email (Unique) |
| `password` | `VARCHAR(255)` | Hash kata sandi |
| `role` | `ENUM('admin', 'guru', 'tu')` | Peran pengguna dalam sistem |
| `is_active` | `BOOLEAN` | Status aktif guru (Default: true) |

### Tabel: `teacher_face_profiles`
Menyimpan array representasi wajah biometrik.
| Nama Kolom | Tipe Data | Keterangan |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED (PK)` | Identifier profil |
| `user_id` | `BIGINT UNSIGNED (FK)` | Relasi ke `users.id` (Unique) |
| `face_descriptor` | `JSON` | Array numerik 128 float hasil ekstraksi |
| `enrolled_at` | `TIMESTAMP` | Waktu pendaftaran biometrik |
| `updated_at` | `TIMESTAMP` | Waktu pembaruan profil wajah |

### Tabel: `attendances`
Menyimpan transaksi log presensi harian.
| Nama Kolom | Tipe Data | Keterangan |
| :--- | :--- | :--- |
| `id` | `BIGINT UNSIGNED (PK)` | Identifier presensi |
| `user_id` | `BIGINT UNSIGNED (FK)` | Relasi ke `users.id` |
| `date` | `DATE` | Tanggal absensi (`YYYY-MM-DD`, Indexed) |
| `check_in_time` | `TIME` | Waktu absensi masuk |
| `check_out_time` | `TIME, Nullable` | Waktu absensi pulang |
| `status` | `ENUM('hadir', 'terlambat', 'izin', 'alpa')` | Status kehadiran |
| `latitude` | `DECIMAL(10, 8), Nullable` | Titik koordinat latitude absensi |
| `longitude` | `DECIMAL(11, 8), Nullable` | Titik koordinat longitude absensi |
| `distance_metric` | `FLOAT, Nullable` | Skor kemiripan Euclidean Distance |
| `notes` | `TEXT, Nullable` | Catatan/alasan jika izin atau terlambat |

### Tabel: `school_settings`
Menyimpan konfigurasi parameter lokasi dan jadwal sekolah.
| Nama Kolom | Tipe Data | Keterangan |
| :--- | :--- | :--- |
| `id` | `INT (PK)` | Identifier konfigurasi |
| `school_latitude` | `DECIMAL(10, 8)` | Koordinat latitude titik tengah sekolah |
| `school_longitude` | `DECIMAL(11, 8)` | Koordinat longitude titik tengah sekolah |
| `geofence_radius_meter` | `INT` | Radius toleransi lokasi (misal: 50 meter) |
| `work_start_time` | `TIME` | Batas awal presensi masuk (misal: 06:30:00) |
| `late_threshold_time` | `TIME` | Batas toleransi keterlambatan (misal: 07:15:00) |
| `work_end_time` | `TIME` | Jam minimal kepulangan (misal: 15:00:00) |

---

## 4. Mekanisme Keamanan & Pertahanan Anti-Spoofing

1. **Enforcement HTTPS:**
   Semua komunikasi wajib terenkripsi menggunakan TLS/SSL. Peramban web memblokir akses ke fungsi kamera (`MediaDevices.getUserMedia`) apabila diakses di luar koneksi aman (HTTPS / `localhost`).
2. **Anti-Spoofing Pasif/Aktif:**
   * Sistem mengharuskan guru melakukan kedipan mata sebelum tombol rekam aktif.
   * Model memeriksa *confidence score* dari bounding box wajah agar berada di atas threshold $0.85$ guna mencegah pembacaan foto cetak berkualitas rendah.
3. **Validasi Geofencing Sisi Server:**
   Frontend mengirimkan koordinat latitude dan longitude. Laravel memvalidasi jarak menggunakan rumus **Haversine**:
   $$d = 2r \cdot \arcsin\left(\sqrt{\sin^2\left(\frac{\Delta \phi}{2}\right) + \cos(\phi_1)\cos(\phi_2)\sin^2\left(\frac{\Delta \lambda}{2}\right)}\right)$$
   Jika jarak hasil perhitungan $> \text{radius yang diizinkan}$, request presensi otomatis ditolak.
4. **Idempotensi & Rate Limiting:**
   Penerapan middleware `throttle:10,1` pada rute presensi untuk mencegah serangan *brute force* pengiriman vektor palsu secara beruntun.

---

## 5. Struktur Direktori Proyek Rekomendasi (Laravel)

```text
absensi-guru/
├── app/
│   ├── Http/
│   │   ├── Controllers/
│   │   │   ├── AttendanceController.php      <-- Logika absensi, pencocokan & geofence
│   │   │   ├── FaceEnrollmentController.php  <-- Penyimpanan vektor biometrik
│   │   │   └── ReportController.php          <-- Ekspor laporan PDF/Excel
│   │   └── Middleware/
│   │       └── VerifySchoolGeofence.php      <-- Validasi jarak lokasi presensi
│   ├── Models/
│   │   ├── Attendance.php
│   │   ├── SchoolSetting.php
│   │   ├── TeacherFaceProfile.php
│   │   └── User.php
│   └── Services/
│       └── GeolocationService.php            <-- Kalkulasi formula Haversine
├── database/
│   └── migrations/
│       ├── 2026_01_01_000001_create_users_table.php
│       ├── 2026_01_01_000002_create_teacher_face_profiles_table.php
│       ├── 2026_01_01_000003_create_school_settings_table.php
│       └── 2026_01_01_000004_create_attendances_table.php
├── public/
│   └── models/                               <-- Bobot model bobot face-api.js
│       ├── tiny_face_detector_model-shard1
│       ├── tiny_face_detector_model-weights_manifest.json
│       ├── face_landmark_68_model-shard1
│       ├── face_landmark_68_model-weights_manifest.json
│       ├── face_recognition_model-shard1
│       └── face_recognition_model-weights_manifest.json
├── resources/
│   ├── js/
│   │   ├── face-api.min.js
│   │   ├── attendance-scanner.js             <-- Logika kamera, liveness & matcher
│   │   └── enrollment-handler.js             <-- Logika pendaftaran embedding
│   └── views/
│       ├── attendance/
│       │   ├── scan.blade.php                <-- View antarmuka scanner absensi
│       │   └── history.blade.php
│       └── enrollment/
│           └── register.blade.php            <-- View pendaftaran wajah guru
└── routes/
    └── web.php
```