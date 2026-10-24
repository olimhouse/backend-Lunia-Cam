# 📐 Overview & Conventions

> Dokumen ini mencakup keputusan arsitektur, konvensi global, format response, dan aturan validasi yang berlaku di seluruh API.

---

## 1. Project Overview

| Aspek | Detail |
|-------|--------|
| **Produk** | Lunia Cam V2 — Aplikasi kamera web berbasis EffectCam |
| **Target Release** | 5 Desember 2026 |
| **Backend Framework** | Laravel 13.x (PHP 8.3+) |
| **Database** | MySQL 8.x |
| **Auth** | Laravel Sanctum (API Token) dengan JWT-style Access + Refresh Token |
| **Object Storage** | Local Disk (dev) → Cloudflare R2 / S3-compatible (prod) |

---

## 2. Architectural Decisions

### 2.1 Authentication & Guest Mode

- **Guest Mode** diperbolehkan: pengguna bisa membuka kamera, memilih frame/efek, mengambil foto, dan mengunduh hasil secara lokal di browser **tanpa login**.
- **Login wajib** saat pengguna ingin:
  - Menyimpan foto ke cloud gallery
  - Memperbarui profil
  - Upload custom effect/frame
- **Skema autentikasi:**
  - Access Token (bearer) — expiry **15 menit**
  - Refresh Token — expiry **14 hari**
- **Ekspansi OAuth:** Skema database sudah disiapkan dengan kolom `auth_provider` dan `provider_id` untuk integrasi Google OAuth di fase selanjutnya.

### 2.2 Storage & Upload Pipeline

- **Backend tidak menerima binary file secara langsung.** Backend bertindak sebagai otorisator dan pencatat metadata.
- Mekanisme **Two-Phase Presigned Upload URL:**
  1. **Phase 1 — Upload Intent:** Frontend meminta presigned URL ke backend. Backend memvalidasi hak akses, kuota, MIME type, dan ukuran file.
  2. **Phase 2 — Upload Confirm:** Setelah frontend selesai upload langsung ke storage, frontend mengirim konfirmasi ke backend. Backend melakukan magic bytes inspection dan menyimpan metadata ke database.
- **Migration Path:** Pindah dari local disk ke cloud storage cukup dengan mengubah konfigurasi `.env` — tidak ada perubahan kode.

### 2.3 Asset Separation & Lifecycle (TTL)

| Tipe | TTL | Keterangan |
|------|-----|-----------|
| **Raw Image** (foto mentah kamera) | **7 hari** | Auto-cleanup oleh background scheduler |
| **Final Image** (foto + frame/effect) | **14 hari** | Auto-cleanup oleh background scheduler |
| **Pinned Photo** | ♾️ **Exempt** | Foto yang di-pin tidak terkena auto-cleanup |

- Background worker (Laravel Scheduler) berjalan **daily** untuk membersihkan foto yang sudah melewati TTL.
- **Kuota gallery:** Maksimal **50 foto tersimpan** per user di cloud. Mengambil foto di kamera tidak terbatas.

### 2.4 Thumbnail Generation

- Saat **upload confirm**, backend secara otomatis generate thumbnail dengan lebar **300px** (aspect ratio dipertahankan).
- Thumbnail digunakan untuk gallery list view agar loading lebih cepat.
- Pemrosesan menggunakan Laravel Image (Intervention Image) — ringan dan tidak membebani server.

---

## 3. Global Conventions

### 3.1 Base URL

```
/api/v1
```

Semua endpoint menggunakan prefix ini. Contoh lengkap:
```
https://api.luniacam.com/api/v1/auth/login
```

### 3.2 Required Headers

| Header | Nilai | Wajib |
|--------|-------|-------|
| `Content-Type` | `application/json` | ✅ Untuk semua request dengan body |
| `Accept` | `application/json` | ✅ Untuk semua request |
| `Authorization` | `Bearer <access_token>` | 🔐 Untuk protected routes saja |

### 3.3 Naming Conventions

| Aspek | Konvensi | Contoh |
|-------|----------|--------|
| URL path | `kebab-case` | `/upload-intent`, `/limited-time` |
| JSON field | `snake_case` | `created_at`, `photo_id`, `raw_image_url` |
| Error code | `UPPER_SNAKE_CASE` | `VALIDATION_ERROR`, `QUOTA_EXCEEDED` |

---

## 4. Response Format

### 4.1 Success Response Envelope

Semua response sukses menggunakan format seragam:

```json
{
  "success": true,
  "message": "Deskripsi operasi yang berhasil",
  "data": {
    // Payload data — bisa object, array, atau null
  }
}
```

**Dengan pagination (untuk list endpoint):**

```json
{
  "success": true,
  "message": "Data berhasil diambil",
  "data": [
    { /* item 1 */ },
    { /* item 2 */ }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 15,
    "total": 47,
    "last_page": 4,
    "from": 1,
    "to": 15
  }
}
```

