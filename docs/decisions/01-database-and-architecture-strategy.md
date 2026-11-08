# 🏛️ Architecture Decision Record: Database & Framework Strategy

- **Status**: Disetujui (Approved)
- **Tanggal**: 01 November 2026
- **Milestone Terkait**: Milestone 1 (Foundation) & Milestone 2 (Execution)
- **Konteks**: Lunia Cam V1.1.1 — Olim House

---

## 1. Strategi Database: Development vs Production

### A. Karakteristik Database Lunia Cam
1. **Engine**: Relational SQL (MySQL 8.x / MariaDB).
2. **Pemisahan Penyimpanan Data**:
   - **Database MySQL**: Hanya menyimpan data relasional terstruktur (tabel `users`, `photos`, `assets`, `personal_access_tokens`), relasi foreign key, kuota 50 foto, dan metadata file.
   - **Object Storage (Cloudflare R2 / S3)**: Menyimpan file biner gambar asli & thumbnail. Database dilarang menyimpan BLOB gambar (sesuai prinsip efisiensi anggaran & bandwidth).

### B. Perbedaan Nyata Development vs Production (Publish)

| Parameter | Fase Development (Lokal) | Fase Production (Publish / Cloud) |
| :--- | :--- | :--- |
| **Nama Database** | `lunia_cam_dev` | `lunia_cam_prod` |
| **Host** | `127.0.0.1:3306` (XAMPP native) | Managed MySQL / VPS terisolasi dengan SSL |
| **Kredensial User** | `root` (tanpa password untuk efisiensi waktu) | User terisolasi (`lunia_app_user`) dengan password acak kuat |
| **Hak Akses User** | Superadmin / ALL PRIVILEGES | Hanya CRUD & DDL pada database `lunia_cam_prod` |
| **Kebijakan Migrasi** | Bebas `php artisan migrate:fresh --seed` | Dilarang fresh migrate! Wajib `php artisan migrate --force` |
| **Backup** | Opsional / lokal | Automated daily backup snapshot & binlog |

---

## 2. Startup Database Strategy: 1 Database per Project vs Shared

### Keputusan: **1 Project = 1 Database Logis Terpisah**
Meskipun berjalan di satu mesin server MySQL / VPS yang sama, setiap aplikasi (misalnya `lunia_cam` dan `lunia_edu`) **wajib memiliki database terpisah** (`lunia_cam_dev` dan `lunia_edu_dev`).

### Mengapa Ini Best Practice Efisiensi?
1. **Isolasi Kegagalan (Blast Radius)**: Jika satu aplikasi mengalami query crash atau database lock, aplikasi lain tetap berjalan normal.
2. **Independensi Migrasi**: Skema tabel `lunia_cam` bisa diubah atau di-rollback kapan saja tanpa risiko merusak skema `lunia_edu`.
3. **Pemisahan Izin Akses**: Kredensial backend `lunia_cam` tidak bisa membaca atau memodifikasi data aplikasi lain.
4. **Nol Biaya Tambahan (Zero Cost)**: Menambah database baru di server MySQL yang sama gratis, tanpa memerlukan tambahan memori atau biaya langganan.

---

## 3. Framework Strategy: Mengapa Tetap Laravel 11.x?

### Evaluasi 3 Pilar Efisiensi:
1. **Efisiensi Waktu**: Laravel 11 menyediakan sistem otentikasi (Sanctum), validasi (FormRequest DTO), enkripsi, database migration, dan driver storage S3 yang sudah teruji standar keamanan industri. Menggunakan micro-framework lain mengharuskan tim membangun auth & security middleware secara manual dari nol.
2. **Efisiensi Anggaran**: 100% open-source, didukung komunitas besar, dan integrasi mudah dengan Cloudflare R2 (zero egress fee).
3. **Efisiensi Sumber Daya**: Laravel 11 hadir dengan struktur minimalis (`bootstrap/app.php` tanpa belasan middleware usang), berjalan sangat cepat di PHP 8.5 lokal yang sudah aktif di laptop.

---

## 4. Strategi Scaffolding Bersih (Zero Overwrite)

### Prosedur Eksekusi:
Untuk mencegah kerusakan pada folder yang sudah ada (`docs/`, `.serena/`, `AGENTS.md`, `.git`):
1. Unduh skeleton Laravel 11 ke sub-direktori temporer (`temp_laravel`).
2. Pindahkan direktori framework (`app/`, `bootstrap/`, `config/`, `database/`, `public/`, `routes/`, `artisan`, `composer.json`, `.env.example`) ke root proyek.
3. Hapus sub-direktori temporer.
4. Jalankan `composer install` di root.
*Hasil*: Folder `docs/` dan memori proyek tetap 100% utuh tanpa perubahan atau konflik.

