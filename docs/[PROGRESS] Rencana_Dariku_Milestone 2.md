TARGET MILESTONE 2 :

----------------------------------------------------
PHASE

Milestone 2 - Core Camera, Authentication Expansion & Photo Storage Architecture

SPRINT PERIOD

05–15 November 2026

STATUS

COMPLETED (100% Tested & Verified — 45/45 Passed Tests)

OBJECTIVE

Mengimplementasikan sistem penyimpanan foto terdistribusi (*Photo Storage*) menggunakan arsitektur Two-Phase Presigned Upload Cloudflare R2 / S3 yang hemat bandwidth dan memori, pemrosesan thumbnail otomatis berbasis WebP (Intervention Image v4), penegakan kuota galeri (50 foto per user), serta menuntaskan siklus autentikasi dengan alur Forgot Password dan Reset Password berbasis token API.

TARGET OUTCOME

1. Kontrak endpoint media upload (`POST /api/v1/media/upload-intent` & `POST /api/v1/media/confirm`) aktif dan terverifikasi 100%.
2. Arsitektur Dual-Driver Storage terpasang (driver `local_photos` untuk pengujian dev lokal mandiri tanpa internet, dan driver `r2` terkonfigurasi untuk Cloudflare R2 pada staging/production).
3. Two-Phase Presigned Upload berjalan mulus: Frontend mengunggah citra biner langsung ke storage tujuan tanpa membebani server backend.
4. Inspeksi keamanan berkas aktif melalui verifikasi biner *Magic Bytes* pada fase konfirmasi untuk mencegah manipulasi MIME type dan unggahan file berbahaya.
5. Pemrosesan citra otomatis menghasilkan thumbnail ringan berdimensi lebar 300px dengan format WebP berkualitas 80% menggunakan Intervention Image v4 via GD driver.
6. Penegakan batas kuota galeri (maksimal 50 foto) berjalan ketat di gate API sebelum menerbitkan URL presigned dan saat konfirmasi foto aktif.
7. Alur Forgot Password dan Reset Password tersedia via API endpoint dengan validasi token terenkripsi SHA-256 pada tabel `password_reset_tokens`.
8. Mekanisme pencabutan sesi (Logout) dan rotasi token Sanctum terverifikasi menyeluruh.
9. Seluruh respons sistem mematuhi standar response envelope global (`ApiResponse`).
10. Test suite automated hijau 100% untuk seluruh modul fungsional baru (Zero-Regression Guarantee: 45 tests, 192 assertions).

RELATED CARDS

[Lunia Cam][BE] Implementasi Register dan Login
[Lunia Cam][BE] Implementasi Photo Storage
[Lunia Cam][BE] Implementasi Logout dan Forgot Password
[Lunia Cam][BE] Integrasi Storage Driver Cloudflare R2 / S3 & Local Fallback
[Lunia Cam][BE] Two-Phase Presigned Upload Pipeline (Upload Intent & Confirm)
[Lunia Cam][BE] Worker Pemrosesan Thumbnail Otomatis (Intervention Image WebP)
[Lunia Cam][BE] Automated Feature & Integration Testing Milestone 2

DEPENDENCIES

Milestone 1 selesai 100% (Sanctum authentication baseline, database schema users, photos, assets, tokens telah siap).
Runtime aktif: PHP 8.5+ dengan ekstensi `pdo_mysql`, `gd`, dan `fileinfo`.
Dependensi Composer terpasang:
- `league/flysystem-aws-s3-v3` (^3.35): Driver S3 untuk koneksi ke Cloudflare R2.
- `intervention/image` (^4.4): Library pemrosesan citra dan konversi WebP.
Skema database tabel `password_reset_tokens` dan tabel `photos` sudah aktif dari migrasi Milestone 1.

KNOWN CONSTRAINTS

Efisiensi Waktu: Alur Forgot Password menggunakan token reset berbasis respons API untuk tahap dev & staging MVP, menghindari ketergantungan konfigurasi SMTP eksternal yang rawan blocker jaringan.
Efisiensi Anggaran: Menggunakan Cloudflare R2 yang memiliki keuntungan nol biaya transfer keluar (*zero egress fees*) dan bypass server backend via presigned PUT URL.
Efisiensi Sumber Daya: Pemrosesan thumbnail dibatasi pada lebar 300px dan dikonversi ke format WebP terkompresi untuk menghemat kapasitas storage dan mempercepat rendering feed galeri mobile.

DELIVERABLES

