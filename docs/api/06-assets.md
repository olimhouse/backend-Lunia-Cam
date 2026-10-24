# 🎨 Assets Catalog Endpoints

> Endpoint untuk mengambil daftar effects, frames, dan limited-time assets.
> Endpoint **GET** bersifat Public (bisa diakses guest user untuk preview di kamera).
> Endpoint **POST** (upload custom) bersifat Protected.

---

## 1. List Effects

Mengambil daftar seluruh effect/filter kamera yang aktif. Termasuk preset (dari admin) dan custom (milik user, jika login).

| Aspek | Detail |
|-------|--------|
| **Method** | `GET` |
| **Path** | `/api/v1/assets/effects` |
| **Access** | 🔓 Public |

### Query Parameters

| Parameter | Tipe | Wajib | Default | Validasi |
|-----------|------|-------|---------|----------|
| `type` | `string` | ❌ | `all` | Salah satu: `all`, `filter`, `overlay`, `sticker` |
| `category` | `string` | ❌ | — | Filter berdasarkan kategori (contoh: `vintage`, `modern`, `fun`) |
| `include_custom` | `boolean` | ❌ | `false` | `true` untuk menyertakan custom effects milik user (butuh auth) |
| `page` | `integer` | ❌ | `1` | Min 1 |
| `per_page` | `integer` | ❌ | `30` | Min 1, Max 100 |

### Request Example

```
GET /api/v1/assets/effects?type=filter&per_page=20
Accept: application/json
```

### Success Response

**Status:** `200 OK`

```json
{
  "success": true,
  "message": "Daftar effects berhasil diambil.",
  "data": [
    {
      "id": 1,
      "name": "Natural Bright",
      "slug": "natural-bright",
      "type": "filter",
      "category": "modern",
      "description": "Mencerahkan foto dengan tone natural",
      "thumbnail_url": "https://storage.luniacam.com/assets/effects/natural-bright_thumb.webp",
      "preview_url": "https://storage.luniacam.com/assets/effects/natural-bright_preview.webp",
      "is_premium": false,
      "is_custom": false,
      "is_limited_time": false,
      "created_at": "2026-10-01T00:00:00.000000Z"
    },
    {
      "id": 3,
      "name": "Vintage Film",
      "slug": "vintage-film",
      "type": "filter",
      "category": "vintage",
      "description": "Efek film analog klasik dengan grain dan warm tone",
      "thumbnail_url": "https://storage.luniacam.com/assets/effects/vintage-film_thumb.webp",
      "preview_url": "https://storage.luniacam.com/assets/effects/vintage-film_preview.webp",
      "is_premium": false,
      "is_custom": false,
      "is_limited_time": true,
      "limited_time_info": {
        "starts_at": "2026-10-20T00:00:00.000000Z",
        "ends_at": "2026-11-20T00:00:00.000000Z",
        "countdown_seconds": 2332800
      },
      "created_at": "2026-10-01T00:00:00.000000Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 20,
    "total": 45,
    "last_page": 3,
    "from": 1,
    "to": 20
  }
}
```

> **Catatan:**
> - `is_limited_time: true` artinya effect ini hanya tersedia dalam jangka waktu tertentu. Field `limited_time_info` hanya muncul jika `is_limited_time` bernilai `true`.
> - `countdown_seconds` menghitung detik tersisa hingga asset expired — frontend bisa tampilkan countdown timer.
> - `is_custom: true` hanya muncul jika `include_custom=true` dan user terautentikasi.

---

## 2. List Frames

Mengambil daftar seluruh frame kamera yang aktif.

| Aspek | Detail |
|-------|--------|
| **Method** | `GET` |
| **Path** | `/api/v1/assets/frames` |
| **Access** | 🔓 Public |

### Query Parameters

| Parameter | Tipe | Wajib | Default | Validasi |
|-----------|------|-------|---------|----------|
| `category` | `string` | ❌ | — | Filter berdasarkan kategori (contoh: `polaroid`, `cinema`, `social`, `seasonal`) |
| `include_custom` | `boolean` | ❌ | `false` | `true` untuk menyertakan custom frames milik user (butuh auth) |
| `page` | `integer` | ❌ | `1` | Min 1 |
| `per_page` | `integer` | ❌ | `30` | Min 1, Max 100 |

