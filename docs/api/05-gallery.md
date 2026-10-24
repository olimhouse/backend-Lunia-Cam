# 🖼️ User Gallery Endpoints

> Semua endpoint gallery menggunakan prefix `/api/v1/gallery`.
> Semua endpoint di halaman ini bersifat **Protected** — wajib menyertakan `Authorization: Bearer <access_token>`.

---

## 1. List Gallery

Mengambil daftar foto milik pengguna yang sedang login, dengan pagination.

| Aspek | Detail |
|-------|--------|
| **Method** | `GET` |
| **Path** | `/api/v1/gallery` |
| **Access** | 🔐 Protected |

### Query Parameters

| Parameter | Tipe | Wajib | Default | Validasi |
|-----------|------|-------|---------|----------|
| `page` | `integer` | ❌ | `1` | Min 1 |
| `per_page` | `integer` | ❌ | `15` | Min 1, Max 50 |
| `sort` | `string` | ❌ | `newest` | Salah satu: `newest`, `oldest` |
| `pinned_only` | `boolean` | ❌ | `false` | `true` untuk filter hanya foto yang di-pin |

### Request Example

```
GET /api/v1/gallery?page=1&per_page=12&sort=newest
Authorization: Bearer <access_token>
```

### Success Response

**Status:** `200 OK`

```json
{
  "success": true,
  "message": "Gallery berhasil diambil.",
  "data": [
    {
      "id": "ph_a1b2c3d4e5f6",
      "thumbnail_url": "https://storage.luniacam.com/photos/1/thumb/ph_a1b2c3d4e5f6_300.webp",
      "final_image_url": "https://storage.luniacam.com/photos/1/final/ph_a1b2c3d4e5f6.webp",
      "caption": "Sunset vibes di pantai 🌅",
      "aspect_ratio": "4:3",
      "is_pinned": true,
      "effects_count": 2,
      "has_frame": true,
      "ttl": {
        "final_expires_at": "2026-11-07T14:30:00.000000Z",
        "final_remaining_seconds": 1123200,
        "is_expiring_soon": false
      },
      "created_at": "2026-10-24T14:30:00.000000Z"
    },
    {
      "id": "ph_g7h8i9j0k1l2",
      "thumbnail_url": "https://storage.luniacam.com/photos/1/thumb/ph_g7h8i9j0k1l2_300.webp",
      "final_image_url": "https://storage.luniacam.com/photos/1/final/ph_g7h8i9j0k1l2.webp",
      "caption": null,
      "aspect_ratio": "16:9",
      "is_pinned": false,
      "effects_count": 1,
      "has_frame": false,
      "ttl": {
        "final_expires_at": "2026-11-05T10:00:00.000000Z",
        "final_remaining_seconds": 864000,
        "is_expiring_soon": false
      },
      "created_at": "2026-10-22T10:00:00.000000Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 12,
    "total": 23,
    "last_page": 2,
    "from": 1,
    "to": 12
  }
}
```

> **Catatan:**
> - `is_expiring_soon` bernilai `true` jika `final_remaining_seconds` < 86400 (kurang dari 24 jam). Frontend bisa menampilkan badge peringatan.
> - List view menggunakan `thumbnail_url` untuk efisiensi loading. `final_image_url` digunakan saat user membuka detail.
> - Foto yang sudah di-pin (`is_pinned: true`) tidak memiliki TTL aktif — field `final_expires_at` tetap ditampilkan sebagai referensi waktu asli, tapi tidak akan di-cleanup.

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

## 2. Photo Detail

Mengambil detail lengkap satu foto beserta metadata asset dan status TTL.

| Aspek | Detail |
|-------|--------|
| **Method** | `GET` |
| **Path** | `/api/v1/gallery/{photo_id}` |
| **Access** | 🔐 Protected |

### URL Parameters

| Parameter | Tipe | Wajib | Validasi |
|-----------|------|-------|----------|
| `photo_id` | `string` | ✅ | ID foto yang valid, milik user yang sedang login |

### Request Example

```
GET /api/v1/gallery/ph_a1b2c3d4e5f6
Authorization: Bearer <access_token>
```

### Success Response

**Status:** `200 OK`

