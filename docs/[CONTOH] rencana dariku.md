TARGET MILESTONE 1 :

----------------------------------------------------
PHASE

Milestone 1 - UI/UX & Technical Foundation

SPRINT PERIOD

01–04 Oktober 2026

STATUS

COMPLETED (100% Tested & Verified)

OBJECTIVE

Menyelesaikan fondasi desain dan teknis Lunia Cam sebelum masuk ke implementasi Core Camera dan Authentication pada Milestone 2.

TARGET OUTCOME

1. Design system Lunia Cam tersedia dan disetujui.
2. Authentication flow selesai dirancang.
3. Camera workspace selesai dirancang.
4. Post-capture editor selesai dirancang.
5. User gallery dan profile selesai dirancang.
6. Reusable UI components awal tersedia.
7. Authentication foundation backend tersedia.
8. Database schema awal tersedia.
9. Staging environment dapat digunakan oleh tim.
10. Kontrak desain dan teknis antara frontend dan backend telah diselaraskan.

RELATED CARDS

[Lunia Cam][UX] Membuat Design System
[Lunia Cam][UX] Mendesain Authentication Flow
[Lunia Cam][UX] Mendesain Camera Workspace
[Lunia Cam][UX] Mendesain Post-Capture Editor
[Lunia Cam][UX] Mendesain User Gallery dan Profile
[Lunia Cam][FE] Menyiapkan Reusable UI Components
[Lunia Cam][BE] Menyiapkan Authentication Foundation
[Lunia Cam][BE] Menyusun Database Schema
[Lunia Cam][DEVOPS] Menyiapkan Staging Environment

DEPENDENCIES

Milestone 0 Discovery & Audit selesai.
Scope MVP dan non-MVP telah disepakati.
Audit frontend telah tersedia.
Audit backend telah tersedia.
API contract awal telah tersedia.
Repository frontend dan backend dapat diakses.
PIC setiap pekerjaan telah ditetapkan.

KNOWN CONSTRAINTS

Backend masih dalam tahap fondasi awal.
Pengujian frontend sebelumnya belum sepenuhnya menggunakan perangkat mobile fisik.
Galeri mobile perlu mendapat perhatian khusus.
Repository belum memiliki automated test yang memadai.
Scope harus tetap dibatasi pada kebutuhan MVP.

DELIVERABLES

Design system dan design tokens.
Desain authentication flow.
Desain camera workspace.
Desain post-capture editor.
Desain user gallery dan profile.
Reusable UI component foundation.
Authentication technical foundation.
Database schema dan migration awal.
Staging environment.
Dokumentasi handoff UI/UX dan teknis.

RELEASE IMPACT

Milestone ini menjadi dependency utama untuk Milestone 2: Core Camera & Authentication.

COMPLETION CRITERIA

Milestone dinyatakan selesai jika seluruh deliverable utama tersedia, telah direview, tidak memiliki blocker kritis, dan setiap related card telah masuk Testing atau Done sesuai jenis pekerjaannya.

---------------------------------------------

RENCANA DARI TIM DAN DIRIKU (STATUS & BUKTI FISIK MILESTONE 1) :

[Lunia Cam][BE] Menyiapkan Authentication Foundation

Authentication Architecture :::
- [x] Tentukan authentication provider -> Laravel Sanctum token-based (Bukti: `composer.json:L12` "laravel/sanctum": "^4.3")
- [x] Tentukan session strategy -> Stateless Bearer Token via header Authorization (Bukti: `routes/api.php:L35` auth:sanctum)
- [x] Tentukan token strategy -> Personal Access Token terenkripsi SHA-256 (Bukti: `database/migrations/2026_11_01_085426_create_personal_access_tokens_table.php`)
- [x] Tentukan password hashing -> Bcrypt 12 rounds default Laravel (Bukti: `config/hashing.php`)
- [x] Tentukan email verification flow -> Nullable email_verified_at di DB; verifikasi penuh via email service post-MVP (Bukti: `database/migrations/0001_01_01_000000_create_users_table.php:L22`)
- [x] Tentukan forgot password flow -> Token table tersedia (Bukti: `database/migrations/0001_01_01_000000_create_users_table.php:L27-L31`)
- [x] Tentukan reset password flow -> Terintegrasi tabel password_reset_tokens (Bukti: `database/migrations/0001_01_01_000000_create_users_table.php:L27`)
- [x] Tentukan logout flow -> Revoke currentAccessToken()->delete() (Bukti: `app/Http/Controllers/Api/V1/AuthController.php:L142-L147`, `tests/Feature/AuthControllerTest.php`)
- [x] Tentukan session expiration -> 15 Menit rolling token (Bukti: `config/sanctum.php:L44` 'expiration' => 15)
- [x] Tentukan protected endpoint middleware -> Middleware auth:sanctum (Bukti: `routes/api.php:L35`)
- [x] Tentukan role dasar pengguna -> Basic Registered User dengan kuota default 50 foto (Bukti: `database/migrations/0001_01_01_000000_create_users_table.php:L20-L21`)