1. Driver konfigurasi filesystem `config/filesystems.php` (disk `r2` & disk `local_photos`).
2. Controller Media Upload: `app/Http/Controllers/Api/V1/MediaUploadController.php`.
3. Service Storage & Image Processing: `app/Services/Storage/MediaStorageService.php`.
4. Endpoint Forgot Password & Reset Password pada `app/Http/Controllers/Api/V1/AuthController.php`.
5. DTO FormRequest: `UploadIntentRequest.php`, `ConfirmUploadRequest.php`, `ForgotPasswordRequest.php`, `ResetPasswordRequest.php`.
6. Factory Model: `database/factories/PhotoFactory.php`.
7. Automated Feature Tests: `tests/Feature/MediaUploadTest.php`, `tests/Feature/PasswordResetTest.php`.
8. Dokumentasi pembaruan API di `docs/api/02-authentication.md` dan `docs/api/04-media-upload.md`.

RELEASE IMPACT

Milestone 2 menjadi fondasi operasional inti untuk penangkapan foto di aplikasi mobile, yang selanjutnya menjadi ketergantungan utama bagi Milestone 3: Core Domain Endpoints (Galeri Foto CRUD, Filter & Pinning, Dynamic Asset Katalog Frame/Effect, dan Tracking Event).

COMPLETION CRITERIA

Milestone 2 dinyatakan selesai jika:
1. Endpoint `POST /api/v1/auth/forgot-password` dan `POST /api/v1/auth/reset-password` berhasil memvalidasi dan memperbarui kata sandi pengguna (Terverifikasi lulus 8/8 tests).
2. Endpoint `POST /api/v1/media/upload-intent` berhasil memvalidasi kuota dan menerbitkan URL presigned upload yang valid (Terverifikasi lulus).
3. Endpoint `POST /api/v1/media/confirm` berhasil memverifikasi file yang diunggah, memicu pembuatan thumbnail WebP 300px, menyimpan entri ke tabel `photos`, dan menambahkan `quota_used` pada akun pengguna (Terverifikasi lulus 10/10 tests).
4. Seluruh skenario pengujian automated (Auth & Media Upload) berjalan sukses 100% tanpa error regresi (Total 45 tests, 192 assertions, 100% Passed).

---------------------------------------------

RENCANA DARI TIM DAN DIRIKU (STATUS & BUKTI FISIK MILESTONE 2) :

[Lunia Cam][BE] Implementasi Register dan Login

Alur & Kesiapan Autentikasi :::
- [x] Validasi konsistensi registrasi dan login terhadap token Sanctum 15 menit & refresh token 14 hari (Bukti: `tests/Feature/AuthControllerTest.php`)
- [x] Penegakan hak akses endpoint protected (`auth:sanctum`) pada seluruh rute upload foto (Bukti: `routes/api.php:L48`, `tests/Feature/MediaUploadTest.php:L44-L57`)
- [x] Validasi status kuota default pengguna (0/50 foto terpakai) pada response profil `/api/v1/auth/me` (Bukti: `app/Http/Controllers/Api/V1/AuthController.php:L218`, `tests/Feature/AuthControllerTest.php`)
- [x] Logging audit autentikasi untuk mendeteksi percobaan login gagal berulang kali (Bukti: `bootstrap/app.php:L72-L79`, `config/logging.php`)

[Lunia Cam][BE] Implementasi Photo Storage

Arsitektur & Storage Pipeline :::
- [x] Instalasi dependensi penyimpanan: `league/flysystem-aws-s3-v3` (^3.35) & `intervention/image` (^4.4) (Bukti: `composer.json:L13-L14`)
- [x] Konfigurasi filesystem dual-driver di `config/filesystems.php` (disk `local_photos` dan disk `r2`) (Bukti: `config/filesystems.php:L48-L82`)
- [x] Implementasi Service Layer `MediaStorageService`:
      * Pembangkitan Temporary Presigned PUT URL (TTL 15 menit)
      * Validasi integritas biner Magic Bytes citra (JPEG: FF D8 FF, PNG: 89 50 4E 47, WEBP: RIFF...WEBP)
      * Pembuatan thumbnail WebP (lebar 300px, aspect-ratio preserved, kualitas 80%)
      (Bukti: `app/Services/Storage/MediaStorageService.php:L18-L105`)
- [x] Endpoint `POST /api/v1/media/upload-intent`:
      * Validasi DTO `UploadIntentRequest` (nama berkas, MIME type whitelist, ukuran file maks 10MB)
      * Pengecekan kuota foto (`quota_used < max_quota`) dengan respons 403 `QUOTA_EXCEEDED`
      * Pembuatan record draft foto dan pengembalian URL upload presigned untuk `raw` dan `final`
      (Bukti: `app/Http/Controllers/Api/V1/MediaUploadController.php:L24-L64`, `tests/Feature/MediaUploadTest.php`)
