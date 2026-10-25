# ⚙️ 01 - Identifikasi Framework dan Versi

> **Audit Item 1:** Identifikasi framework, versi runtime, status dependensi, dan kesiapan toolchain lokal.  
> **Status Audit:** 🟡 **Design Defined & Validated (Scaffolding Codebase Pending)**  
> **Target Rilis:** 5 Desember 2026  

---

## 1. Temuan Target Spesifikasi Framework (Design Baseline)

Berdasarkan dokumen arsitektur [`README.md`](file:///e:/BELAJAR/OlimHouse/luniaCam/README.md) dan ketetapan perancangan sistem:

* **Framework Utama:** **Laravel (Versi 11.x / 12.x LTS / Compatible 13.x)**
  * **Alasan Pemilihan:** Laravel dipilih karena menyediakan ekosistem API modern kelas enterprise secara out-of-the-box (routing terstruktur, middleware pipelines, Eloquent ORM, migrasi database version-controlled, sistem autentikasi token melalui Sanctum, serta abstraksi filesystem yang mendukung S3/Cloudflare R2).
* **Runtime Language:** **PHP 8.3+**
  * **Fitur PHP 8.3 yang ditargetkan:** Typed class constants, dynamic class constant fetch, `json_validate()` native function, serta peningkatan performa JIT compiler untuk throughput request API kamera.
* **Arsitektur Aplikasi:** **Headless API-Only Mode**
  * Backend Lunia Cam V2 murni bertindak sebagai RESTful JSON API provider untuk klien web kamera (Frontend Next.js/Vite pada URL V1 `https://effectcam.vercel.app/`). Tidak membutuhkan server-side blade rendering, Livewire, atau Inertia.

---

## 2. Pemeriksaan Faktual Repositori & Toolchain Lokal

Hasil penelusuran fisik pada repositori [`backend-Lunia-Cam`](file:///e:/BELAJAR/OlimHouse/luniaCam) pada tanggal 25 Oktober 2026:

| Komponen Audit | Hasil Pemeriksaan Faktual | Status | Catatan / Temuan |
|:---|:---|:---:|:---|
| **Root Directory** | Hanya berisi `.git`, `.gitignore`, `README.md`, dan folder `docs/` | 🟡 Expected | Repositori berada pada kondisi pasca-Milestone 1 (Design Phase). |
| **`composer.json`** | File belum ada di root direktori | ⏳ Pending | Project Laravel belum diinisialisasi via Composer create-project. |
| **`artisan` binary** | File belum ada di root direktori | ⏳ Pending | Menunggu eksekusi inisialisasi framework pada Milestone 2. |
| **Lokal CLI: `php`** | `The term 'php' is not recognized` di terminal PowerShell lokal | ⚠️ Perhatian | PHP belum terpasang atau belum didaftarkan pada Environment Variable `PATH` sistem operasi Windows pengguna. |
| **Lokal CLI: `composer`** | `The term 'composer' is not recognized` di terminal PowerShell lokal | ⚠️ Perhatian | Composer belum terdeteksi secara global di terminal. |

---

## 3. Rencana Dependensi Ekosistem (Composer Packages)

Ketika inisialisasi framework dilakukan pada Milestone 2, paket-paket Composer berikut telah dipetakan untuk memenuhi seluruh kebutuhan fungsional API:

```json
{
  "require": {
    "php": "^8.3",
    "laravel/framework": "^11.0|^12.0",
    "laravel/sanctum": "^4.0",
    "league/flysystem-aws-s3-v3": "^3.0",
    "intervention/image": "^3.0"
  },
  "require-dev": {
    "fakerphp/faker": "^1.23",
    "mockery/mockery": "^1.6",
    "nunomaduro/collision": "^8.0",
    "phpunit/phpunit": "^11.0"
  }
}
```

### Rincian Kegunaan Paket:
1. **`laravel/sanctum`**: Mengelola stateful/stateless bearer token authentication dengan masa berlaku pendek (15 menit) dan refresh token (14 hari).
2. **`league/flysystem-aws-s3-v3`**: Adapter driver penyimpanan Cloudflare R2 / AWS S3 yang memungkinkan komputasi presigned upload URL (`temporaryUploadUrl`).
3. **`intervention/image` (v3)**: Pemrosesan gambar di level backend untuk pembuatan thumbnail otomatis berukuran lebar 300px ketika foto dikonfirmasi selesai diunggah.

---

## 4. Gap Analysis & Kriteria Penerimaan (Acceptance Criteria)

Untuk menutup gap antara perancangan dan implementasi fisik pada Milestone 2, langkah-langkah berikut wajib dipenuhi:

- [ ] **Setup Toolchain:** Memastikan runtime PHP 8.3+ dan Composer terinstal dan dapat dipanggil melalui terminal (`php -v` dan `composer -V` mengeluarkan output valid).
- [ ] **Scaffolding Proyek:** Menjalankan pembuatan proyek Laravel API di direktori root dengan konfigurasi API-only (memanfaatkan `php artisan install:api`).
- [ ] **Konfigurasi Git Ignore:** Memastikan `.gitignore` mengabaikan folder `/vendor/`, file `.env`, dan direktori `storage/*.key` agar tidak bocor ke publik.
- [ ] **Verifikasi Versi:** Memastikan `composer.json` mengunci PHP ke `>=8.3` dan Laravel ke versi stabil yang ditentukan.

---

> ➡️ **Lanjut ke Modul Audit Berikutnya:** [02 - Struktur API](./02-api-structure.md)