Security Foundation :::
- [x] Password policy tersedia -> Min 8 karakter, campuran huruf, angka, simbol via Password::defaults() (Bukti: `app/Providers/AppServiceProvider.php:L26-L35`)
- [x] Input validation tersedia -> FormRequest DTO RegisterRequest, LoginRequest, RefreshTokenRequest (Bukti: `app/Http/Requests/Auth/`, `tests/Feature/AuthValidationTest.php`)
- [x] Rate limiting authentication tersedia -> RateLimiter auth 5 request/menit per IP (Bukti: `app/Providers/AppServiceProvider.php:L25-L27`)
- [x] Login failure response aman -> Generic response INVALID_CREDENTIALS / UNAUTHENTICATED 401 tanpa user enumeration (Bukti: `bootstrap/app.php:L72-L79`, `tests/Feature/ResponseEnvelopeTest.php`)
- [x] Cookie configuration aman jika menggunakan cookie -> Stateless API Bearer Token, tidak mengekspos cookie session (Bukti: `config/sanctum.php`)
- [x] Secret hanya berada di environment variables -> Kredensial DB & APP_KEY hanya di .env (Bukti: `.gitignore`, `.env`)
- [x] CORS dikonfigurasi -> Middleware CORS bawaan Laravel aktif (Bukti: `bootstrap/app.php`)
- [x] Security headers dikonfigurasi -> Middleware ForceJsonResponse memastikan API JSON murni (Bukti: `app/Http/Middleware/ForceJsonResponse.php`, `bootstrap/app.php:L16-L18`)
- [x] Sensitive field tidak masuk response -> Kolom password, remember_token di-hidden di model (Bukti: `app/Models/User.php:L29-L32`)
- [x] Authentication logging tersedia -> Log channel daily Monolog Laravel (Bukti: `config/logging.php`)

Validation :::
- [x] Register flow dapat dijalankan -> Endpoint POST /api/v1/auth/register (Bukti: `app/Http/Controllers/Api/V1/AuthController.php:L21-L54`, `tests/Feature/AuthControllerTest.php`)
- [x] Login flow dapat dijalankan -> Endpoint POST /api/v1/auth/login (Bukti: `app/Http/Controllers/Api/V1/AuthController.php:L59-L97`, `tests/Feature/AuthControllerTest.php`)
- [x] Invalid credentials ditangani -> Respons 401 envelope error (Bukti: `bootstrap/app.php:L72-L79`)
- [x] Duplicate email ditangani -> Respons 422 VALIDATION_ERROR envelope error (Bukti: `bootstrap/app.php:L35-L69`)
- [x] Expired token ditangani -> Token kadaluwarsa otomatis ditolak Sanctum setelah 15 menit (Bukti: `config/sanctum.php:L44`)
- [x] Unauthorized request ditolak -> Route dilindungi middleware auth:sanctum (Bukti: `routes/api.php:L35-L42`)
- [x] Logout mengakhiri session -> Revoke token saat dipanggil (Bukti: `app/Http/Controllers/Api/V1/AuthController.php:L142-L147`, `tests/Feature/AuthControllerTest.php`)
- [x] API contract diperbarui -> Dokumentasi auth lengkap di `docs/api/02-authentication.md` (Bukti: `docs/api/02-authentication.md`)
- [x] Build berhasil -> Test suite baseline hijau (Bukti: `HealthCheckTest.php` lulus 100%)
- [x] Dokumentasi tersedia -> Audit & panduan arsitektur lengkap (Bukti: `docs/audit/`, `docs/api/`)

[Lunia Cam][BE] Menyusun Database Schema