### 4.2 Error Response Envelope

Semua response error menggunakan format seragam:

```json
{
  "success": false,
  "error_code": "STRING_ERROR_CODE",
  "message": "Pesan error yang human-readable",
  "errors": [
    {
      "field": "nama_field",
      "code": "KODE_VALIDASI",
      "message": "Pesan error spesifik untuk field ini"
    }
  ]
}
```

> **Catatan:** Field `errors` bersifat **opsional** — hanya muncul pada error validasi (422) yang memiliki detail per field. Untuk error lain (401, 403, 404, dll), `errors` tidak disertakan.

---

## 5. HTTP Status Codes

| Code | Nama | Penggunaan di Lunia Cam |
|------|------|-------------------------|
| `200` | OK | Request berhasil (GET, PATCH, DELETE) |
| `201` | Created | Resource baru berhasil dibuat (register, upload confirm) |
| `204` | No Content | Operasi berhasil tanpa response body (logout) |
| `400` | Bad Request | Request tidak valid secara umum (format JSON salah, parameter hilang) |
| `401` | Unauthorized | Token tidak valid, expired, atau tidak disertakan |
| `403` | Forbidden | Tidak punya akses ke resource ini (bukan pemilik foto, dll) |
| `404` | Not Found | Resource tidak ditemukan |
| `413` | Payload Too Large | Ukuran file melebihi batas maksimal (10 MB) |
| `415` | Unsupported Media Type | MIME type file tidak diizinkan |
| `422` | Unprocessable Entity | Validasi gagal — detail ada di field `errors` |
| `429` | Too Many Requests | Rate limit terlampaui |
| `500` | Internal Server Error | Kesalahan server yang tidak terduga |

---

## 6. File Validation Rules

### 6.1 Photo Upload

| Aturan | Nilai |
|--------|-------|
| **Ukuran maksimal** | 10 MB (10.485.760 bytes) |
| **MIME types diizinkan** | `image/jpeg`, `image/png`, `image/webp` |
| **Ekstensi diizinkan** | `.jpg`, `.jpeg`, `.png`, `.webp` |
| **Resolusi maksimal** | 3840 × 2160 (di bawah 4K) |

### 6.2 Validasi Dua Tahap

| Tahap | Lokasi | Yang Divalidasi |
|-------|--------|-----------------|
| **Phase 1 — Upload Intent** | Backend | MIME type (dari request body), ukuran file (dari request body), kuota user |
| **Phase 2 — Upload Confirm** | Backend | **Magic bytes inspection** — memverifikasi bahwa file yang benar-benar diupload sesuai dengan MIME type yang diklaim |

### 6.3 Avatar Upload

| Aturan | Nilai |
|--------|-------|
| **Ukuran maksimal** | 2 MB (2.097.152 bytes) |
| **MIME types diizinkan** | `image/jpeg`, `image/png`, `image/webp` |
| **Dimensi yang dihasilkan** | 256 × 256 px (auto-crop & resize oleh backend) |

### 6.4 Custom Effect/Frame Upload

| Aturan | Nilai |
|--------|-------|
| **Ukuran maksimal** | 5 MB (5.242.880 bytes) |
| **MIME types diizinkan** | `image/png`, `image/webp` (harus support transparency) |

---

## 7. Authentication Requirement

| Level | Deskripsi | Endpoints |
|-------|-----------|-----------|
| **Public** | Tidak memerlukan token. Bisa diakses siapa saja. | Register, Login, Refresh, List Effects, List Frames, List Limited-Time |
| **Protected** | Wajib menyertakan `Authorization: Bearer <access_token>`. | Semua endpoint lainnya |

Untuk endpoint **Protected**, jika token tidak disertakan atau tidak valid, server mengembalikan:

```json
{
  "success": false,
  "error_code": "UNAUTHENTICATED",
  "message": "Token tidak valid atau sudah expired. Silakan login kembali."
}
```

**HTTP Status:** `401 Unauthorized`

---

## 8. Rate Limiting

| Scope | Limit | Identifier |
|-------|-------|------------|
| **General API** | 60 request / menit | Per user ID (auth) atau per IP (guest) |
| **Upload (Intent + Confirm)** | 20 request / menit | Per user ID |
| **Auth (Login, Register)** | 10 request / menit | Per IP address |

Ketika rate limit terlampaui, server mengembalikan:

```json
{
  "success": false,
  "error_code": "RATE_LIMIT_EXCEEDED",
  "message": "Terlalu banyak request. Coba lagi dalam 43 detik."
}
```

**HTTP Status:** `429 Too Many Requests`

**Response Headers:**

| Header | Contoh | Deskripsi |
|--------|--------|-----------|
| `X-RateLimit-Limit` | `60` | Batas maksimal per window |
| `X-RateLimit-Remaining` | `0` | Sisa request yang diperbolehkan |
| `Retry-After` | `43` | Detik hingga window reset |