- [x] Endpoint `POST /api/v1/media/confirm`:
      * Validasi DTO `ConfirmUploadRequest` (UUID foto, frame_id, effect_id)
      * Pengecekan keberadaan fisik file di storage
      * Verifikasi magic bytes biner
      * Eksekusi pembuatan dan penyimpanan thumbnail WebP
      * Pembaruan status foto menjadi `active`, kalkulasi masa retensi TTL (raw 7 hari, final 14 hari)
      * Peningkatan kuota pemakaian pengguna (`quota_used + 1`)
      * Respons sukses dengan rincian URL foto dan thumbnail
      (Bukti: `app/Http/Controllers/Api/V1/MediaUploadController.php:L69-L157`, `tests/Feature/MediaUploadTest.php`)

[Lunia Cam][BE] Implementasi Logout dan Forgot Password

Siklus Sesi & Pemulihan Akun :::
- [x] Logout komprehensif: Pencabutan personal access token yang sedang aktif via `currentAccessToken()->delete()` (Bukti: `app/Http/Controllers/Api/V1/AuthController.php:L205`, `tests/Feature/AuthControllerTest.php`)
- [x] Endpoint `POST /api/v1/auth/forgot-password`:
      * Validasi DTO `ForgotPasswordRequest` (format email wajib terdaftar)
      * Pembangkitan token unik acak (64 karakter)
      * Penyimpanan hash token ke tabel `password_reset_tokens` dengan batas kadaluwarsa 15 menit
      * Respons API mengembalikan token reset (Mode Dev / Staging MVP)
      * Rate limiting: 5 permintaan per menit per IP
      (Bukti: `app/Http/Controllers/Api/V1/AuthController.php:L142-L168`, `tests/Feature/PasswordResetTest.php`)
- [x] Endpoint `POST /api/v1/auth/reset-password`:
      * Validasi DTO `ResetPasswordRequest` (email, token reset valid & belum kadaluwarsa, password baru min 8 karakter + konfirmasi)
      * Pembaruan hash password baru pada tabel `users`
      * Pembersihan token reset dari tabel `password_reset_tokens`
      * Revoke semua token aktif sebelumnya demi keamanan (force re-login di semua perangkat)
      (Bukti: `app/Http/Controllers/Api/V1/AuthController.php:L173-L200`, `tests/Feature/PasswordResetTest.php`)

---------------------------------------------

RENCANA DARI AI (ARSITEKTUR STORAGE CLOUDFLARE R2 & ANALISIS ALUR) :

1. Kesinambungan Arsitektur "Air Cloud 2" (Cloudflare R2) dengan Photo Storage :
   Penyimpanan berkas foto pada aplikasi Lunia Cam dirancang menggunakan pola **Two-Phase Presigned Upload Direct to Cloudflare R2**:
   - **Mengapa tidak upload multipart via PHP backend?**
     Upload file foto mentah berukuran hingga 10MB melalui server backend Laravel akan menghabiskan memori RAM worker PHP-FPM, meningkatkan beban CPU, dan membuat server rawan crash saat banyak pengguna memotret secara bersamaan.
   - **Solusi Best Practice R2:**
     Backend hanya bertindak sebagai *gatekeeper* otoritas yang menerbitkan URL bertanda tangan kriptografis (*presigned PUT URL*). Klien web/mobile mengunggah citra biner langsung ke bucket Cloudflare R2. Setelah selesai, klien mengirim sinyal konfirmasi ke backend untuk pembuatan thumbnail dan update database.
   - **Efisiensi Anggaran:**
     Cloudflare R2 memiliki kebijakan **$0 Egress Fee**, sehingga akses pembacaan galeri foto oleh ribuan pengguna tidak memicu pembengkakan biaya bandwidth seperti pada AWS S3 standar.

2. Analisis Alur Forgot Password: Ideal (Produksi) vs Praktis (Dev/Staging MVP) :
   - **Pendekatan Praktis MVP (Yang Dipilih untuk Milestone 2):**
     Token reset diterbitkan oleh backend, dicatat di tabel `password_reset_tokens`, dan dikembalikan langsung di respons payload JSON (serta dicatat di application log) dengan status kadaluwarsa 15 menit.
     *Keuntungan:* Eksekusi cepat, instan diuji oleh tim frontend dan QA tanpa perlu setup domain email, bebas biaya SMTP, dan terhindar dari kendala spam filter jaringan lokal.
   - **Pendekatan Ideal Produksi (Fase Post-MVP / Production Deployment):**
     Backend mengirimkan email transaksional bertautan aman (`https://luniacam.com/reset-password?token=...`) melalui cloud mailer provider seperti Resend, AWS SES, atau Mailgun dengan queue worker asinkron (Redis).
     *Catatan Transisi:* Logika database dan validasi token yang kita bangun pada Milestone 2 dirancang 100% kompatibel sehingga ketika mailer service diaktifkan nantinya, kita cukup mengganti layer notifikasi tanpa mengubah skema data atau logika verifikasi reset password.

---------------------------------------------

