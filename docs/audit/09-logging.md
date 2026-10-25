# 📝 09 - Periksa Logging

> **Audit Item 9:** Periksa arsitektur pencatatan log (Logging), format log terstruktur, jejak audit (audit trail) aktivitas kritis, dan kepatuhan privasi/keamanan data pada log.  
> **Status Audit:** 🟢 **Design & Audit Trail Policy 100% Complete** | ⏳ **Monolog Configuration Pending**  
> **Standar Industri:** Structured JSON Logging & Monolog Multi-Channel  

---

## 1. Temuan Arsitektur Logging (Logging Baseline)

Sistem backend Lunia Cam V2 mengadopsi standar **Structured JSON Logging** untuk memudahkan pemantauan operasional (*observability*), pelacakan bug secara real-time, dan integrasi dengan log collector modern (seperti CloudWatch, Datadog, Grafana Loki, atau Papertrail).

### Saluran Log (Log Channels):
1. **`daily` Channel:** Rotasi berkas log harian dengan masa retensi 14 hari di `storage/logs/laravel-YYYY-MM-DD.log`.
2. **`stderr` / `stdout` Channel:** Untuk container Docker di production agar log langsung terbaca oleh orchestrator.
3. **`security` Channel:** Kanal khusus untuk pencatatan aktivitas autentikasi dan anomali keamanan.

---

## 2. Inventarisasi Audit Trail Aktivitas Krusial

Setiap transaksi yang memengaruhi data sensitif, kuota, atau keamanan wajib memiliki catatan jejak audit (*audit trail*):

| Kategori Event | Tingkat Keparahan (Level) | Data Kontekstual yang Dicatat |
|:---|:---:|:---|
| **Auth: Login Gagal** | `WARNING` | IP Address, Email target, User-Agent, Alasan kegagalan. |
| **Auth: Token Revocation** | `INFO` | User ID, Token ID, Tipe pencabutan (single logout / all devices). |
| **Media: Presigned URL Dibuat** | `INFO` | User ID, Photo UUID pre-allocated, Ukuran file, MIME type. |
| **Media: Magic Bytes Mismatch** | `ERROR` | User ID, Photo UUID, Header biner yang terdeteksi, IP pengunggah. |
| **Media: Thumbnail Generated** | `INFO` | Photo UUID, Resolusi asli, Durasi pemrosesan (ms). |
| **TTL Purge: Foto Kedaluwarsa** | `NOTICE` | Jumlah foto yang dihapus dari DB & storage, Total bytes dibersihkan. |
| **Quota: Quota Exceeded** | `WARNING` | User ID, Kapasitas saat ini (`50/50`), Waktu penolakan. |

### Contoh Format Log JSON Terstruktur:
```json
{
  "timestamp": "2026-10-25T19:00:00.123+07:00",
  "level": "INFO",
  "channel": "media",
  "message": "Photo upload confirmed and thumbnail generated",
  "context": {
    "user_id": 42,
    "photo_id": "7b09d2f3-8b7a-4c28-9d6e-1f7c320d91a4",
    "mime_type": "image/webp",
    "file_size_bytes": 2451020,
    "thumbnail_generated": true,
    "duration_ms": 142
  },
  "client_ip": "103.28.12.5"
}
```

---

## 3. Sanitasi & Masking Data Sensitif (Privacy Compliance)

Untuk memenuhi standar keamanan dan privasi, informasi kredensial **DILARANG KERAS** ditulis ke dalam file log:
* Parameter request berikut wajib di-mask (*redacted*): `password`, `password_confirmation`, `current_password`, `token`, `secret`.
* Header HTTP `Authorization` (yang memuat Bearer token) wajib disamarkan menjadi `Bearer **********` pada level context logger.

---

## 4. Pemeriksaan Faktual Repositori Saat Ini

| Komponen Logging | Keberadaan di Repo Fisik | Keterangan Faktual |
|:---|:---:|:---|
| **Spesifikasi Event & Kriteria Log** | Ada di rancangan arsitektur | Ditetapkan dalam keputusan sistem Milestone 1. |
| **Berkas `config/logging.php`** | Belum ada | Menunggu implementasi framework di Milestone 2. |
| **Monolog JSON Formatter Tap** | Belum ada | Menunggu penulisan custom formatter di Milestone 2. |
| **Direktori `storage/logs/`** | Belum ada | Menunggu inisialisasi framework di Milestone 2. |

---

## 5. Gap Analysis & Kriteria Penerimaan

- [ ] **Konfigurasi Logging JSON:** Mengatur `JsonFormatter` Monolog pada channel `daily` di `config/logging.php`.
- [ ] **Domain Event Listeners:** Membuat listener untuk event `PhotoUploaded`, `PhotoDeleted`, dan `LoginFailed` yang secara otomatis mencatat log terstruktur.
- [ ] **Audit Trail TTL Job:** Memastikan artisan command pembersih foto kadaluwarsa mencatat rekapitulasi jumlah file yang dihapus.

---

> ➡️ **Lanjut ke Modul Audit Berikutnya:** [10 - Deployment Configuration](./10-deployment-configuration.md)
