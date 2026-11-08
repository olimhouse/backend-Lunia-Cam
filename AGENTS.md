# Lunia Cam V1.1.1 — Agent Rules & Engineering Principles

## 🌟 Prinsip Utama Eksekusi (Non-Negotiable)
> **"Apa yang kita lakukan dan buat serta eksekusi harus best practice. Apa itu? yakni efisiensi waktu, efisiensi anggaran, dan efisiensi sumber daya"**

Setiap kali agent bertindak, merancang arsitektur, memilih dependensi, atau menulis kode, wajib mengevaluasi 3 pilar:
1. **Efisiensi Waktu**: Pilih pendekatan yang paling reliabel, minim overhead, minim blocker konfigurasi, dan fokus pada target sprint/milestone aktif.
2. **Efisiensi Anggaran**: Utamakan arsitektur hemat biaya (presigned upload direct ke storage R2/S3 tanpa membebani bandwidth backend server, free-tier/open-source tools, skema query optimal).
3. **Efisiensi Sumber Daya**: Gunakan arsitektur low-memory, hindari dependensi berlebih (bloatware), manfaatkan tooling lokal native yang sudah ada (XAMPP/PHP/MySQL) tanpa membebani RAM laptop.

---

## 🛡️ Protokol Kesiapan Sebelum Eksekusi (100% Yakin Sebelum Mulai)
Sebelum melangkah ke eksekusi implementasi fisik pada setiap tugas/milestone, agent **WAJIB** menjalankan checklist brainstorming & verifikasi:

1. **Cek Kesiapan Toolchain & Lingkungan**:
   * Pastikan runtime aktif (`php` 8.3+, `composer`, database aktif).
   * Periksa ekstensi yang dibutuhkan (misal: `pdo_mysql`, `gd`, `fileinfo`).
2. **Validasi Scope & Anti-Overbuilding**:
   * Kunci ruang lingkup hanya pada milestone saat ini. Jangan mencuri start fitur fase berikutnya.
3. **Brainstorming & Konfirmasi Kebutuhan**:
   * Identifikasi hal-hal yang belum jelas atau masih terbuka.
   * Ajukan pertanyaan konfirmasi kunci kepada developer/user. Pastikan 100% selaras sebelum menyentuh kode.
4. **Kepatuhan Standar (Best Practice Enforcement)**:
   * Selaras dengan spesifikasi API di `docs/api/` (response envelope, status code, format error).
   * Selaras dengan dokumen audit di `docs/audit/`.