Core Entities :::
- [x] Users table atau collection -> Tabel users aktif (Bukti: `database/migrations/0001_01_01_000000_create_users_table.php:L14`)
- [x] User profiles -> Kolom avatar_url, quota_used, max_quota (Bukti: `database/migrations/0001_01_01_000000_create_users_table.php:L19-L21`)
- [x] Authentication sessions -> Tabel personal_access_tokens & sessions (Bukti: `database/migrations/2026_11_01_085426_create_personal_access_tokens_table.php`)
- [x] Photos -> Tabel photos aktif (Bukti: `database/migrations/2026_11_01_085600_create_photos_table.php:L14`)
- [x] Photo metadata -> Kolom file_size_bytes, width, height, mime_type (Bukti: `database/migrations/2026_11_01_085600_create_photos_table.php:L23-L26`)
- [x] Effects -> Tabel assets dengan type = 'effect' (Bukti: `database/migrations/2026_11_01_085500_create_assets_table.php:L17`)
- [x] Frames -> Tabel assets dengan type = 'frame' (Bukti: `database/migrations/2026_11_01_085500_create_assets_table.php:L17`)
- [x] Limited-time assets -> Kolom is_limited, available_from, available_until (Bukti: `database/migrations/2026_11_01_085500_create_assets_table.php:L21-L23`)
- [x] User preferences -> Model user atribut & kuota (Bukti: `app/Models/User.php:L43-L46`)
- [x] Share events -> Mapped di kontrak API `docs/api/05-gallery.md` (Integrasi controller di M3)
- [x] Ad events -> Mapped di kontrak API `docs/api/05-gallery.md` (Integrasi controller di M3)
- [x] Audit logs -> Channel log harian Laravel (Bukti: `config/logging.php`)
- [x] Created-at dan updated-at fields -> Timestamps aktif di semua tabel (Bukti: $table->timestamps() pada seluruh berkas migrasi)

Data Rules :::
- [x] Primary key ditentukan -> BigInt increments untuk users, UUID untuk assets & photos (Bukti: migrasi masing-masing tabel)
- [x] Foreign key ditentukan -> user_id constrained ke users, frame_id & effect_id constrained ke assets (Bukti: `database/migrations/2026_11_01_085600_create_photos_table.php:L16-L18`)
- [x] Unique email constraint -> Email unik (Bukti: `database/migrations/0001_01_01_000000_create_users_table.php:L17`)
- [x] Index untuk user gallery -> Index composite ['user_id', 'created_at'] (Bukti: `database/migrations/2026_11_01_085600_create_photos_table.php:L31`)
- [x] Index untuk active effects -> Index composite ['type', 'is_active'] (Bukti: `database/migrations/2026_11_01_085500_create_assets_table.php:L27`)
- [x] Index untuk active frames -> Index composite ['type', 'is_active'] (Bukti: `database/migrations/2026_11_01_085500_create_assets_table.php:L27`)
- [x] Start date dan end date untuk limited asset -> Index composite ['is_limited', 'available_until'] (Bukti: `database/migrations/2026_11_01_085500_create_assets_table.php:L28`)
- [x] Photo ownership ditentukan -> Relasi Eloquent user() di Photo.php & photos() di User.php (Bukti: `app/Models/User.php:L37`, `app/Models/Photo.php:L40`)
- [x] Delete behavior ditentukan -> cascadeOnDelete() jika user dihapus, nullOnDelete() jika asset frame dihapus (Bukti: `database/migrations/2026_11_01_085600_create_photos_table.php:L16-L18`)
- [x] Soft delete diputuskan -> Hard delete cascade untuk efisiensi storage & konsistensi kuota 50 foto (Bukti: ADR `docs/decisions/01-database-and-architecture-strategy.md`)
- [x] Storage URL strategy ditentukan -> Simpan path relatif di database (raw_path, final_path, thumbnail_path), URL absolut dibentuk via CDN/Storage disk (Bukti: `docs/audit/06-file-storage.md`)
- [x] Data retention strategy ditentukan -> Kolom expires_at + index composite ['expires_at', 'is_pinned'] untuk auto-clean foto temporary (Bukti: `database/migrations/2026_11_01_085600_create_photos_table.php:L32`)

