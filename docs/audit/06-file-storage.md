# 📦 06 - Periksa File Storage

> **Audit Item 6:** Periksa arsitektur penyimpanan file, driver storage (Local vs Cloudflare R2 / S3), alur Two-Phase Presigned Upload, dan proses pembuatan thumbnail otomatis.  
> **Status Audit:** 🟢 **Pipeline Architecture 100% Complete** | ⏳ **Flysystem & S3 Driver Pending**  
> **Spesifikasi Referensi:** [`docs/api/04-media-upload.md`](file:///e:/BELAJAR/OlimHouse/luniaCam/docs/api/04-media-upload.md)  

---

## 1. Temuan Arsitektur File Storage (Storage Baseline)

Sebagai aplikasi kamera interaktif dengan volume unggahan gambar yang tinggi, Lunia Cam V2 mengadopsi arsitektur **Two-Phase Presigned Direct Upload** untuk menghindari beban *bandwidth* dan konsumsi memori PHP-FPM pada server backend.

### Strategi Dual-Driver Storage:
1. **Lingkungan Development (Lokal):**
   * Driver: `local` / `public` (`storage/app/public` yang di-symlink melalui `php artisan storage:link`).
   * Akses URL: Local asset URL via web server lokal (`http://localhost:8000/storage/...`).
2. **Lingkungan Production:**
   * Driver: `s3` (Kompatibel dengan **Cloudflare R2** atau **AWS S3**).
   * Alasan Cloudflare R2: **Nol biaya egress bandwidth**, latensi global sangat rendah, dan kompatibel 100% dengan AWS S3 API SDK.

---

## 2. Alur Unggah Berkas: Two-Phase Presigned Upload Pipeline

```mermaid
sequenceDiagram
    autonumber
    actor Client as Frontend Web (Lunia Cam)
    participant API as Backend API
    participant Storage as Cloud Storage (Cloudflare R2 / S3)
    participant Worker as Thumbnail Processor (Intervention Image)

    Note over Client,API: Fase 1: Permintaan Presigned URL
    Client->>API: POST /media/request-upload-url (file_name, file_size, mime_type)
    API->>API: Validasi Kuota User & MIME Type Whitelist
    API->>Storage: Buat Presigned Upload URL (Berlaku 15 menit)
    Storage-->>API: Presigned PUT URL + Upload Headers
    API-->>Client: 201 Created (photo_id, upload_url, expires_in)

    Note over Client,Storage: Unggah Langsung (Bypass Backend Server)
    Client->>Storage: HTTP PUT <upload_url> (Binary Image Payload)
    Storage-->>Client: 200 OK (File tersimpan di storage)

    Note over Client,API: Fase 2: Konfirmasi Selesai Unggah
    Client->>API: POST /media/confirm-upload (photo_id, frame_id, effect_id)
    API->>Storage: Cek Eksistensi File & Verifikasi Magic Bytes Biner
    API->>Worker: Generate Thumbnail Otomatis (300px width)
    Worker->>Storage: Simpan Thumbnail ke /thumbnails/
    API->>API: Update Status Foto -> ACTIVE, Hitung TTL (14 Hari), Increment Quota User
    API-->>Client: 200 OK (photo detail, thumbnail_url, final_url)
```

---

## 3. Hierarki Direktori & Struktur Path Penyimpanan

Untuk mencegah penumpukan jutaan file dalam satu direktori tunggal, struktur path penyimpanan diatur secara deterministik dan terisolasi per pengguna:

```text
storage/ (atau R2 Bucket: lunia-cam-media)
├── photos/
│   └── {user_id}/
│       ├── raw/
│       │   └── {photo_uuid}.jpg          # Foto asli mentah dari modul kamera (TTL 7 hari)
│       ├── final/
│       │   └── {photo_uuid}.jpg          # Foto final berframe/efek (TTL 14 hari)
│       └── thumbnails/
│           └── {photo_uuid}_thumb.webp   # Pratinjau ringan 300px untuk galeri
├── assets/
│   ├── frames/
│   │   └── {frame_uuid}.svg              # Overlay frame grafis transparan
│   └── effects/
│       └── {effect_uuid}.png             # Filter visual overlay
└── avatars/
    └── {user_id}/
        └── avatar.webp                   # Foto profil pengguna
```

---

## 4. Pemrosesan Gambar (Thumbnail Generator)

* **Library:** **Intervention Image v3** (driver GD atau Imagick).
* **Dimensi Thumbnail:** Lebar tetap **300 piksel** dengan aspek rasio tetap terjaga (*aspect-ratio auto*).
* **Format Konversi:** Dioptimalkan menjadi format **WebP** dengan kualitas kompresi 80% untuk mengurangi ukuran file hingga ~70% lebih kecil dibanding JPEG biasa, memastikan feed galeri terbuka secara instan di peramban mobile.

---

## 5. Pemeriksaan Faktual Repositori Saat Ini

| Komponen Storage | Keberadaan di Repo Fisik | Keterangan Faktual |
|:---|:---:|:---|
| **Spesifikasi Pipeline Unggah** | Ada ([`docs/api/04-media-upload.md`](file:///e:/BELAJAR/OlimHouse/luniaCam/docs/api/04-media-upload.md)) | Selesai dan terverifikasi di Milestone 1. |
| **Konfigurasi `config/filesystems.php`** | Belum ada | Menunggu implementasi framework di Milestone 2. |
| **Driver AWS S3 Flysystem** | Belum terpasang | Memerlukan paket `league/flysystem-aws-s3-v3` di Milestone 2. |
| **Library `intervention/image`** | Belum terpasang | Menunggu instalasi Composer di Milestone 2. |

---

## 6. Gap Analysis & Kriteria Penerimaan

- [ ] **Konfigurasi Disk S3 / R2:** Mengonfigurasi disk `r2` pada `config/filesystems.php` dengan parameter `endpoint`, `key`, `secret`, `bucket`, dan `region=auto`.
- [ ] **Implementasi Presigned Method:** Menggunakan `Storage::disk('r2')->temporaryUploadUrl($path, now()->addMinutes(15))` pada `MediaUploadController`.
- [ ] **Job Queue Thumbnail:** Memisahkan proses pembuatan thumbnail ke background job queue (`GeneratePhotoThumbnailJob`) agar respons konfirmasi foto tidak terblokir oleh komputasi gambar.

---

> 🏁 **Selesai Fase 1 (Audit Item 01 s.d 06).**  
> ➡️ **Fase 2 Selanjutnya:** [07 - Validation](./07-validation.md) s.d [11 - Gap Analysis & Action Plan](./11-gap-analysis-and-action-plan.md).
