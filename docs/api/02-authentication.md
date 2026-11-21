# 🔐 Authentication Endpoints

> Semua endpoint autentikasi menggunakan prefix `/api/v1/auth`.
> Skema JWT-style: Access Token (15 menit) + Refresh Token (14 hari) via Laravel Sanctum.

---

## 1. Register

Membuat akun baru dengan email dan password.

| Aspek | Detail |
|-------|--------|
| **Method** | `POST` |
| **Path** | `/api/v1/auth/register` |
| **Access** | 🔓 Public |
| **Rate Limit** | 10 req/menit per IP |

### Request Headers

| Header | Nilai |
|--------|-------|
| `Content-Type` | `application/json` |
| `Accept` | `application/json` |

### Request Body

| Field | Tipe | Wajib | Validasi |
|-------|------|-------|----------|
| `name` | `string` | ✅ | Min 2, Max 100 karakter |
| `username` | `string` | ✅ | Min 3, Max 30, alfanumerik + underscore, **unik (case-insensitive)** |
| `email` | `string` | ✅ | Format email valid, **unik** |
| `password` | `string` | ✅ | Min 8 karakter, harus mengandung huruf dan angka |
| `password_confirmation` | `string` | ✅ | Harus sama dengan `password` |

### Request Example

```json
{
  "name": "Sayyid Muhammad",
  "username": "sayyid_cam",
  "email": "sayyid@luniacam.com",
  "password": "SecurePass123",
  "password_confirmation": "SecurePass123"
}
```

### Success Response

**Status:** `201 Created`

```json
{
  "success": true,
  "message": "Registrasi berhasil. Selamat datang di Lunia Cam!",
  "data": {
    "user": {
      "id": 1,
      "name": "Sayyid Muhammad",
      "username": "sayyid_cam",
      "email": "sayyid@luniacam.com",
      "avatar_url": null,
      "bio": null,
      "profile_theme": "default",
      "created_at": "2026-10-24T08:30:00.000000Z"
    },
    "tokens": {
      "access_token": "1|abc123xyz456...",
      "refresh_token": "2|def789uvw012...",
      "token_type": "Bearer",
      "access_expires_in": 900,
      "refresh_expires_in": 1209600
    }
  }
}
```

### Error Scenarios

**Validasi Gagal — `422 Unprocessable Entity`**

```json
{
  "success": false,
  "error_code": "VALIDATION_ERROR",
  "message": "Data yang dikirim tidak valid.",
  "errors": [
    {
      "field": "email",
      "code": "ALREADY_EXISTS",
      "message": "Email sudah terdaftar."
    },
    {
      "field": "username",
      "code": "ALREADY_EXISTS",
      "message": "Username sudah digunakan."
    },
    {
      "field": "password",
      "code": "TOO_WEAK",
      "message": "Password harus minimal 8 karakter dan mengandung huruf serta angka."
    }
  ]
}
```

**Rate Limit — `429 Too Many Requests`**

```json
{
  "success": false,
  "error_code": "RATE_LIMIT_EXCEEDED",
  "message": "Terlalu banyak percobaan registrasi. Coba lagi dalam 58 detik."
}
```

---

## 2. Login

Autentikasi pengguna dan mendapatkan pasangan token.

| Aspek | Detail |
|-------|--------|
| **Method** | `POST` |
| **Path** | `/api/v1/auth/login` |
| **Access** | 🔓 Public |
| **Rate Limit** | 10 req/menit per IP |

### Request Body

| Field | Tipe | Wajib | Validasi |
|-------|------|-------|----------|
| `email` | `string` | ✅ | Format email valid |
| `password` | `string` | ✅ | Tidak boleh kosong |

### Request Example

```json
{
  "email": "sayyid@luniacam.com",
  "password": "SecurePass123"
}
```

### Success Response

**Status:** `200 OK`

```json
{
  "success": true,
  "message": "Login berhasil.",
  "data": {
    "user": {
      "id": 1,
      "name": "Sayyid Muhammad",
      "username": "sayyid_cam",
      "email": "sayyid@luniacam.com",
      "avatar_url": "https://storage.luniacam.com/avatars/1/avatar_256.webp",
      "bio": "Fotografer amatir yang suka eksperimen filter",
      "profile_theme": "midnight",
      "photos_count": 23,
      "pinned_count": 5,
      "created_at": "2026-10-24T08:30:00.000000Z"
    },
    "tokens": {
      "access_token": "3|abc123xyz456...",
      "refresh_token": "4|def789uvw012...",
      "token_type": "Bearer",
      "access_expires_in": 900,
      "refresh_expires_in": 1209600
    }
  }
}
```

### Error Scenarios

**Kredensial Salah — `401 Unauthorized`**

```json
{
  "success": false,
  "error_code": "INVALID_CREDENTIALS",
  "message": "Email atau password salah."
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
      "field": "email",
      "code": "REQUIRED",
      "message": "Email wajib diisi."
    }
  ]
}
```

---

## 3. Refresh Token

Mendapatkan pasangan token baru menggunakan refresh token yang masih valid. Access token lama akan di-revoke.

| Aspek | Detail |
|-------|--------|
| **Method** | `POST` |
| **Path** | `/api/v1/auth/refresh` |
| **Access** | 🔓 Public (menggunakan refresh token, bukan access token) |

### Request Body

| Field | Tipe | Wajib | Validasi |
|-------|------|-------|----------|
| `refresh_token` | `string` | ✅ | Refresh token yang masih valid |

### Request Example

```json
{
  "refresh_token": "4|def789uvw012..."
}
```

### Success Response

**Status:** `200 OK`

