# 📸 Media Upload Pipeline

> Upload foto menggunakan mekanisme **Two-Phase Presigned URL**.
> Backend tidak menerima binary file secara langsung — hanya menerbitkan URL upload dan mencatat metadata.
> Semua endpoint di halaman ini bersifat **Protected**.

---

## Upload Flow Overview

```
┌──────────┐       Phase 1: Intent        ┌──────────┐
│          │ ──────────────────────────►   │          │
│          │  POST /media/upload-intent    │          │
│          │                               │          │
│ Frontend │ ◄──────────────────────────   │ Backend  │
│          │  {upload_urls, photo_id}      │          │
│          │                               │          │
│          │   Direct Upload (PUT)         │          │
│          │ ─────────────────────►        │ Storage  │
│          │   (file binary ke storage)    │ (R2/S3)  │
│          │                               │          │
│          │       Phase 2: Confirm        │          │
│          │ ──────────────────────────►   │ Backend  │
│          │  POST /media/confirm          │          │
│          │  {photo_id, metadata}         │          │
│          │                               │          │
│          │ ◄──────────────────────────   │          │
│          │  {photo object + thumbnail}   │          │
└──────────┘                               └──────────┘
```

---

## 1. Upload Intent

Meminta presigned upload URL untuk foto raw dan foto final. Backend memvalidasi hak akses, kuota, dan parameter file sebelum menerbitkan URL.

| Aspek | Detail |
|-------|--------|
| **Method** | `POST` |
| **Path** | `/api/v1/media/upload-intent` |
| **Access** | 🔐 Protected |
| **Rate Limit** | 20 req/menit per user |

### Request Headers

| Header | Nilai |
|--------|-------|
| `Authorization` | `Bearer <access_token>` |
| `Content-Type` | `application/json` |
| `Accept` | `application/json` |

### Request Body

| Field | Tipe | Wajib | Validasi |
|-------|------|-------|----------|
| `raw_filename` | `string` | ✅ | Nama file asli foto mentah (contoh: `IMG_20261024.jpg`) |
| `raw_mime_type` | `string` | ✅ | Salah satu: `image/jpeg`, `image/png`, `image/webp` |
| `raw_size` | `integer` | ✅ | Ukuran file raw dalam bytes. Maksimal 10.485.760 (10 MB) |
| `final_filename` | `string` | ✅ | Nama file foto final (contoh: `IMG_20261024_edited.webp`) |
| `final_mime_type` | `string` | ✅ | Salah satu: `image/jpeg`, `image/png`, `image/webp` |
| `final_size` | `integer` | ✅ | Ukuran file final dalam bytes. Maksimal 10.485.760 (10 MB) |

### Request Example

```json
{
  "raw_filename": "IMG_20261024_143052.jpg",
  "raw_mime_type": "image/jpeg",
  "raw_size": 4521984,
  "final_filename": "IMG_20261024_143052_filtered.webp",
  "final_mime_type": "image/webp",
  "final_size": 3145728
}
```

### Success Response

**Status:** `200 OK`

```json
{
  "success": true,
  "message": "Upload URL berhasil diterbitkan. URL berlaku selama 15 menit.",
  "data": {
    "photo_id": "ph_a1b2c3d4e5f6",
    "raw_upload": {
      "url": "https://storage.luniacam.com/tmp/raw/ph_a1b2c3d4e5f6.jpg?X-Amz-Signature=abc123...",
      "method": "PUT",
      "headers": {
        "Content-Type": "image/jpeg",
        "Content-Length": "4521984"
      },
      "expires_at": "2026-10-24T15:15:00.000000Z"
    },
    "final_upload": {
      "url": "https://storage.luniacam.com/tmp/final/ph_a1b2c3d4e5f6.webp?X-Amz-Signature=def456...",
      "method": "PUT",
      "headers": {
        "Content-Type": "image/webp",
        "Content-Length": "3145728"
      },
      "expires_at": "2026-10-24T15:15:00.000000Z"
    }
  }
}
```

