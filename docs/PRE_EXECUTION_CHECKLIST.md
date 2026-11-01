# 📋 Protokol Brainstorming & Kesiapan Eksekusi — Lunia Cam V1.1.1

> **Prinsip Utama:**
> *"Apa yang kita lakukan dan buat serta eksekusi harus best practice. Apa itu? yakni efisiensi waktu, efisiensi anggaran, dan efisiensi sumber daya"*

Gunakan template checklist ini di awal setiap sesi/sprint sebelum menyentuh kode implementasi fisik untuk memastikan **100% kepastian**.

---

## 🔍 Tahap 1: Verifikasi Kesiapan Toolchain & Environment
- [ ] **PHP CLI**: Terinstal versi 8.3+ (Terverifikasi: PHP 8.5.12 di `C:\xampp\php\php.exe`).
- [ ] **Composer**: Terinstal & up to date (Terverifikasi: Composer 2.11.1).
- [ ] **Ekstensi PHP Wajib**:
  - [x] `pdo_mysql` (Aktif)
  - [x] `fileinfo` (Aktif)
  - [x] `mbstring` (Aktif)
  - [x] `openssl` (Aktif)
  - [x] `zip` (Aktif)
  - [ ] `gd` / `imagick` (Wajib diaktifkan di `php.ini` untuk thumbnailing foto).
- [ ] **Database Server**:
  - [ ] Service MySQL lokal berjalan di port 3306 (Jalankan via XAMPP Control Panel).
  - [ ] Database `lunia_cam` telah dibuat di MySQL.

---

## 🎯 Tahap 2: Bounding Scope & Anti-Overbuilding
- [ ] Apa nomor Milestone dan Sprint saat ini? (Milestone 1 - Foundation).
- [ ] Apa batasan deliverable spesifik tugas ini? (Database schema awal + Sanctum auth foundation).
- [ ] Apakah ada logika fitur masa depan yang tidak sengaja terbawa? (Misal: processing kamera, editor filter — tahan untuk Milestone 2).

---

## 💡 Tahap 3: Uji Kelayakan 3 Pilar Efisiensi (Best Practice)
1. **Efisiensi Waktu (Time Efficiency)**:
   - Apakah stack yang dipilih cepat di-setup dan minim risiko dependency conflict?
   - Menggunakan native host XAMPP/PHP terbukti lebih instan dibanding debugging container Docker yang belum terinstal.
2. **Efisiensi Anggaran (Budget Efficiency)**:
   - Apakah arsitektur menghindari biaya cloud yang tidak perlu?
   - Menggunakan presigned URL ke Cloudflare R2 (zero egress fee) alih-alih streaming file lewat server backend.
3. **Efisiensi Sumber Daya (Resource Efficiency)**:
   - Apakah memori RAM dan CPU lokal terjaga?
   - Menggunakan Laravel 11 minimal bootstrap + Sanctum token tanpa session server-side state.

---

## 🤝 Tahap 4: Konfirmasi Pertanyaan Terbuka (100% Yakin)
Agent wajib mengajukan pertanyaan klarifikasi jika terdapat ketidakpastian terkait:
1. Kredensial & nama database.
2. Aturan enkripsi & hashing user.
3. Nama branch git / repository target.
*Hanya mulai eksekusi setelah semua jawaban terkonfirmasi jelas.*

