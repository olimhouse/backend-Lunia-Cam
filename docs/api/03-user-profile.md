# 👤 User Profile Endpoints

> Semua endpoint profil menggunakan prefix `/api/v1/users`.
> Semua endpoint di halaman ini bersifat **Protected** — wajib menyertakan `Authorization: Bearer <access_token>`.

---

## 1. Get Profile

Mengambil data profil lengkap pengguna yang sedang login.

| Aspek | Detail |
|-------|--------|
| **Method** | `GET` |
| **Path** | `/api/v1/users/me` |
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
  "message": "Profil berhasil diambil.",
  "data": {
    "id": 1,
    "name": "Sayyid Muhammad",
    "username": "sayyid_cam",
    "email": "sayyid@luniacam.com",
    "avatar_url": "https://storage.luniacam.com/avatars/1/avatar_256.webp",
    "bio": "Fotografer amatir yang suka eksperimen filter",
    "profile_theme": "midnight",
    "auth_provider": "email",
    "photos_count": 23,
    "pinned_count": 5,
    "quota_used": 23,
    "quota_limit": 50,
    "created_at": "2026-10-24T08:30:00.000000Z",
    "updated_at": "2026-10-25T12:00:00.000000Z"
  }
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

## 2. Update Profile

Memperbarui data profil pengguna secara parsial. Hanya field yang dikirim yang akan diubah.

| Aspek | Detail |
|-------|--------|
| **Method** | `PATCH` |
| **Path** | `/api/v1/users/me` |
| **Access** | 🔐 Protected |

### Request Headers

| Header | Nilai |
|--------|-------|
| `Authorization` | `Bearer <access_token>` |
| `Content-Type` | `application/json` |
| `Accept` | `application/json` |

### Request Body

Semua field bersifat **opsional** — hanya kirim field yang ingin diubah.

| Field | Tipe | Wajib | Validasi |
|-------|------|-------|----------|
| `name` | `string` | ❌ | Min 2, Max 100 karakter |
| `username` | `string` | ❌ | Min 3, Max 30, alfanumerik + underscore, **unik (case-insensitive)** |
| `bio` | `string\|null` | ❌ | Max 500 karakter. Kirim `null` untuk menghapus bio |
| `profile_theme` | `string` | ❌ | Salah satu dari: `default`, `midnight`, `sunset`, `ocean`, `forest`, `lavender` |

### Request Example — Update bio dan theme

```json
{
  "bio": "Suka foto-foto aesthetic ✨",
  "profile_theme": "sunset"
}
```

### Request Example — Update username

```json
{
  "username": "sayyid_photo"
}
```

### Success Response

**Status:** `200 OK`

```json
{
  "success": true,
  "message": "Profil berhasil diperbarui.",
  "data": {
    "id": 1,
    "name": "Sayyid Muhammad",
    "username": "sayyid_photo",
    "email": "sayyid@luniacam.com",
    "avatar_url": "https://storage.luniacam.com/avatars/1/avatar_256.webp",
    "bio": "Suka foto-foto aesthetic ✨",
    "profile_theme": "sunset",
    "auth_provider": "email",
    "photos_count": 23,
    "pinned_count": 5,
    "quota_used": 23,
    "quota_limit": 50,
    "created_at": "2026-10-24T08:30:00.000000Z",
    "updated_at": "2026-10-26T09:15:00.000000Z"
  }
}
```

### Error Scenarios

**Username Sudah Digunakan — `422 Unprocessable Entity`**

```json
{
  "success": false,
  "error_code": "VALIDATION_ERROR",
  "message": "Data yang dikirim tidak valid.",
  "errors": [
    {
      "field": "username",
      "code": "ALREADY_EXISTS",
      "message": "Username sudah digunakan oleh pengguna lain."
    }
  ]
}
```

**Theme Tidak Valid — `422 Unprocessable Entity`**

```json
{
  "success": false,
  "error_code": "VALIDATION_ERROR",
  "message": "Data yang dikirim tidak valid.",
  "errors": [
    {
      "field": "profile_theme",
      "code": "INVALID_VALUE",
      "message": "Theme harus salah satu dari: default, midnight, sunset, ocean, forest, lavender."
    }
  ]
}
```

---

## 3. Upload Avatar

Mengupload atau mengganti foto profil pengguna. File dikirim langsung via `multipart/form-data` (bukan presigned URL, karena ukurannya kecil).

| Aspek | Detail |
|-------|--------|
| **Method** | `POST` |
| **Path** | `/api/v1/users/me/avatar` |
| **Access** | 🔐 Protected |

### Request Headers

| Header | Nilai |
|--------|-------|
| `Authorization` | `Bearer <access_token>` |
| `Content-Type` | `multipart/form-data` |
| `Accept` | `application/json` |

### Request Body (Form Data)

| Field | Tipe | Wajib | Validasi |
|-------|------|-------|----------|
| `avatar` | `file` | ✅ | Max 2 MB, MIME: `image/jpeg`, `image/png`, `image/webp` |

> **Catatan:** Backend akan otomatis melakukan **crop & resize** ke dimensi 256×256 px dan menyimpan dalam format WebP untuk efisiensi storage.

### Success Response

**Status:** `200 OK`

```json
{
  "success": true,
  "message": "Avatar berhasil diperbarui.",
  "data": {
    "avatar_url": "https://storage.luniacam.com/avatars/1/avatar_256.webp",
    "updated_at": "2026-10-26T09:20:00.000000Z"
  }
}
```

### Error Scenarios

**File Terlalu Besar — `413 Payload Too Large`**

```json
{
  "success": false,
  "error_code": "FILE_TOO_LARGE",
  "message": "Ukuran file avatar maksimal 2 MB."
}
```

**Format File Tidak Didukung — `415 Unsupported Media Type`**

```json
{
  "success": false,
  "error_code": "UNSUPPORTED_FILE_TYPE",
  "message": "Format file tidak didukung. Gunakan JPEG, PNG, atau WebP."
}
```

**Tidak Ada File — `422 Unprocessable Entity`**

```json
{
  "success": false,
  "error_code": "VALIDATION_ERROR",
  "message": "Data yang dikirim tidak valid.",
  "errors": [
    {
      "field": "avatar",
      "code": "REQUIRED",
      "message": "File avatar wajib diunggah."
    }
  ]
}
```

---

## Profile Theme Reference

Daftar `profile_theme` yang tersedia:

| Value | Nama | Deskripsi |
|-------|------|-----------|
| `default` | Default | Tema standar light |
| `midnight` | Midnight | Dark theme gelap elegan |
| `sunset` | Sunset | Gradien warm orange-pink |
| `ocean` | Ocean | Gradien blue-cyan |
| `forest` | Forest | Gradien green natural |
| `lavender` | Lavender | Gradien purple-lilac lembut |

> Tema dapat ditambahkan di versi mendatang tanpa mengubah skema database.