### Request Example

```
GET /api/v1/assets/frames?category=polaroid
Accept: application/json
```

### Success Response

**Status:** `200 OK`

```json
{
  "success": true,
  "message": "Daftar frames berhasil diambil.",
  "data": [
    {
      "id": 12,
      "name": "Classic Polaroid",
      "slug": "classic-polaroid",
      "category": "polaroid",
      "description": "Frame polaroid klasik dengan border putih",
      "thumbnail_url": "https://storage.luniacam.com/assets/frames/classic-polaroid_thumb.webp",
      "preview_url": "https://storage.luniacam.com/assets/frames/classic-polaroid_preview.webp",
      "is_premium": false,
      "is_custom": false,
      "is_limited_time": false,
      "supported_ratios": ["4:3", "1:1"],
      "created_at": "2026-10-01T00:00:00.000000Z"
    },
    {
      "id": 15,
      "name": "Cinema Widescreen",
      "slug": "cinema-widescreen",
      "category": "cinema",
      "description": "Frame sinematik dengan letterbox hitam",
      "thumbnail_url": "https://storage.luniacam.com/assets/frames/cinema-widescreen_thumb.webp",
      "preview_url": "https://storage.luniacam.com/assets/frames/cinema-widescreen_preview.webp",
      "is_premium": false,
      "is_custom": false,
      "is_limited_time": false,
      "supported_ratios": ["16:9"],
      "created_at": "2026-10-01T00:00:00.000000Z"
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 30,
    "total": 18,
    "last_page": 1,
    "from": 1,
    "to": 18
  }
}
```

> **Catatan:** `supported_ratios` menginformasikan aspect ratio mana yang kompatibel dengan frame ini. Frontend bisa menyembunyikan frame yang tidak cocok dengan aspect ratio yang sedang dipilih pengguna.

---

## 3. Limited-Time Assets

Mengambil daftar seluruh asset (effect & frame) yang bersifat **seasonal/limited-time** dan sedang aktif saat ini.

| Aspek | Detail |
|-------|--------|
| **Method** | `GET` |
| **Path** | `/api/v1/assets/limited-time` |
| **Access** | 🔓 Public |

### Query Parameters

| Parameter | Tipe | Wajib | Default | Validasi |
|-----------|------|-------|---------|----------|
| `asset_type` | `string` | ❌ | `all` | Salah satu: `all`, `effect`, `frame` |

### Request Example

```
GET /api/v1/assets/limited-time?asset_type=all
Accept: application/json
```

### Success Response

**Status:** `200 OK`

```json
{
  "success": true,
  "message": "Daftar limited-time assets berhasil diambil.",
  "data": [
    {
      "id": 1,
      "asset_type": "effect",
      "asset": {
        "id": 3,
        "name": "Vintage Film",
        "slug": "vintage-film",
        "type": "filter",
        "thumbnail_url": "https://storage.luniacam.com/assets/effects/vintage-film_thumb.webp",
        "preview_url": "https://storage.luniacam.com/assets/effects/vintage-film_preview.webp"
      },
      "starts_at": "2026-10-20T00:00:00.000000Z",
      "ends_at": "2026-11-20T00:00:00.000000Z",
      "countdown_seconds": 2332800,
      "is_active": true,
      "label": "🍂 Autumn Collection"
    },
    {
      "id": 2,
      "asset_type": "frame",
      "asset": {
        "id": 20,
        "name": "Halloween Spooky",
        "slug": "halloween-spooky",
        "category": "seasonal",
        "thumbnail_url": "https://storage.luniacam.com/assets/frames/halloween-spooky_thumb.webp",
        "preview_url": "https://storage.luniacam.com/assets/frames/halloween-spooky_preview.webp"
      },
      "starts_at": "2026-10-15T00:00:00.000000Z",
      "ends_at": "2026-11-01T00:00:00.000000Z",
      "countdown_seconds": 604800,
      "is_active": true,
      "label": "🎃 Halloween Special"
    }
  ]
}
```