> **Frontend harus:**
> 1. Upload raw file ke `raw_upload.url` dengan `PUT` method dan headers yang diberikan
> 2. Upload final file ke `final_upload.url` dengan `PUT` method dan headers yang diberikan
> 3. Setelah **kedua upload selesai**, panggil endpoint **Upload Confirm**

### Error Scenarios

**Kuota Habis — `403 Forbidden`**

```json
{
  "success": false,
  "error_code": "QUOTA_EXCEEDED",
  "message": "Kuota gallery penuh. Anda sudah menyimpan 50 dari 50 foto. Hapus beberapa foto untuk melanjutkan."
}
```

**Ukuran File Terlalu Besar — `413 Payload Too Large`**

```json
{
  "success": false,
  "error_code": "FILE_TOO_LARGE",
  "message": "Ukuran file maksimal 10 MB.",
  "errors": [
    {
      "field": "raw_size",
      "code": "MAX_SIZE_EXCEEDED",
      "message": "Ukuran file raw (12.582.912 bytes) melebihi batas maksimal 10.485.760 bytes (10 MB)."
    }
  ]
}
```

**MIME Type Tidak Didukung — `415 Unsupported Media Type`**

```json
{
  "success": false,
  "error_code": "UNSUPPORTED_FILE_TYPE",
  "message": "Format file tidak didukung.",
  "errors": [
    {
      "field": "final_mime_type",
      "code": "INVALID_MIME",
      "message": "MIME type 'image/gif' tidak diizinkan. Gunakan: image/jpeg, image/png, atau image/webp."
    }
  ]
}
```

**Validasi Gagal — `422 Unprocessable Entity`**

```json
{
  "success": false,
  "error_code": "VALIDATION_ERROR",
  "message": "Data yang dikirim tidak valid.",
  "errors": [
    {
      "field": "raw_filename",
      "code": "REQUIRED",
      "message": "Nama file raw wajib diisi."
    },
    {
      "field": "final_size",
      "code": "REQUIRED",
      "message": "Ukuran file final wajib diisi."
    }
  ]
}
```

---

## 2. Upload Confirm

Mengonfirmasi bahwa file sudah berhasil diupload ke storage, mengirimkan metadata tambahan (effect, frame, aspect ratio), dan memicu backend untuk:
1. **Memvalidasi file** (magic bytes inspection)
2. **Generate thumbnail** (300px width)
3. **Menyimpan metadata** ke database
4. **Menghitung TTL** (raw: 7 hari, final: 14 hari)

| Aspek | Detail |
|-------|--------|
| **Method** | `POST` |
| **Path** | `/api/v1/media/confirm` |
| **Access** | 🔐 Protected |
| **Rate Limit** | 20 req/menit per user |

### Request Headers

| Header | Nilai |
|--------|-------|
| `Authorization` | `Bearer <access_token>` |
| `Content-Type` | `application/json` |
| `Accept` | `application/json` |

### Request Body

| Field | Tipe | Wajib | Validasi |
|-------|------|-------|----------|
| `photo_id` | `string` | ✅ | ID foto yang didapat dari upload-intent |
| `effect_ids` | `array<integer>` | ❌ | Array ID effects yang digunakan. Default: `[]` |
| `frame_id` | `integer\|null` | ❌ | ID frame yang digunakan. `null` jika tanpa frame |
| `aspect_ratio` | `string` | ❌ | Aspect ratio foto. Contoh: `"4:3"`, `"16:9"`, `"1:1"`. Default: `"4:3"` |
| `caption` | `string\|null` | ❌ | Keterangan/caption foto. Max 500 karakter |

### Request Example

```json
{
  "photo_id": "ph_a1b2c3d4e5f6",
  "effect_ids": [3, 7],
  "frame_id": 12,
  "aspect_ratio": "4:3",
  "caption": "Sunset vibes di pantai 🌅"
}
```

### Success Response

**Status:** `201 Created`