```json
{
  "success": true,
  "message": "Detail foto berhasil diambil.",
  "data": {
    "id": "ph_a1b2c3d4e5f6",
    "raw_image_url": "https://storage.luniacam.com/photos/1/raw/ph_a1b2c3d4e5f6.jpg",
    "final_image_url": "https://storage.luniacam.com/photos/1/final/ph_a1b2c3d4e5f6.webp",
    "thumbnail_url": "https://storage.luniacam.com/photos/1/thumb/ph_a1b2c3d4e5f6_300.webp",
    "caption": "Sunset vibes di pantai 🌅",
    "aspect_ratio": "4:3",
    "is_pinned": true,
    "effects": [
      {
        "id": 3,
        "name": "Vintage Film",
        "slug": "vintage-film",
        "type": "filter",
        "thumbnail_url": "https://storage.luniacam.com/assets/effects/vintage-film_thumb.webp"
      },
      {
        "id": 7,
        "name": "Warm Glow",
        "slug": "warm-glow",
        "type": "filter",
        "thumbnail_url": "https://storage.luniacam.com/assets/effects/warm-glow_thumb.webp"
      }
    ],
    "frame": {
      "id": 12,
      "name": "Classic Polaroid",
      "slug": "classic-polaroid",
      "thumbnail_url": "https://storage.luniacam.com/assets/frames/classic-polaroid_thumb.webp"
    },
    "file_info": {
      "raw_size": 4521984,
      "raw_mime": "image/jpeg",
      "final_size": 3145728,
      "final_mime": "image/webp"
    },
    "ttl": {
      "raw_expires_at": "2026-10-31T14:30:00.000000Z",
      "raw_remaining_seconds": 518400,
      "raw_is_available": true,
      "final_expires_at": "2026-11-07T14:30:00.000000Z",
      "final_remaining_seconds": 1123200,
      "is_expiring_soon": false
    },
    "created_at": "2026-10-24T14:30:00.000000Z",
    "updated_at": "2026-10-24T14:30:00.000000Z"
  }
}
```

> **Catatan:**
> - `raw_is_available` bernilai `false` jika raw image sudah dihapus oleh TTL cleanup. `raw_image_url` akan bernilai `null` dalam kasus ini.
> - Foto yang di-pin tetap menampilkan TTL timestamp asli, tapi cleanup scheduler tidak menghapusnya.

### Error Scenarios

**Foto Tidak Ditemukan — `404 Not Found`**

```json
{
  "success": false,
  "error_code": "PHOTO_NOT_FOUND",
  "message": "Foto tidak ditemukan."
}
```

**Bukan Pemilik Foto — `403 Forbidden`**

```json
{
  "success": false,
  "error_code": "FORBIDDEN",
  "message": "Anda tidak memiliki akses ke foto ini."
}
```

---

## 3. Pin/Unpin Photo

Mengubah status pin foto. Foto yang di-pin **tidak akan dihapus** oleh auto-cleanup TTL.

| Aspek | Detail |
|-------|--------|
| **Method** | `PATCH` |
| **Path** | `/api/v1/gallery/{photo_id}/pin` |
| **Access** | 🔐 Protected |

### URL Parameters

| Parameter | Tipe | Wajib |
|-----------|------|-------|
| `photo_id` | `string` | ✅ |

### Request Body

| Field | Tipe | Wajib | Validasi |
|-------|------|-------|----------|
| `is_pinned` | `boolean` | ✅ | `true` untuk pin, `false` untuk unpin |

### Request Example — Pin Foto

```json
{
  "is_pinned": true
}
```

### Success Response — Pin

**Status:** `200 OK`

```json
{
  "success": true,
  "message": "Foto berhasil di-pin. Foto ini tidak akan dihapus otomatis.",
  "data": {
    "id": "ph_a1b2c3d4e5f6",
    "is_pinned": true,
    "pinned_at": "2026-10-25T09:00:00.000000Z"
  }
}
```

### Success Response — Unpin

**Status:** `200 OK`

```json
{
  "success": true,
  "message": "Pin foto dicabut. Foto akan mengikuti jadwal auto-cleanup kembali.",
  "data": {
    "id": "ph_a1b2c3d4e5f6",
    "is_pinned": false,
    "pinned_at": null,
    "ttl": {
      "raw_expires_at": "2026-10-31T14:30:00.000000Z",
      "final_expires_at": "2026-11-07T14:30:00.000000Z"
    }
  }
}
```

### Error Scenarios

**Foto Tidak Ditemukan — `404 Not Found`**

```json
{
  "success": false,
  "error_code": "PHOTO_NOT_FOUND",
  "message": "Foto tidak ditemukan."
}
```

---

## 4. Delete Photo

Menghapus foto secara **soft delete**. Foto yang sudah di-soft-delete akan dihapus permanen (hard delete) oleh background worker setelah 7 hari.

| Aspek | Detail |
|-------|--------|
| **Method** | `DELETE` |
| **Path** | `/api/v1/gallery/{photo_id}` |
| **Access** | 🔐 Protected |

### URL Parameters

| Parameter | Tipe | Wajib |
|-----------|------|-------|
| `photo_id` | `string` | ✅ |

### Request Body

Tidak ada request body.

### Success Response

**Status:** `200 OK`

```json
{
  "success": true,
  "message": "Foto berhasil dihapus.",
  "data": {
    "id": "ph_a1b2c3d4e5f6",
    "deleted_at": "2026-10-25T10:00:00.000000Z",
    "hard_delete_at": "2026-11-01T10:00:00.000000Z",
    "quota_used": 22,
    "quota_limit": 50
  }
}
```

