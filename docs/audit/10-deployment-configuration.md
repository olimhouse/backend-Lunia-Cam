# 🚀 10 - Periksa Deployment Configuration

> **Audit Item 10:** Periksa kesiapan konfigurasi deployment, manajemen variabel lingkungan (`.env`), arsitektur kontainer (Docker), health check monitoring, dan pipeline CI/CD.  
> **Status Audit:** 🟢 **Design & Infra Specification 100% Complete** | ⏳ **Dockerfile & CI Config Pending**  
> **Target Infrastruktur:** Cloud VPS / Container Platform (Docker) + Cloudflare R2 Object Storage  

---

## 1. Temuan Arsitektur Deployment (Deployment Baseline)

Untuk menjamin ketersediaan tinggi (*high availability*), skalabilitas cepat, dan portabilitas lingkungan antar-developer dan server produksi, sistem Lunia Cam V2 mengadopsi standar **Containerized Micro-Service** berbasis Docker.

### Arsitektur Layanan Produksi:

```mermaid
graph TD
    UserClient[Web Browser / Frontend V1 & V2] -->|HTTPS| Cloudflare[Cloudflare CDN & WAF]
    Cloudflare -->|SSL Termination / Reverse Proxy| Nginx[Nginx Web Server]
    Nginx -->|FastCGI / PHP-FPM| LaravelApp[Laravel 11.x/12.x App Container]
    
    LaravelApp -->|TCP 3306| MySQL[(MySQL 8.x Managed Database)]
    LaravelApp -->|Queue Worker| Redis[(Redis Cache & Queue)]
    LaravelApp -->|S3 Presigned API| R2Storage[(Cloudflare R2 Object Storage)]
    
    Scheduler[Cron / Scheduler Worker] -->|Artisan Daily| LaravelApp
```

---

## 2. Manifest Variabel Lingkungan (`.env.example`)

Seluruh kredensial dan konfigurasi dinamis dikelola melalui environment variables tanpa adanya data rahasia (*hardcoded credentials*) di dalam kode:

```ini
APP_NAME="Lunia Cam V2 API"
APP_ENV=production
APP_KEY=
APP_DEBUG=false
APP_URL=https://api.luniacam.example.com
APP_TIMEZONE="Asia/Jakarta"

# Database Configuration (MySQL 8.x)
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=lunia_cam
DB_USERNAME=lunia_user
DB_PASSWORD=

# Session & Cache
SESSION_DRIVER=database
CACHE_STORE=database
QUEUE_CONNECTION=database

# Object Storage (Cloudflare R2 S3-Compatible)
FILESYSTEM_DISK=r2
R2_ACCESS_KEY_ID=
R2_SECRET_ACCESS_KEY=
R2_BUCKET=lunia-cam-media
R2_ENDPOINT=https://<account-id>.r2.cloudflarestorage.com
R2_URL=https://media.luniacam.example.com

# CORS Configuration
CORS_ALLOWED_ORIGINS="https://effectcam.vercel.app,http://localhost:3000,http://localhost:5173"

# Sanctum Token Expiration (minutes)
SANCTUM_EXPIRATION=15
```

---

## 3. Health Check & Observability Endpoint

Untuk integrasi dengan load balancer dan monitoring uptime (seperti UptimeRobot atau Kubernetes Liveness Probe), sistem mewajibkan endpoint kesehatan:

* **Endpoint:** `GET /api/v1/health`
* **Response `200 OK` (Sehat):**
```json
{
  "success": true,
  "message": "Service is healthy.",
  "data": {
    "status": "UP",
    "timestamp": "2026-10-25T19:00:00+07:00",
    "version": "v2.0.0",
    "checks": {
      "database": "CONNECTED",
      "storage": "CONNECTED"
    }
  }
}
```

---

## 4. Prosedur Production Optimization Build

Pada server produksi, eksekusi deployment wajib menjalankan optimasi runtime framework:
```bash
# 1. Install production dependencies (tanpa dev package)
composer install --no-dev --optimize-autoloader

# 2. Cache konfigurasi, rute, dan events
php artisan config:cache
php artisan route:cache
php artisan event:cache

# 3. Jalankan migrasi database
php artisan migrate --force

# 4. Buat symlink storage lokal jika diperlukan
php artisan storage:link
```

---

## 5. Pemeriksaan Faktual Repositori Saat Ini

| Komponen Deployment | Keberadaan di Repo Fisik | Keterangan Faktual |
|:---|:---:|:---|
| **Berkas `.env.example`** | Belum ada | Menunggu template environment saat inisialisasi framework. |
| **`Dockerfile` & `docker-compose.yml`** | Belum ada | Menunggu penyusunan berkas kontainerisasi di Milestone 2. |
| **Workflow CI/CD (`.github/workflows/`)** | Belum ada | Menunggu setup pipeline otomatis di Milestone 2. |
| **Endpoint `/api/v1/health`** | Ada di spesifikasi ([`openapi.yaml`](file:///e:/BELAJAR/OlimHouse/luniaCam/docs/api/openapi.yaml)) | Menunggu implementasi handler kode di Milestone 2. |

---

## 6. Gap Analysis & Kriteria Penerimaan

- [ ] **Penyusunan `.env.example`:** Membuat template file konfigurasi lingkungan yang bersih tanpa rahasia sensitif.
- [ ] **Pembuatan `Dockerfile` Multi-Stage:** Mengemas PHP 8.3-FPM dengan ekstensi `pdo_mysql`, `gd`/`imagick`, `bcmath`, dan `opcache`.
- [ ] **Konfigurasi Background Cron Worker:** Menyiapkan konfigurasi crontab server untuk menjalankan `* * * * * php /var/www/artisan schedule:run >> /dev/null 2>&1`.

---

> ➡️ **Lanjut ke Modul Penutup:** [11 - Gap Analysis & Action Plan](./11-gap-analysis-and-action-plan.md)