```json
{
  "success": true,
  "message": "Token berhasil diperbarui.",
  "data": {
    "tokens": {
      "access_token": "5|newtoken123...",
      "refresh_token": "6|newrefresh456...",
      "token_type": "Bearer",
      "access_expires_in": 900,
      "refresh_expires_in": 1209600
    }
  }
}
```

### Error Scenarios

**Refresh Token Tidak Valid — `401 Unauthorized`**

```json
{
  "success": false,
  "error_code": "INVALID_REFRESH_TOKEN",
  "message": "Refresh token tidak valid atau sudah expired. Silakan login kembali."
}
```

**Refresh Token Sudah Digunakan (Token Rotation) — `401 Unauthorized`**

```json
{
  "success": false,
  "error_code": "REFRESH_TOKEN_REUSED",
  "message": "Refresh token sudah pernah digunakan. Semua sesi telah di-revoke demi keamanan. Silakan login kembali."
}
```

> **Catatan Keamanan:** Ketika refresh token yang sudah pernah digunakan dipakai ulang (indikasi pencurian token), **semua token milik user tersebut akan di-revoke** sebagai tindakan pencegahan.

---

## 4. Logout

Mencabut (revoke) access token dan refresh token yang sedang digunakan.

| Aspek | Detail |
|-------|--------|
| **Method** | `POST` |
| **Path** | `/api/v1/auth/logout` |
| **Access** | 🔐 Protected |

### Request Headers

| Header | Nilai |
|--------|-------|
| `Authorization` | `Bearer <access_token>` |
| `Accept` | `application/json` |

### Request Body

Tidak ada request body.

### Success Response

**Status:** `200 OK`

```json
{
  "success": true,
  "message": "Logout berhasil. Token telah dicabut.",
  "data": null
}
```

### Error Scenarios

**Token Tidak Valid — `401 Unauthorized`**

```json
{
  "success": false,
  "error_code": "UNAUTHENTICATED",
  "message": "Token tidak valid atau sudah expired. Silakan login kembali."
}
```

---

## 5. Forgot Password

Meminta token pemulihan kata sandi melalui email. Pada fase dev & staging MVP, token reset langsung dikembalikan di payload respons dan dicatat pada application log.

| Aspek | Detail |
|-------|--------|
| **Method** | `POST` |
| **Path** | `/api/v1/auth/forgot-password` |
| **Access** | 🔓 Public |
| **Rate Limit** | 5 req/menit per IP |

### Request Body

| Field | Tipe | Wajib | Validasi |
|-------|------|-------|----------|
| `email` | `string` | ✅ | Format email valid, harus terdaftar |

### Request Example

```json
{
  "email": "sayyid@luniacam.com"
}
```

### Success Response

**Status:** `200 OK`

```json
{
  "success": true,
  "message": "Token reset password berhasil dibuat. Gunakan token ini untuk mereset password.",
  "data": {
    "email": "sayyid@luniacam.com",
    "reset_token": "a1b2c3d4e5f6g7h8i9j0k1l2m3n4o5p6q7r8s9t0u1v2w3x4y5z6...",
    "expires_in": 900
  }
}
```

---

## 6. Reset Password

Mereset kata sandi dengan token yang valid (belum kadaluwarsa 15 menit). Setelah berhasil, semua access token lama dicabut demi keamanan (force re-login).

| Aspek | Detail |
|-------|--------|
| **Method** | `POST` |
| **Path** | `/api/v1/auth/reset-password` |
| **Access** | 🔓 Public |
| **Rate Limit** | 5 req/menit per IP |

### Request Body

| Field | Tipe | Wajib | Validasi |
|-------|------|-------|----------|
| `email` | `string` | ✅ | Email pengguna |
| `token` | `string` | ✅ | Token reset yang valid |
| `password` | `string` | ✅ | Min 8 karakter, huruf + angka |
| `password_confirmation` | `string` | ✅ | Harus sama dengan password |

### Request Example

```json
{
  "email": "sayyid@luniacam.com",
  "token": "a1b2c3d4e5f6g7h8...",
  "password": "NewSecurePassword123",
  "password_confirmation": "NewSecurePassword123"
}
```

### Success Response

**Status:** `200 OK`

```json
{
  "success": true,
  "message": "Password berhasil diperbarui. Silakan login kembali dengan password baru.",
  "data": null
}
```

---

## Token Lifecycle Diagram

```
┌─────────────────────────────────────────────────────────────────┐
│                        TOKEN FLOW                               │
├─────────────────────────────────────────────────────────────────┤
│                                                                 │
│  Register/Login ──► Access Token (15 min) + Refresh Token (14d) │
│                                                                 │
│  Access Token expired?                                          │
│       │                                                         │
│       ├── Ya ──► POST /auth/refresh ──► Token pair baru         │
│       │                                                         │
│       └── Tidak ──► Gunakan access token di header              │
│                                                                 │
│  Refresh Token expired?                                         │
│       │                                                         │
│       └── Ya ──► User harus login ulang                         │
│                                                                 │
│  Logout ──► Revoke access + refresh token                       │
│                                                                 │
└─────────────────────────────────────────────────────────────────┘
```

---

## Database Schema Preview (Auth-related)

```sql
-- Kolom yang disiapkan untuk OAuth di tabel users
auth_provider   VARCHAR(20)   DEFAULT 'email'    -- 'email' | 'google'
provider_id     VARCHAR(255)  NULLABLE            -- ID dari OAuth provider
```

> Kolom `auth_provider` dan `provider_id` saat ini belum digunakan pada fase MVP, tapi sudah disiapkan di skema database agar migrasi ke Google OAuth (via Laravel Socialite) berjalan mulus tanpa perlu alter table.
