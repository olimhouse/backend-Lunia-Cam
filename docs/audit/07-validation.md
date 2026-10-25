# 🛡️ 07 - Periksa Validation

> **Audit Item 7:** Periksa arsitektur validasi data request, integritas tipe data, batasan ukuran berkas, validasi MIME, dan inspeksi header biner (magic bytes).  
> **Status Audit:** 🟢 **Design & Validation Rules 100% Complete** | ⏳ **FormRequest Classes Pending**  
> **Spesifikasi Referensi:** [`docs/api/01-overview.md`](file:///e:/BELAJAR/OlimHouse/luniaCam/docs/api/01-overview.md) dan [`docs/api/07-error-reference.md`](file:///e:/BELAJAR/OlimHouse/luniaCam/docs/api/07-error-reference.md)  

---

## 1. Temuan Arsitektur Validasi (Validation Baseline)

Backend Lunia Cam V2 menerapkan validasi berlapis (*multi-tiered defense*) untuk memastikan integritas data sebelum diproses oleh layer domain atau database. Validasi dipisahkan dari controller menggunakan arsitektur **FormRequest DTO** (Data Transfer Object).

### Prinsip Validasi Sistem:
1. **Pemisahan Tanggung Jawab:** Controller tidak memuat logika validasi manual; validasi dieksekusi sebelum request mencapai method controller.
2. **Kesesuaian Format Envelope:** Jika validasi gagal, sistem langsung mengembalikan status `HTTP 422 Unprocessable Entity` dengan error envelope standar tanpa me-render halaman HTML.
3. **Double Verification File:** Berkas gambar divalidasi dua kali:
   * **Fase Permintaan Presigned URL:** Validasi metadata ukuran (`max: 10485760` bytes) dan deklarasi MIME type.
   * **Fase Konfirmasi Unggah:** Validasi integritas biner berkas fisik (*Magic Bytes inspection*) di storage.

---

## 2. Inventarisasi Rules FormRequest per Endpoint

| FormRequest Class | Endpoint Sasaran | Aturan Validasi Utama (Rules) |
|:---|:---|:---|
| `RegisterRequest` | `POST /auth/register` | `name`: `required|string|min:2|max:100`<br>`email`: `required|email|max:150|unique:users,email`<br>`password`: `required|string|min:8|confirmed` |
| `LoginRequest` | `POST /auth/login` | `email`: `required|email`<br>`password`: `required|string` |
| `RequestUploadUrlRequest` | `POST /media/request-upload-url` | `file_name`: `required|string|max:255`<br>`file_size`: `required|integer|min:1024|max:10485760`<br>`mime_type`: `required|in:image/jpeg,image/png,image/webp` |
| `ConfirmUploadRequest` | `POST /media/confirm-upload` | `photo_id`: `required|uuid|exists:photos,id`<br>`frame_id`: `nullable|uuid|exists:assets,id`<br>`effect_id`: `nullable|uuid|exists:assets,id` |
| `UpdateProfileRequest` | `PATCH /users/profile` | `name`: `sometimes|string|min:2|max:100`<br>`avatar_url`: `sometimes|url|max:500`<br>`current_password`: `required_with:password|current_password`<br>`password`: `sometimes|string|min:8|confirmed` |
| `UpdatePhotoRequest` | `PATCH /gallery/photos/{id}` | `is_pinned`: `sometimes|boolean`<br>`title`: `sometimes|nullable|string|max:100` |
| `CustomAssetUploadRequest` | `POST /assets/custom` | `name`: `required|string|max:100`<br>`type`: `required|in:frame,sticker`<br>`file`: `required|file|mimes:png,svg|max:2048` |

---

## 3. Validasi Keamanan Berkas & Magic Bytes Inspection

Untuk mencegah eksploitasi unggahan file berbahaya (*malicious file upload* seperti file executable atau script PHP yang diganti ekstensinya menjadi `.jpg`), verifikasi dilakukan secara mendalam pada level signature biner (*Magic Bytes*):

```php
// Contoh implementasi Magic Bytes Validator di MediaConfirmService
$stream = Storage::disk('r2')->readStream($photoPath);
$header = fread($stream, 12);
fclose($stream);

$isJpg  = str_starts_with($header, "\xFF\xD8\xFF");
$isPng  = str_starts_with($header, "\x89\x50\x4E\x47\x0D\x0A\x1A\x0A");
$isWebp = str_starts_with($header, "RIFF") && substr($header, 8, 4) === "WEBP";

if (!$isJpg && !$isPng && !$isWebp) {
    throw new InvalidFileSignatureException("Berkas bukan gambar yang valid (Magic bytes mismatch).");
}
```

---

## 4. Format Respons Validasi Gagal (Envelope HTTP 422)

```json
{
  "success": false,
  "message": "Validasi input gagal.",
  "error_code": "VALIDATION_ERROR",
  "errors": [
    {
      "field": "file_size",
      "message": "Ukuran file tidak boleh melampaui 10 MB."
    },
    {
      "field": "mime_type",
      "message": "Tipe file yang didukung hanya image/jpeg, image/png, dan image/webp."
    }
  ]
}
```

---

## 5. Pemeriksaan Faktual Repositori Saat Ini

| Komponen Validasi | Keberadaan di Repo Fisik | Keterangan Faktual |
|:---|:---:|:---|
| **Definisi Schema Request & Response** | Ada ([`openapi.yaml`](file:///e:/BELAJAR/OlimHouse/luniaCam/docs/api/openapi.yaml)) | 100% lengkap dengan tipe data dan constraints. |
| **Katalog Error Reference** | Ada ([`docs/api/07-error-reference.md`](file:///e:/BELAJAR/OlimHouse/luniaCam/docs/api/07-error-reference.md)) | Berisi kode error `VALIDATION_ERROR` dan resolusinya. |
| **Folder `app/Http/Requests/`** | Belum ada | Menunggu implementasi framework di Milestone 2. |
| **Custom Validation Rules** | Belum ada | Menunggu penulisan rule `ValidMagicBytes` di Milestone 2. |

---

## 6. Gap Analysis & Kriteria Penerimaan

- [ ] **Base FormRequest:** Menimpa method `failedValidation()` pada base FormRequest agar otomatis memformat response ke struktur envelope standar (`success: false, error_code: 'VALIDATION_ERROR'`).
- [ ] **File Signature Rule:** Membuat custom rule `App\Rules\ValidImageSignature` untuk validasi magic bytes.
- [ ] **Sanitasi String:** Menerapkan middleware pembersihan whitespace (`TrimStrings`) dan konversi empty string ke null (`ConvertEmptyStringsToNull`).

---

> ➡️ **Lanjut ke Modul Audit Berikutnya:** [08 - Security Middleware](./08-security-middleware.md)
