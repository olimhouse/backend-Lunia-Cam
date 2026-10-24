# ❌ Error Reference

> Katalog lengkap semua error code, HTTP status mapping, dan contoh response untuk setiap skenario error di seluruh API Lunia Cam V2.

---

## 1. Error Response Format

Semua error menggunakan format envelope yang konsisten:

```json
{
  "success": false,
  "error_code": "STRING_ERROR_CODE",
  "message": "Pesan error yang human-readable untuk ditampilkan ke pengguna",
  "errors": [
    {
      "field": "nama_field",
      "code": "KODE_VALIDASI",
      "message": "Pesan error spesifik untuk field ini"
    }
  ]
}
```

| Field | Tipe | Selalu Ada | Deskripsi |
|-------|------|------------|-----------|
| `success` | `boolean` | ✅ | Selalu `false` pada error |
| `error_code` | `string` | ✅ | Kode error unik dalam UPPER_SNAKE_CASE |
| `message` | `string` | ✅ | Pesan human-readable |
| `errors` | `array` | ❌ | Hanya pada validasi error (422). Detail error per field |

---

## 2. HTTP Status Code Reference

| Code | Nama | Penggunaan | Error Code yang Mungkin |
|------|------|------------|------------------------|
| `400` | Bad Request | Format request tidak valid (JSON malformed, parameter tidak masuk akal) | `BAD_REQUEST`, `FILE_NOT_UPLOADED` |
| `401` | Unauthorized | Token tidak ada, tidak valid, atau expired | `UNAUTHENTICATED`, `INVALID_CREDENTIALS`, `INVALID_REFRESH_TOKEN`, `REFRESH_TOKEN_REUSED` |
| `403` | Forbidden | Terautentikasi tapi tidak punya izin akses | `FORBIDDEN`, `QUOTA_EXCEEDED` |
| `404` | Not Found | Resource tidak ditemukan | `PHOTO_NOT_FOUND`, `EFFECT_NOT_FOUND`, `FRAME_NOT_FOUND`, `USER_NOT_FOUND` |
| `409` | Conflict | Operasi konflik dengan state saat ini | `ALREADY_CONFIRMED`, `USERNAME_CONFLICT` |
| `410` | Gone | Resource pernah ada tapi sudah dihapus permanen | `RAW_IMAGE_EXPIRED` |
| `413` | Payload Too Large | Ukuran file melebihi batas | `FILE_TOO_LARGE` |
| `415` | Unsupported Media Type | MIME type tidak didukung | `UNSUPPORTED_FILE_TYPE` |
| `422` | Unprocessable Entity | Validasi input gagal | `VALIDATION_ERROR`, `FILE_INTEGRITY_FAILED` |
| `429` | Too Many Requests | Rate limit terlampaui | `RATE_LIMIT_EXCEEDED` |
| `500` | Internal Server Error | Kesalahan internal server | `INTERNAL_ERROR` |

---

## 3. Error Code Catalog

### 3.1 Authentication Errors

#### `UNAUTHENTICATED`
**HTTP Status:** `401`  
**Kapan terjadi:** Access token tidak disertakan, tidak valid, atau sudah expired.

```json
{
  "success": false,
  "error_code": "UNAUTHENTICATED",
  "message": "Token tidak valid atau sudah expired. Silakan login kembali."
}
```

#### `INVALID_CREDENTIALS`
**HTTP Status:** `401`  
**Kapan terjadi:** Email atau password salah saat login.

```json
{
  "success": false,
  "error_code": "INVALID_CREDENTIALS",
  "message": "Email atau password salah."
}
```

#### `INVALID_REFRESH_TOKEN`
**HTTP Status:** `401`  
**Kapan terjadi:** Refresh token yang dikirim tidak valid atau sudah expired.

```json
{
  "success": false,
  "error_code": "INVALID_REFRESH_TOKEN",
  "message": "Refresh token tidak valid atau sudah expired. Silakan login kembali."
}
```

#### `REFRESH_TOKEN_REUSED`
**HTTP Status:** `401`  
**Kapan terjadi:** Refresh token yang sudah pernah digunakan dipakai lagi (indikasi token theft).

```json
{
  "success": false,
  "error_code": "REFRESH_TOKEN_REUSED",
  "message": "Refresh token sudah pernah digunakan. Semua sesi telah di-revoke demi keamanan. Silakan login kembali."
}
```

> **Tindakan backend:** Revoke SEMUA token milik user tersebut sebagai tindakan keamanan.

---

### 3.2 Authorization Errors

#### `FORBIDDEN`
**HTTP Status:** `403`  
**Kapan terjadi:** User terautentikasi tapi tidak punya izin untuk mengakses atau memodifikasi resource.