> **Catatan:** Response menyertakan `quota_used` yang sudah diupdate agar frontend bisa langsung memperbarui UI kuota tanpa request tambahan.

### Error Scenarios

**Foto Tidak Ditemukan — `404 Not Found`**

```json
{
  "success": false,
  "error_code": "PHOTO_NOT_FOUND",
  "message": "Foto tidak ditemukan."
}
```

**Bukan Pemilik Foto — `403 Forbidden`**

```json
{
  "success": false,
  "error_code": "FORBIDDEN",
  "message": "Anda tidak memiliki akses untuk menghapus foto ini."
}
```

---

## 5. Download Photo

Mendapatkan **temporary download URL** untuk mengunduh foto final (atau raw, jika masih tersedia). URL bersifat sementara dan expired dalam **5 menit**.

| Aspek | Detail |
|-------|--------|
| **Method** | `GET` |
| **Path** | `/api/v1/gallery/{photo_id}/download` |
| **Access** | 🔐 Protected |

### URL Parameters

| Parameter | Tipe | Wajib |
|-----------|------|-------|
| `photo_id` | `string` | ✅ |

### Query Parameters

| Parameter | Tipe | Wajib | Default | Validasi |
|-----------|------|-------|---------|----------|
| `type` | `string` | ❌ | `final` | Salah satu: `raw`, `final` |

### Request Example

```
GET /api/v1/gallery/ph_a1b2c3d4e5f6/download?type=final
Authorization: Bearer <access_token>
```

### Success Response

**Status:** `200 OK`

```json
{
  "success": true,
  "message": "Download URL berhasil dibuat. URL berlaku selama 5 menit.",
  "data": {
    "download_url": "https://storage.luniacam.com/photos/1/final/ph_a1b2c3d4e5f6.webp?X-Amz-Signature=xyz789...&X-Amz-Expires=300",
    "filename": "lunia_cam_ph_a1b2c3d4e5f6.webp",
    "mime_type": "image/webp",
    "size": 3145728,
    "expires_at": "2026-10-25T10:05:00.000000Z"
  }
}
```

### Error Scenarios

**Raw Image Sudah Expired — `410 Gone`**

```json
{
  "success": false,
  "error_code": "RAW_IMAGE_EXPIRED",
  "message": "Foto mentah (raw) sudah dihapus setelah melewati masa retensi 7 hari. Hanya foto final yang tersedia."
}
```

---

## 6. Share Photo

Membuat **shareable public link** yang bisa diakses tanpa login. Link bersifat temporary dan expired dalam **24 jam**. Cocok untuk sharing ke Instagram, WhatsApp, dan social media lainnya.

| Aspek | Detail |
|-------|--------|
| **Method** | `GET` |
| **Path** | `/api/v1/gallery/{photo_id}/share` |
| **Access** | 🔐 Protected |

### URL Parameters

| Parameter | Tipe | Wajib |
|-----------|------|-------|
| `photo_id` | `string` | ✅ |

### Request Example

```
GET /api/v1/gallery/ph_a1b2c3d4e5f6/share
Authorization: Bearer <access_token>
```

### Success Response

**Status:** `200 OK`

```json
{
  "success": true,
  "message": "Share link berhasil dibuat. Link berlaku selama 24 jam.",
  "data": {
    "share_url": "https://luniacam.com/s/abc123def456",
    "direct_image_url": "https://storage.luniacam.com/shared/ph_a1b2c3d4e5f6.webp?token=sharetoken789&expires=1730000000",
    "instagram_deep_link": "instagram://library?AssetPath=https://storage.luniacam.com/shared/ph_a1b2c3d4e5f6.webp?token=sharetoken789",
    "expires_at": "2026-10-26T10:00:00.000000Z",
    "open_graph": {
      "title": "Foto oleh sayyid_cam — Lunia Cam",
      "description": "Sunset vibes di pantai 🌅",
      "image": "https://storage.luniacam.com/shared/ph_a1b2c3d4e5f6.webp?token=sharetoken789"
    }
  }
}
```

> **Penjelasan field:**
> - `share_url` — Link public yang bisa di-copy paste. Menampilkan halaman web dengan foto dan branding Lunia Cam.
> - `direct_image_url` — URL langsung ke gambar, bisa dipakai untuk embed.
> - `instagram_deep_link` — Deep link untuk membuka Instagram dan memuat gambar. Behavior tergantung perangkat.
> - `open_graph` — Metadata untuk preview link di social media (WhatsApp, Telegram, Twitter, dll).

### Error Scenarios

**Foto Tidak Ditemukan — `404 Not Found`**

```json
{
  "success": false,
  "error_code": "PHOTO_NOT_FOUND",
  "message": "Foto tidak ditemukan."
}
```
