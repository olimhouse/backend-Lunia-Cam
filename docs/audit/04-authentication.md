# 🔐 04 - Periksa Authentication yang Tersedia

> **Audit Item 4:** Periksa mekanisme autentikasi, siklus hidup token (token lifecycle), keamanan token, dan pemisahan hak akses (Guest vs Authenticated).  
> **Status Audit:** 🟢 **Architecture & Token Strategy 100% Complete** | ⏳ **Sanctum Implementation Pending**  
> **Spesifikasi Referensi:** [`docs/api/02-authentication.md`](file:///e:/BELAJAR/OlimHouse/luniaCam/docs/api/02-authentication.md)  

---

## 1. Temuan Arsitektur Autentikasi (Auth Baseline)

Lunia Cam V2 dirancang menggunakan **Laravel Sanctum** untuk menangani otorisasi API berbasis Bearer Token. Sanctum dipilih karena ringan, aman secara kriptografis (menggunakan hashing SHA-256 sebelum token disimpan ke database), dan mendukung personal access tokens yang fleksibel.

### Arsitektur Token & Siklus Hidup (Token Lifecycle):

```mermaid
sequenceDiagram
    autonumber
    actor Client as Frontend Web (Lunia Cam)
    participant API as Backend API (/api/v1/auth)
    participant DB as Database (personal_access_tokens)

    Client->>API: POST /auth/login (email, password)
    API->>API: Validasi Kredensial (Hash::check)
    API->>DB: Simpan Hashed Token (SHA-256)
    API-->>Client: 200 OK (access_token: 15 min, refresh_token: 14 hari)
    
    Note over Client,API: Request Resource Terproteksi (Galeri / Upload)
    Client->>API: GET /gallery/photos (Header: Authorization: Bearer <access_token>)
    API->>DB: Validasi Hashed Token & Masa Berlaku
    API-->>Client: 200 OK (Data Galeri)
    
    Note over Client,API: Saat Access Token Kedaluwarsa (HTTP 401 TOKEN_EXPIRED)
    Client->>API: POST /auth/refresh (Header: Bearer <refresh_token>)
    API->>DB: Revoke Old Token, Generate New Token Pair
    API-->>Client: 200 OK (New access_token + refresh_token)
```

### Parameter Keamanan Token:
* **Access Token:**
  * Masa Berlaku: **15 Menit** (`expires_at = now() + 15 minutes`).
  * Kegunaan: Autentikasi setiap request HTTP ke resource terproteksi.
  * Mitigasi: Jika token tercuri lewat inspeksi network, jendela risiko sangat sempit (15 menit).
* **Refresh Token:**
  * Masa Berlaku: **14 Hari** (`expires_at = now() + 14 days`).
  * Kemampuan (Abilities): Khusus hanya memiliki ability `['issue-access-token']`.
  * Lokasi Simpan Frontend: Disimpan secara aman di `HttpOnly` Secure Cookie atau secure web storage.

---

## 2. Pemisahan Hak Akses: Guest Mode vs Authenticated

Aplikasi kamera web interaktif membutuhkan kemudahan akses langsung tanpa hambatan (frictionless) bagi pengunjung baru:

| Fitur / Resource | Mode Guest (Anonim) | Mode Terautentikasi (Login) |
|:---|:---:|:---:|
| Buka Kamera & Pratinjau | ✅ Diizinkan | ✅ Diizinkan |
| Gunakan Efek & Frame Resmi Bawaan | ✅ Diizinkan | ✅ Diizinkan |
| Unduh Foto Langsung ke Perangkat (Lokal) | ✅ Diizinkan | ✅ Diizinkan |
| Simpan Foto ke Cloud Gallery | ❌ Wajib Login | ✅ Diizinkan (Maksimal 50 foto) |
| Unggah Custom Frame / Sticker Sendiri | ❌ Wajib Login | ✅ Diizinkan |
| Pin Foto Bebas TTL Penghapusan | ❌ Tidak Tersedia | ✅ Diizinkan |
| Kelola Profil Pengguna | ❌ Tidak Tersedia | ✅ Diizinkan |

---

## 3. Rencana Endpoint Autentikasi

1. **`POST /api/v1/auth/register`**: Registrasi akun baru, validasi keunikan email, hash password, kembalikan token dan user profile.
2. **`POST /api/v1/auth/login`**: Validasi login, mitigasi brute-force via throttling (5 percobaan/menit), kembalikan token pair.
3. **`POST /api/v1/auth/refresh`**: Regenerasi access token baru berdasarkan refresh token yang sah.
4. **`POST /api/v1/auth/logout`**: Pencabutan (*revocation*) token aktif dari database secara instan (`$request->user()->currentAccessToken()->delete()`).
5. **`GET /api/v1/auth/me`**: Pengecekan sesi pengguna aktif.

---

## 4. Pemeriksaan Faktual Repositori Saat Ini

| Komponen Auth | Keberadaan di Repo Fisik | Keterangan Faktual |
|:---|:---:|:---|
| **Spesifikasi Auth & Kontrak** | Ada ([`docs/api/02-authentication.md`](file:///e:/BELAJAR/OlimHouse/luniaCam/docs/api/02-authentication.md)) | Selesai dan terverifikasi di Milestone 1. |
| **Paket `laravel/sanctum`** | Belum terpasang | Akan diinstal saat inisialisasi framework di Milestone 2. |
| **`app/Http/Controllers/Api/V1/AuthController.php`** | Belum ada | Menunggu implementasi kode di Milestone 2. |
| **Tabel `personal_access_tokens`** | Belum ada | Menunggu eksekusi migrasi di Milestone 2. |

---

## 5. Gap Analysis & Kriteria Penerimaan

- [ ] **Instalasi Sanctum:** Menjalankan `php artisan install:api` untuk mengonfigurasi Sanctum guard dan migrasi token.
- [ ] **Model User Trait:** Menambahkan trait `Laravel\Sanctum\HasApiTokens` pada model `App\Models\User`.
- [ ] **Custom Token Expiration:** Mengonfigurasi file `config/sanctum.php` dengan parameter expiration 15 menit untuk access token.
- [ ] **Brute-Force Throttling:** Menerapkan middleware `throttle:5,1` pada endpoint `POST /auth/login` untuk mencegah serangan credential stuffing.

---

> ➡️ **Lanjut ke Modul Audit Berikutnya:** [05 - User Schema](./05-user-schema.md)