```json
{
  "success": false,
  "error_code": "FORBIDDEN",
  "message": "Anda tidak memiliki akses ke resource ini."
}
```

#### `QUOTA_EXCEEDED`
**HTTP Status:** `403`  
**Kapan terjadi:** User sudah mencapai batas kuota gallery (50 foto).

```json
{
  "success": false,
  "error_code": "QUOTA_EXCEEDED",
  "message": "Kuota gallery penuh. Anda sudah menyimpan 50 dari 50 foto. Hapus beberapa foto untuk melanjutkan."
}
```

---

### 3.3 Validation Errors

#### `VALIDATION_ERROR`
**HTTP Status:** `422`  
**Kapan terjadi:** Satu atau lebih field dalam request body tidak lolos validasi.

```json
{
  "success": false,
  "error_code": "VALIDATION_ERROR",
  "message": "Data yang dikirim tidak valid.",
  "errors": [
    {
      "field": "email",
      "code": "REQUIRED",
      "message": "Email wajib diisi."
    },
    {
      "field": "password",
      "code": "TOO_SHORT",
      "message": "Password harus minimal 8 karakter."
    }
  ]
}
```

**Daftar validation code per field:**

| Field Code | Deskripsi |
|------------|-----------|
| `REQUIRED` | Field wajib tidak diisi |
| `INVALID_FORMAT` | Format tidak sesuai (contoh: email tidak valid) |
| `TOO_SHORT` | Nilai terlalu pendek (di bawah minimum) |
| `TOO_LONG` | Nilai terlalu panjang (di atas maximum) |
| `TOO_WEAK` | Password tidak cukup kuat |
| `ALREADY_EXISTS` | Nilai sudah digunakan (email, username) |
| `INVALID_VALUE` | Nilai tidak termasuk dalam pilihan yang diizinkan (enum) |
| `INVALID_REFERENCE` | ID referensi (effect_id, frame_id) tidak ditemukan atau tidak aktif |
| `MISMATCH` | Konfirmasi tidak cocok (password_confirmation) |
| `MAX_SIZE_EXCEEDED` | Ukuran file melebihi batas |
| `INVALID_MIME` | MIME type tidak diizinkan |

#### `FILE_INTEGRITY_FAILED`
**HTTP Status:** `422`  
**Kapan terjadi:** Magic bytes file yang diupload tidak cocok dengan MIME type yang diklaim.

```json
{
  "success": false,
  "error_code": "FILE_INTEGRITY_FAILED",
  "message": "File yang diupload tidak sesuai dengan MIME type yang diklaim. File mungkin corrupt atau bukan gambar yang valid."
}
```

---

### 3.4 File Errors

#### `FILE_TOO_LARGE`
**HTTP Status:** `413`  
**Kapan terjadi:** File yang diupload melebihi batas ukuran.

```json
{
  "success": false,
  "error_code": "FILE_TOO_LARGE",
  "message": "Ukuran file maksimal 10 MB."
}
```

> **Batas ukuran per konteks:**
> | Konteks | Batas |
> |---------|-------|
> | Photo (raw/final) | 10 MB |
> | Avatar | 2 MB |
> | Custom effect/frame | 5 MB |

#### `UNSUPPORTED_FILE_TYPE`
**HTTP Status:** `415`  
**Kapan terjadi:** MIME type file tidak termasuk dalam daftar yang diizinkan.

```json
{
  "success": false,
  "error_code": "UNSUPPORTED_FILE_TYPE",
  "message": "Format file tidak didukung. Gunakan JPEG, PNG, atau WebP."
}
```

> **MIME types per konteks:**
> | Konteks | MIME Types |
> |---------|-----------|
> | Photo (raw/final) | `image/jpeg`, `image/png`, `image/webp` |
> | Avatar | `image/jpeg`, `image/png`, `image/webp` |
> | Custom effect/frame | `image/png`, `image/webp` |

---

### 3.5 Resource Errors

#### `PHOTO_NOT_FOUND`
**HTTP Status:** `404`  

```json
{
  "success": false,
  "error_code": "PHOTO_NOT_FOUND",
  "message": "Foto tidak ditemukan."
}
```

#### `EFFECT_NOT_FOUND`
**HTTP Status:** `404`  

```json
{
  "success": false,
  "error_code": "EFFECT_NOT_FOUND",
  "message": "Effect tidak ditemukan atau sudah tidak aktif."
}
```

#### `FRAME_NOT_FOUND`
**HTTP Status:** `404`  

