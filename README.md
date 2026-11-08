# 📸 Lunia Cam V1.1.1 — Backend Service

> Backend API service untuk **Lunia Cam V1.1.1**, aplikasi kamera web interaktif.

---

## 📌 Project Overview

- **Project Name:** Lunia Cam V1.1.1
- **Organization:** Olim House
- **Project Manager:** Sayyid Muhammad Muslim As'ad Sunarko
- **Timeline:** 21 Oktober – 5 Desember 2026
- **Target Release:** 5 Desember 2026
- **Production URL (V1):** [https://effectcam.vercel.app/](https://effectcam.vercel.app/)

---

## 🛠️ Tech Stack & Architecture

- **Framework:** Laravel 13.x (PHP 8.3+)
- **Database:** MySQL 8.x
- **Authentication:** Laravel Sanctum (Access Token 15 menit + Refresh Token 14 hari)
- **Object Storage:** Local Disk (Development) ➔ Cloudflare R2 / AWS S3 (Production)
- **Upload Pipeline:** Two-Phase Presigned Upload URL
- **Image Processing:** Intervention Image (Auto-generate thumbnail 300px)

---

## 📚 API Documentation & Contract

Dokumentasi lengkap API Contract dan spesifikasi OpenAPI telah tersedia di direktori [`docs/api/`](./docs/api):

- 📑 [API Documentation Index & Endpoint Map](./docs/api/README.md)
- 📐 [01 - Overview & Conventions](./docs/api/01-overview.md)
- 🔐 [02 - Authentication](./docs/api/02-authentication.md)
- 👤 [03 - User Profile](./docs/api/03-user-profile.md)
- 📸 [04 - Media Upload Pipeline](./docs/api/04-media-upload.md)
- 🖼️ [05 - User Gallery](./docs/api/05-gallery.md)
- 🎨 [06 - Assets Catalog](./docs/api/06-assets.md)
- ❌ [07 - Error Reference](./docs/api/07-error-reference.md)
- ⚙️ [OpenAPI 3.0.3 Specification (YAML)](./docs/api/openapi.yaml) *(Bisa langsung diimpor ke Postman, Swagger UI, atau Insomnia)*

---

## 📋 Repository Audit & Architecture Gap Analysis

Laporan audit komprehensif repositori backend (Pre-Implementation Baseline Audit) tersedia di direktori [`docs/audit/`](./docs/audit):

- 📊 [**Audit Overview, Executive Summary & Scorecard**](./docs/audit/README.md)
- ⚙️ [01 - Framework & Versi](./docs/audit/01-framework-and-version.md)
- 🛣️ [02 - Struktur API](./docs/audit/02-api-structure.md)
- 🗄️ [03 - Database](./docs/audit/03-database.md)
- 🔐 [04 - Authentication](./docs/audit/04-authentication.md)
- 👤 [05 - User Schema](./docs/audit/05-user-schema.md)
- 📦 [06 - File Storage](./docs/audit/06-file-storage.md)
- 🛡️ [07 - Validation](./docs/audit/07-validation.md)
- 🧱 [08 - Security Middleware](./docs/audit/08-security-middleware.md)
- 📝 [09 - Logging](./docs/audit/09-logging.md)
- 🚀 [10 - Deployment Configuration](./docs/audit/10-deployment-configuration.md)
- 🎯 [11 - Gap Analysis & Action Plan](./docs/audit/11-gap-analysis-and-action-plan.md)

---

## 🏛️ Architecture Decisions & Execution Guidelines

Dokumentasi keputusan arsitektur aktif dan pedoman eksekusi berkala:
- 📋 [**Protokol Kesiapan Sebelum Eksekusi**](./docs/PRE_EXECUTION_CHECKLIST.md) *(Prinsip 3 Pilar Efisiensi & Checklist Verifikasi)*
- 🏛️ [**ADR 01: Database & Framework Strategy**](./docs/decisions/01-database-and-architecture-strategy.md) *(MySQL Dev vs Prod, Isolasi Database Multi-Project)*
- 🛡️ [**Agent Rules & Engineering Principles**](./AGENTS.md)

---

## 🚀 Status Implementasi & Panduan Menjalankan Proyek

### Status Milestone 1 (Technical Foundation) — Selesai & Terverifikasi:
- [x] Inisialisasi framework Laravel 13.x (API skeleton terisolasi).
- [x] Pembuatan database lokal `lunia_cam_dev` (MySQL 8.x/MariaDB di port 3306).
- [x] Eksekusi migrasi 4 tabel inti (`users`, `assets`, `photos`, `personal_access_tokens`).
- [x] Konfigurasi Laravel Sanctum (token expiry 15 menit).
- [x] Middleware `ForceJsonResponse` dan rate limiting bertingkat (`auth`, `uploads`, `api`, `public`).
- [x] Automated testing suite (`tests/Feature/HealthCheckTest.php` passing 100%).

### Cara Menjalankan Backend Lokal:

1. **Clone repository & masuk ke direktori**:
   ```bash
   git clone https://github.com/olimhouse/backend-Lunia-Cam.git
   cd backend-Lunia-Cam
   ```

2. **Install dependensi Composer**:
   ```bash
   composer install
   ```

3. **Konfigurasi Environment**:
   Salin `.env.example` ke `.env` dan sesuaikan kredensial MySQL lokal:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Jalankan Migrasi Database**:
   Pastikan service MySQL aktif, lalu jalankan:
   ```bash
   php artisan migrate
   ```

5. **Jalankan Server API Lokal**:
   ```bash
   php artisan serve
   ```
   Akses health check di browser atau Postman: `http://127.0.0.1:8000/api/v1/health`

6. **Menjalankan Pengujian Otomatis**:
   ```bash
   php artisan test
   ```