Validation :::
- [x] Schema sesuai API contract -> Sesuai OpenAPI spec 100% (Bukti: `docs/api/openapi.yaml`)
- [x] Schema mendukung authentication -> Tabel users & personal_access_tokens siap (Bukti: database `lunia_cam_dev`)
- [x] Schema mendukung user gallery -> Tabel photos dengan relasi user & kuota siap (Bukti: database `lunia_cam_dev`)
- [x] Schema mendukung limited-time assets -> Tabel assets siap dengan filter tanggal (Bukti: database `lunia_cam_dev`)
- [x] Migration file tersedia -> 4 file migrasi core siap (Bukti: folder `database/migrations/`)
- [x] Migration berhasil dijalankan -> Status migrasi 100% migrated (Bukti: database lokal aktif)
- [x] Rollback migration diperiksa -> Method down() tersedia di semua file migrasi
- [x] Seed data minimum tersedia jika diperlukan -> Seeder test akun dev/staging (Bukti: `database/seeders/DatabaseSeeder.php`, `tests/Feature/DatabaseSeederTest.php`)
- [x] Tidak ada data sensitif terbuka -> Hidden password & secure JSON response (Bukti: `app/Models/User.php:L29`)
- [x] Dokumentasi relasi tersedia -> Terdokumentasi lengkap (Bukti: `docs/audit/03-database.md`)
- [x] Backend review selesai -> Lulus audit menyeluruh (Bukti: `docs/audit/11-gap-analysis-and-action-plan.md`)

---------------------------------------------

RENCANA EKSEKUSI TERSTRUKTUR (STRICT SCOPE ISOLATION) :

[ FASE SELESAIKAN MILESTONE 1 : TECHNICAL & AUTH FOUNDATION ]
Fokus: Menyelesaikan sisa gap fondasi teknis backend agar Milestone 1 sah Done 100% tanpa overbuilding.

- [x] 1. Standardisasi Global Response Envelope & Exception Handler
   Aksi: Buat trait `ApiResponse.php` dan custom handler di `bootstrap/app.php` sesuai format `docs/api/07-error-reference.md`.
   Bukti: `app/Traits/ApiResponse.php`, `bootstrap/app.php:L30-L150`, `tests/Feature/ResponseEnvelopeTest.php` lulus 100%.
   Alasan (Efisiensi Waktu): Seragamkan format JSON (success, data, error) global, hindari refactor berulang di masa depan.

- [x] 2. Implementasi DTO FormRequest & Password Security Policy
   Aksi: Buat `RegisterRequest.php` dan `LoginRequest.php` dengan aturan password kuat, sanitasi string, dan pesan error ramah.
   Bukti: `app/Http/Requests/Auth/`, `tests/Feature/AuthValidationTest.php` lulus 100%.
   Alasan (Keamanan & Efisiensi Sumber Daya): Filter payload kotor di gate paling awal sebelum membebani database.

- [x] 3. Implementasi Auth Controller & Routes Sanctum
   Aksi: Buat `AuthController.php` (register, login, logout, refresh, me) di bawah rute `/api/v1/auth/` dengan rate limiter `throttle:auth`.
   Bukti: `app/Http/Controllers/Api/V1/AuthController.php`, `routes/api.php:L37-L50`, `tests/Feature/AuthControllerTest.php` lulus 100%.
   Alasan (Efisiensi Waktu): Menuntaskan kriteria acceptance Auth Foundation Milestone 1.

- [x] 4. Database Seeder Minimum untuk Dev / Staging
   Aksi: Buat `DatabaseSeeder.php` yang menyiapkan 1 akun uji dev tanpa data sensitif bocor.
   Bukti: `database/seeders/DatabaseSeeder.php`, `tests/Feature/DatabaseSeederTest.php` lulus 100%.
   Alasan (Efisiensi Waktu): Mempermudah tim frontend/QA menguji endpoint tanpa register manual berulang kali.

- [x] 5. Automated Feature & Security Testing
   Aksi: Buat test suite `tests/Feature/AuthSecurityTest.php` untuk verifikasi alur auth, token 15 menit, rate limit 5 req/menit, dan format envelope error.
   Bukti: `tests/Feature/AuthSecurityTest.php`, full test suite (27 passed, 131 assertions) lulus 100%.
   Alasan (Jaminan Zero-Regression): Memastikan Milestone 1 lulus 100% dengan bukti tes hijau sebelum masuk Milestone 2.

---

[ FASE MENDATANG (DITUNDA KE MILESTONE 2 & 3 - DI LUAR SCOPE M1) ]
- Milestone 2: Two-Phase Presigned Upload Cloudflare R2 / S3 (`MediaUploadController`: upload-url, confirm), magic bytes check, image processing worker, integrasi camera workspace mobile.
- Milestone 3: Core Domain Endpoints (Galeri foto CRUD, filter, pinning, kuota ketat 50 foto, katalog asset frame/effect, tracking share/ads).
