# 🛣️ 02 - Periksa Struktur API

> **Audit Item 2:** Periksa konsistensi struktur API, standar RESTful, konvensi URL, response envelope, dan kesiapan rute.  
> **Status Audit:** 🟢 **Design & Contract 100% Complete** | ⏳ **Physical Route Files Pending**  
> **Spesifikasi Referensi:** [`docs/api/`](file:///e:/BELAJAR/OlimHouse/luniaCam/docs/api/) dan [`docs/api/openapi.yaml`](file:///e:/BELAJAR/OlimHouse/luniaCam/docs/api/openapi.yaml)  

---

## 1. Temuan Spesifikasi API (Contract Baseline)

Pada Milestone 1, seluruh rancangan antarmuka API telah didefinisikan secara komprehensif dalam spesifikasi formal **OpenAPI 3.0.3** sebanyak **19 Endpoint** yang terbagi dalam 5 domain fungsional:

### Inventarisasi 19 Endpoints Terdaftar:

```mermaid
graph TD
    API["Lunia Cam V2 API (/api/v1)"]
    
    API --> Auth["1. Authentication (5)"]
    Auth --> A1["POST /auth/register"]
    Auth --> A2["POST /auth/login"]
    Auth --> A3["POST /auth/refresh"]
    Auth --> A4["POST /auth/logout"]
    Auth --> A5["GET /auth/me"]
    
    API --> User["2. User Profile (2)"]
    User --> U1["GET /users/profile"]
    User --> U2["PATCH /users/profile"]
    
    API --> Upload["3. Media Upload Pipeline (3)"]
    Upload --> UP1["POST /media/request-upload-url"]
    Upload --> UP2["POST /media/confirm-upload"]
    Upload --> UP3["GET /media/{id}/status"]
    
    API --> Gallery["4. User Gallery (5)"]
    Gallery --> G1["GET /gallery/photos"]
    Gallery --> G2["GET /gallery/photos/{id}"]
    Gallery --> G3["PATCH /gallery/photos/{id}"]
    Gallery --> G4["DELETE /gallery/photos/{id}"]
    Gallery --> G5["POST /gallery/photos/{id}/share"]
    
    API --> Assets["5. Assets Catalog (4)"]
    Assets --> AS1["GET /assets/frames"]
    Assets --> AS2["GET /assets/effects"]
    Assets --> AS3["GET /assets/{id}"]
    Assets --> AS4["POST /assets/custom"]
```

---

## 2. Standard Response Envelope & HTTP Status Codes

Seluruh response dari backend Lunia Cam V2 telah distandardisasi menggunakan struktur **Envelope Pattern** yang konsisten, memudahkan parsing pada klien frontend (V1 EffectCam & V2).

### Format Response Sukses:
```json
{
  "success": true,
  "message": "Resource retrieved successfully.",
  "data": { ... }
}
```

### Format Response Gagal / Error:
```json
{
  "success": false,
  "message": "Validation failed.",
  "error_code": "VALIDATION_ERROR",
  "errors": [
    { "field": "email", "message": "The email has already been taken." }
  ]
}
```

### Pemetaan HTTP Status Codes:
- `200 OK`: Request sukses untuk operasi `GET` dan `PATCH`/`PUT`.
- `201 Created`: Pembuatan resource baru sukses (`POST /auth/register`, `POST /media/request-upload-url`).
- `204 No Content`: Operasi berhasil tanpa mengembalikan body (`POST /auth/logout`).
- `400 Bad Request`: Payload rusak atau operasi tidak valid.
- `401 Unauthorized`: Token kedaluwarsa atau kredensial salah.
- `403 Forbidden`: Akses ditolak (kuota habis atau foto milik user lain).
- `404 Not Found`: Endpoint atau ID resource tidak ditemukan.
- `413 Payload Too Large`: Ukuran berkas melampaui batas 10 MB.
- `422 Unprocessable Entity`: Validasi input request gagal.
- `429 Too Many Requests`: Rate limit terlampaui.
- `500 Internal Server Error`: Kesalahan internal server yang tidak tertangani.

---

## 3. Pemeriksaan Faktual Repositori Saat Ini

| Elemen Struktur API | Keberadaan di Repo Fisik | Keterangan Faktual |
|:---|:---:|:---|
| **Spesifikasi OpenAPI 3.0.3** | Ada ([`openapi.yaml`](file:///e:/BELAJAR/OlimHouse/luniaCam/docs/api/openapi.yaml)) | Valid, 19 endpoint terdokumentasi lengkap dengan JSON schema. |
| **Dokumentasi Modular API** | Ada ([`docs/api/`](file:///e:/BELAJAR/OlimHouse/luniaCam/docs/api/)) | Terbagi dalam 7 berkas modular berbahasa Indonesia & teknis. |
| **Berkas `routes/api.php`** | Belum ada | Menunggu implementasi framework Laravel di Milestone 2. |
| **Direktori Controllers** | Belum ada | Menunggu inisialisasi arsitektur controller API di Milestone 2. |
| **Response Resource / Transformers** | Belum ada | Menunggu implementasi `JsonResource` di Milestone 2. |

---

## 4. Rencana Struktur Direktori Controller (Target Milestone 2)

Ketika framework di-scaffold pada Milestone 2, struktur direktori controller akan diatur secara modular dan terisolasi per domain versi (`Api/V1`):

```text
app/Http/Controllers/Api/V1/
├── AuthController.php            # register, login, refresh, logout, me
├── UserProfileController.php     # show, update
├── MediaUploadController.php     # requestUploadUrl, confirmUpload, status
├── GalleryController.php         # index, show, update (pin/rename), destroy, share
└── AssetCatalogController.php    # frames, effects, show, uploadCustom
```

---

## 5. Gap Analysis & Kriteria Penerimaan

- [ ] **Implementasi Routing:** Membuat rute API di `routes/api.php` dengan prefix grup `/v1/` yang memetakan ke-19 endpoint persis sesuai dengan [`openapi.yaml`](file:///e:/BELAJAR/OlimHouse/luniaCam/docs/api/openapi.yaml).
- [ ] **Standard Response Trait:** Membuat reusable trait `ApiResponseTrait` untuk menghasilkan format envelope JSON secara otomatis pada seluruh controller.
- [ ] **Automated Route Testing:** Menyiapkan unit/feature test untuk memverifikasi bahwa seluruh rute mengembalikan status code dan struktur JSON yang valid.

---

> ➡️ **Lanjut ke Modul Audit Berikutnya:** [03 - Database](./03-database.md)