```json
{
  "success": true,
  "message": "Foto berhasil disimpan ke gallery.",
  "data": {
    "id": "ph_a1b2c3d4e5f6",
    "raw_image_url": "https://storage.luniacam.com/photos/1/raw/ph_a1b2c3d4e5f6.jpg",
    "final_image_url": "https://storage.luniacam.com/photos/1/final/ph_a1b2c3d4e5f6.webp",
    "thumbnail_url": "https://storage.luniacam.com/photos/1/thumb/ph_a1b2c3d4e5f6_300.webp",
    "caption": "Sunset vibes di pantai 🌅",
    "aspect_ratio": "4:3",
    "is_pinned": false,
    "effects": [
      { "id": 3, "name": "Vintage Film", "slug": "vintage-film" },
      { "id": 7, "name": "Warm Glow", "slug": "warm-glow" }
    ],
    "frame": {
      "id": 12,
      "name": "Classic Polaroid",
      "slug": "classic-polaroid"
    },
    "file_info": {
      "raw_size": 4521984,
      "raw_mime": "image/jpeg",
      "final_size": 3145728,
      "final_mime": "image/webp",
      "thumbnail_size": 45120,
      "thumbnail_mime": "image/webp"
    },
    "ttl": {
      "raw_expires_at": "2026-10-31T14:30:00.000000Z",
      "final_expires_at": "2026-11-07T14:30:00.000000Z",
      "raw_remaining_seconds": 604800,
      "final_remaining_seconds": 1209600
    },
    "created_at": "2026-10-24T14:30:00.000000Z"
  }
}
```

### Error Scenarios

**Photo ID Tidak Ditemukan — `404 Not Found`**

```json
{
  "success": false,
  "error_code": "PHOTO_NOT_FOUND",
  "message": "Photo ID tidak ditemukan atau upload URL sudah expired."
}
```

**File Belum Diupload ke Storage — `400 Bad Request`**

```json
{
  "success": false,
  "error_code": "FILE_NOT_UPLOADED",
  "message": "File belum terdeteksi di storage. Pastikan file sudah diupload ke URL yang diberikan sebelum mengonfirmasi."
}
```

**Magic Bytes Mismatch — `422 Unprocessable Entity`**

```json
{
  "success": false,
  "error_code": "FILE_INTEGRITY_FAILED",
  "message": "File yang diupload tidak sesuai dengan MIME type yang diklaim. File mungkin corrupt atau bukan gambar yang valid."
}
```

**Effect/Frame Tidak Ditemukan — `422 Unprocessable Entity`**

```json
{
  "success": false,
  "error_code": "VALIDATION_ERROR",
  "message": "Data yang dikirim tidak valid.",
  "errors": [
    {
      "field": "effect_ids",
      "code": "INVALID_REFERENCE",
      "message": "Effect dengan ID 99 tidak ditemukan atau sudah tidak aktif."
    }
  ]
}
```

**Upload Sudah Dikonfirmasi — `409 Conflict`**

```json
{
  "success": false,
  "error_code": "ALREADY_CONFIRMED",
  "message": "Foto ini sudah pernah dikonfirmasi sebelumnya."
}
```

---

## Upload Lifecycle Summary

```
┌─────────────────────────────────────────────────────────────────────┐
│                      PHOTO LIFECYCLE                                │
├─────────────────────────────────────────────────────────────────────┤
│                                                                     │
│  Upload Intent ──► Pending (15 min TTL untuk upload)                │
│       │                                                             │
│       ├── Upload ke storage + Confirm ──► Active                    │
│       │       │                                                     │
│       │       ├── Raw Image  ──► Auto-delete setelah 7 hari         │
│       │       ├── Final Image ──► Auto-delete setelah 14 hari       │
│       │       └── Pinned? ──► Exempt dari auto-delete               │
│       │                                                             │
│       └── Tidak di-confirm dalam 15 menit ──► Expired (cleanup)     │
│                                                                     │
│  Soft Delete ──► Marked deleted ──► Hard delete setelah 7 hari      │
│                                                                     │
└─────────────────────────────────────────────────────────────────────┘
```
