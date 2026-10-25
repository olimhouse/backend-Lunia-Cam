# 👤 05 - Periksa User Schema

> **Audit Item 5:** Periksa rancangan skema pengguna (User Schema), proteksi field sensitif, mekanisme hashing password, dan pengelolaan kuota penyimpanan cloud.  
> **Status Audit:** 🟢 **Schema & Rules 100% Complete** | ⏳ **Physical Model & Migration Pending**  
> **Spesifikasi Referensi:** [`docs/api/03-user-profile.md`](file:///e:/BELAJAR/OlimHouse/luniaCam/docs/api/03-user-profile.md)  

---

## 1. Temuan Spesifikasi Skema Pengguna (User Schema Baseline)

Skema pengguna pada backend Lunia Cam V2 dirancang untuk memenuhi kebutuhan autentikasi, personalisasi profil, dan pembatasan kuota foto cloud (maksimal 50 foto per akun).

### Definisi Struktur Kolom Tabel `users`:

| Nama Kolom | Tipe Data MySQL | Nullable | Default | Keterangan & Aturan Bisnis |
|:---|:---|:---:|:---:|:---|
| `id` | `BIGINT UNSIGNED` | ❌ | AUTO_INC | Primary Key unik pengguna. |
| `name` | `VARCHAR(100)` | ❌ | - | Nama lengkap / tampilan pengguna (min 2, max 100 char). |
| `email` | `VARCHAR(150)` | ❌ | - | Alamat email unik untuk kredensial login (diindeks `UNIQUE`). |
| `password` | `VARCHAR(255)` | ❌ | - | String kata sandi yang telah di-hash dengan aman. |
| `avatar_url` | `VARCHAR(500)` | ✅ | `NULL` | URL publik gambar profil pengguna di object storage. |
| `quota_used` | `INT UNSIGNED` | ❌ | `0` | Jumlah foto aktif yang tersimpan saat ini di galeri cloud. |
| `max_quota` | `INT UNSIGNED` | ❌ | `50` | Batas maksimal foto cloud per pengguna (kuota default: 50). |
| `email_verified_at` | `TIMESTAMP` | ✅ | `NULL` | Waktu verifikasi email (untuk ekspansi OAuth/verifikasi). |
| `created_at` | `TIMESTAMP` | ❌ | `CURRENT_TIMESTAMP` | Tanggal dan waktu registrasi akun. |
| `updated_at` | `TIMESTAMP` | ❌ | `CURRENT_TIMESTAMP` | Waktu pembaruan profil terakhir. |

---

## 2. Mekanisme Proteksi & Keamanan Data Pengguna

Untuk mencegah kebocoran informasi kredensial dan manipulasi data profil:

### 1. Penyembunyian Field Sensitif (Hidden Attributes)
Pada model Eloquent `User`, field sensitif disembunyikan secara permanen dari serialisasi JSON/Array:
```php
protected $hidden = [
    'password',
    'remember_token',
];
```

### 2. Standar Hashing Password
- Menggunakan algoritma **Bcrypt** (work factor 12) atau **Argon2id**.
- Tidak ada password yang disimpan dalam bentuk teks biasa (*plain text*).
- Validasi kata sandi saat update mewajibkan verifikasi `current_password` yang cocok sebelum kata sandi baru disetujui.

### 3. Type Casting
```php
protected $casts = [
    'email_verified_at' => 'datetime',
    'password' => 'hashed',
    'quota_used' => 'integer',
    'max_quota' => 'integer',
];
```

---

## 3. Aturan Bisnis Pengelolaan Kuota Pengguna (Quota Engine)

Lunia Cam V2 menerapkan kontrol ketat terhadap kuota penyimpanan foto untuk mencegah eksploitasi storage:
1. **Batas Kuota Tetap:** Setiap akun pengguna reguler dialokasikan kapasitas penyimpanan cloud maksimal **50 foto**.
2. **Pengecekan Pra-Upload:** Endpoint `POST /media/request-upload-url` akan memeriksa terlebih dahulu apakah `quota_used >= max_quota`. Jika iya, backend langsung menolak dengan status `403 Forbidden` dan kode error `QUOTA_EXCEEDED` sebelum presigned URL dibuat.
3. **Atomic Counter Synchronization:**
   - Ketika foto berhasil dikonfirmasi (`confirm-upload`), counter bertambah secara atomik: `$user->increment('quota_used')`.
   - Ketika foto dihapus (`DELETE /gallery/photos/{id}`), counter berkurang: `$user->decrement('quota_used')`.
   - Ketika background worker membersihkan foto kedaluwarsa (TTL), counter diperbarui sesuai jumlah foto yang dibersihkan.

---

## 4. Pemeriksaan Faktual Repositori Saat Ini

| Komponen User Schema | Keberadaan di Repo Fisik | Keterangan Faktual |
|:---|:---:|:---|
| **Spesifikasi Schema & DTO** | Ada ([`docs/api/03-user-profile.md`](file:///e:/BELAJAR/OlimHouse/luniaCam/docs/api/03-user-profile.md)) | Selesai dan terverifikasi di Milestone 1. |
| **Berkas Migrasi `create_users_table.php`** | Belum ada | Menunggu implementasi framework di Milestone 2. |
| **Model Eloquent `app/Models/User.php`** | Belum ada | Menunggu implementasi framework di Milestone 2. |
| **Controller `UserProfileController.php`** | Belum ada | Menunggu implementasi framework di Milestone 2. |

---

## 5. Gap Analysis & Kriteria Penerimaan

- [ ] **Migrasi Tabel Users:** Menyusun file migrasi dengan menambahkan kolom `avatar_url`, `quota_used`, dan `max_quota`.
- [ ] **Eloquent Mutators & Accessors:** Mengonfigurasi accessor persentase kuota (`quota_percentage = (quota_used / max_quota) * 100`) untuk kemudahan UI progress bar di frontend.
- [ ] **Proteksi Mass-Assignment:** Mendaftarkan whitelist `$fillable` hanya pada atribut yang aman (`name`, `email`, `avatar_url`), dan melarang mutasi langsung pada `quota_used` via request body.

---

> ➡️ **Lanjut ke Modul Audit Berikutnya:** [06 - File Storage](./06-file-storage.md)