> **Catatan:**
> - Hanya menampilkan asset yang **sedang aktif** (`starts_at <= now <= ends_at`).
> - `countdown_seconds` dihitung dari waktu request hingga `ends_at`.
> - `label` bersifat opsional — digunakan admin untuk memberi nama koleksi musiman.
> - Response **tidak menggunakan pagination** karena limited-time assets diharapkan berjumlah sedikit (< 20 aktif secara bersamaan).

---

## 4. Upload Custom Asset

Mengupload custom effect atau frame milik user sendiri. Asset custom langsung aktif dan hanya bisa digunakan oleh user yang mengupload.

| Aspek | Detail |
|-------|--------|
| **Method** | `POST` |
| **Path** | `/api/v1/assets/custom` |
| **Access** | 🔐 Protected |
| **Content-Type** | `multipart/form-data` |

### Request Headers

| Header | Nilai |
|--------|-------|
| `Authorization` | `Bearer <access_token>` |
| `Content-Type` | `multipart/form-data` |
| `Accept` | `application/json` |

### Request Body (Form Data)

| Field | Tipe | Wajib | Validasi |
|-------|------|-------|----------|
| `name` | `string` | ✅ | Min 2, Max 50 karakter |
| `asset_type` | `string` | ✅ | Salah satu: `effect`, `frame` |
| `type` | `string` | ❌ | Hanya untuk effect. Salah satu: `filter`, `overlay`, `sticker`. Default: `overlay` |
| `category` | `string` | ❌ | Max 30 karakter. Untuk organisasi personal |
| `file` | `file` | ✅ | Max 5 MB, MIME: `image/png`, `image/webp` (harus support transparency) |
| `supported_ratios` | `string` | ❌ | Hanya untuk frame. Comma-separated: `"4:3,1:1,16:9"`. Default: semua ratio |

### Request Example (Form Data)

```
POST /api/v1/assets/custom
Authorization: Bearer <access_token>
Content-Type: multipart/form-data

name: My Custom Sparkle
asset_type: effect
type: overlay
file: [binary file - sparkle_overlay.png]
```

### Success Response

**Status:** `201 Created`

```json
{
  "success": true,
  "message": "Custom effect berhasil diupload.",
  "data": {
    "id": 101,
    "name": "My Custom Sparkle",
    "slug": "my-custom-sparkle-u1",
    "asset_type": "effect",
    "type": "overlay",
    "category": null,
    "thumbnail_url": "https://storage.luniacam.com/custom/1/effects/my-custom-sparkle_thumb.webp",
    "file_url": "https://storage.luniacam.com/custom/1/effects/my-custom-sparkle.png",
    "is_custom": true,
    "owner_id": 1,
    "file_info": {
      "size": 1048576,
      "mime_type": "image/png"
    },
    "created_at": "2026-10-25T11:00:00.000000Z"
  }
}
```

### Error Scenarios

**File Terlalu Besar — `413 Payload Too Large`**

```json
{
  "success": false,
  "error_code": "FILE_TOO_LARGE",
  "message": "Ukuran file custom asset maksimal 5 MB."
}
```

**Format Tidak Didukung — `415 Unsupported Media Type`**

```json
{
  "success": false,
  "error_code": "UNSUPPORTED_FILE_TYPE",
  "message": "Custom asset harus berformat PNG atau WebP (dengan dukungan transparency)."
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
      "field": "name",
      "code": "REQUIRED",
      "message": "Nama asset wajib diisi."
    },
    {
      "field": "asset_type",
      "code": "INVALID_VALUE",
      "message": "Asset type harus salah satu dari: effect, frame."
    }
  ]
}
```

---

## Asset Visibility Rules

```
┌──────────────────────────────────────────────────────────────┐
│                    ASSET VISIBILITY                          │
├──────────────────────────────────────────────────────────────┤
│                                                              │
│  Preset (Admin-created):                                     │
│  └── Visible ke SEMUA user (termasuk guest)                  │
│                                                              │
│  Custom (User-uploaded):                                     │
│  └── Visible HANYA ke user yang mengupload                   │
│                                                              │
│  Limited-Time:                                               │
│  ├── Visible ke SEMUA user selama time window aktif           │
│  └── Otomatis hidden setelah ends_at                         │
│                                                              │
│  Premium (future):                                           │
│  └── Visible ke semua, usable oleh premium users saja        │
│                                                              │
└──────────────────────────────────────────────────────────────┘
```