```json
{
  "success": false,
  "error_code": "FRAME_NOT_FOUND",
  "message": "Frame tidak ditemukan atau sudah tidak aktif."
}
```

#### `RAW_IMAGE_EXPIRED`
**HTTP Status:** `410`  
**Kapan terjadi:** User mencoba mendownload raw image yang sudah melewati TTL 7 hari.

```json
{
  "success": false,
  "error_code": "RAW_IMAGE_EXPIRED",
  "message": "Foto mentah (raw) sudah dihapus setelah melewati masa retensi 7 hari. Hanya foto final yang tersedia."
}
```

---

### 3.6 State Conflict Errors

#### `ALREADY_CONFIRMED`
**HTTP Status:** `409`  
**Kapan terjadi:** Upload confirm dipanggil untuk foto yang sudah dikonfirmasi.

```json
{
  "success": false,
  "error_code": "ALREADY_CONFIRMED",
  "message": "Foto ini sudah pernah dikonfirmasi sebelumnya."
}
```

---

### 3.7 Rate Limit Errors

#### `RATE_LIMIT_EXCEEDED`
**HTTP Status:** `429`  

```json
{
  "success": false,
  "error_code": "RATE_LIMIT_EXCEEDED",
  "message": "Terlalu banyak request. Coba lagi dalam 43 detik."
}
```

**Response headers yang disertakan:**

| Header | Contoh | Deskripsi |
|--------|--------|-----------|
| `X-RateLimit-Limit` | `60` | Batas request per window |
| `X-RateLimit-Remaining` | `0` | Sisa request |
| `Retry-After` | `43` | Detik hingga bisa request lagi |

**Rate limit per scope:**

| Scope | Limit | Identifier |
|-------|-------|------------|
| General API | 60 req / menit | User ID atau IP |
| Upload endpoints | 20 req / menit | User ID |
| Auth endpoints | 10 req / menit | IP address |

---

### 3.8 Server Errors

#### `INTERNAL_ERROR`
**HTTP Status:** `500`  
**Kapan terjadi:** Kesalahan yang tidak terduga di server.

```json
{
  "success": false,
  "error_code": "INTERNAL_ERROR",
  "message": "Terjadi kesalahan pada server. Tim kami sudah diberitahu dan sedang menangani masalah ini."
}
```

> **Catatan:** Pada environment production, detail error internal **tidak pernah** diekspos ke client. Semua error 500 menggunakan pesan generic. Detail error di-log secara internal untuk debugging.

---

### 3.9 General Errors

#### `BAD_REQUEST`
**HTTP Status:** `400`  
**Kapan terjadi:** Request body bukan JSON valid, atau request secara umum tidak bisa diproses.

```json
{
  "success": false,
  "error_code": "BAD_REQUEST",
  "message": "Request tidak valid. Pastikan body berformat JSON yang benar."
}
```

#### `FILE_NOT_UPLOADED`
**HTTP Status:** `400`  
**Kapan terjadi:** Upload confirm dipanggil tapi file belum terdeteksi di storage.

```json
{
  "success": false,
  "error_code": "FILE_NOT_UPLOADED",
  "message": "File belum terdeteksi di storage. Pastikan file sudah diupload ke URL yang diberikan sebelum mengonfirmasi."
}
```

---

## 4. Error Handling Best Practices untuk Frontend

```
┌──────────────────────────────────────────────────────────────┐
│              FRONTEND ERROR HANDLING GUIDE                    │
├──────────────────────────────────────────────────────────────┤
│                                                              │
│  401 UNAUTHENTICATED:                                        │
│  └── Coba refresh token otomatis                             │
│      ├── Berhasil → Retry request original                   │
│      └── Gagal → Redirect ke login                           │
│                                                              │
│  401 INVALID_REFRESH_TOKEN:                                  │
│  └── Redirect ke login                                       │
│                                                              │
│  403 QUOTA_EXCEEDED:                                         │
│  └── Tampilkan dialog "Gallery penuh"                        │
│      dengan shortcut ke halaman manage photos                │
│                                                              │
│  422 VALIDATION_ERROR:                                       │
│  └── Loop `errors[]` array, tampilkan pesan                  │
│      di bawah masing-masing input field                      │
│                                                              │
│  429 RATE_LIMIT_EXCEEDED:                                    │
│  └── Tampilkan toast "Terlalu cepat"                         │
│      Retry otomatis setelah `Retry-After` detik              │
│                                                              │
│  500 INTERNAL_ERROR:                                         │
│  └── Tampilkan generic error toast                           │
│      "Ups, terjadi kesalahan. Coba lagi nanti."              │
│                                                              │
└──────────────────────────────────────────────────────────────┘
```