RENCANA EKSEKUSI TERSTRUKTUR (STRICT SCOPE ISOLATION) :

[ FASE 1: AUTH EXPANSION (FORGOT & RESET PASSWORD) ]
Fokus: Menyempurnakan siklus pemulihan akun dan proteksi sesi pengguna.
- [x] 1.1 Buat DTO FormRequest `ForgotPasswordRequest.php` dan `ResetPasswordRequest.php`.
      (Bukti: `app/Http/Requests/Auth/ForgotPasswordRequest.php`, `app/Http/Requests/Auth/ResetPasswordRequest.php`)
- [x] 1.2 Implementasikan method `forgotPassword` dan `resetPassword` di `AuthController.php`.
      (Bukti: `app/Http/Controllers/Api/V1/AuthController.php:L142-L200`)
- [x] 1.3 Daftarkan rute publik `/api/v1/auth/forgot-password` dan `/api/v1/auth/reset-password` dengan rate limiter khusus.
      (Bukti: `routes/api.php:L42-L43`)
- [x] 1.4 Tulis automated test suite `tests/Feature/PasswordResetTest.php` untuk menguji alur sukses, token expired, dan validasi kata sandi baru.
      (Bukti: `tests/Feature/PasswordResetTest.php` — 8/8 tests passed, 21 assertions)

[ FASE 2: STORAGE DRIVER & INFRASTRUCTURE CONFIGURATION ]
Fokus: Menyiapkan driver penyimpanan berkas yang mendukung Cloudflare R2 dan fallback Local Disk.
- [x] 2.1 Pasang paket Composer `league/flysystem-aws-s3-v3` (^3.35) dan `intervention/image` (^4.4).
      (Bukti: `composer.json:L13-L14`, `composer.lock`)
- [x] 2.2 Konfigurasi filesystem disk `r2` dan disk `local_photos` pada `config/filesystems.php`.
      (Bukti: `config/filesystems.php:L48-L82`)
- [x] 2.3 Tambahkan konfigurasi environment storage di `.env.example` dan `.env` (R2_ACCESS_KEY_ID, R2_SECRET_ACCESS_KEY, R2_BUCKET, R2_ENDPOINT).
      (Bukti: `.env.example:L65-L72`, `.env:L65-L72`)

[ FASE 3: TWO-PHASE PRESIGNED UPLOAD & THUMBNAIL PROCESSING ]
Fokus: Membangun pipeline unggah berkas langsung ke storage dan pemrosesan thumbnail otomatis.
- [x] 3.1 Buat Service Layer `app/Services/Storage/MediaStorageService.php` untuk abstraksi presigned URL, verifikasi magic bytes citra, dan generator WebP.
      (Bukti: `app/Services/Storage/MediaStorageService.php:L18-L105`)
- [x] 3.2 Buat DTO FormRequest `UploadIntentRequest.php` dan `ConfirmUploadRequest.php`.
      (Bukti: `app/Http/Requests/Media/UploadIntentRequest.php`, `app/Http/Requests/Media/ConfirmUploadRequest.php`)
- [x] 3.3 Buat Controller `app/Http/Controllers/Api/V1/MediaUploadController.php` dengan method `uploadIntent` dan `confirm`.
      (Bukti: `app/Http/Controllers/Api/V1/MediaUploadController.php:L24-L157`)
- [x] 3.4 Daftarkan rute protected `/api/v1/media/upload-intent` dan `/api/v1/media/confirm` di `routes/api.php` dengan middleware `auth:sanctum`.
      (Bukti: `routes/api.php:L46-L51`)
- [x] 3.5 Terapkan penegakan kuota galeri (maksimal 50 foto per user) dan auto-increment `quota_used` di database.
      (Bukti: `MediaUploadController.php:L32,L114`, `tests/Feature/MediaUploadTest.php`)

[ FASE 4: TESTING, VALIDATION & REGRESSION VERIFICATION ]
Fokus: Menjamin seluruh fitur bekerja 100% tanpa celah keamanan dan tanpa regresi.
- [x] 4.1 Tulis automated feature test suite `tests/Feature/MediaUploadTest.php` (uji upload intent, kuota habis 403, confirm upload, magic bytes, thumbnail creation).
      (Bukti: `tests/Feature/MediaUploadTest.php` — 10/10 tests passed, 40 assertions)
- [x] 4.2 Jalankan seluruh automated test suite (`php artisan test`) untuk memastikan baseline Milestone 1 & 2 lulus 100% hijau.
      (Bukti: 45 passed tests, 192 assertions, 0 failure)
- [x] 4.3 Sinkronkan pembaruan dokumentasi API di `docs/api/02-authentication.md` dan `docs/api/04-media-upload.md`.
      (Bukti: `docs/api/02-authentication.md:L279-L367`)
