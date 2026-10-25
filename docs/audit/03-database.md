# 🗄️ 03 - Periksa Database

> **Audit Item 3:** Periksa engine database, rancangan Entity-Relationship (ERD), skema indexing, foreign keys, dan manajemen lifecycle data (TTL).  
> **Status Audit:** 🟢 **Design & Schema Blueprint 100% Complete** | ⏳ **Migration Files Pending**  
> **Target Database Engine:** MySQL 8.x (InnoDB, Charset: `utf8mb4`, Collation: `utf8mb4_unicode_ci`)  

---

## 1. Temuan Arsitektur Database (Database Baseline)

Berdasarkan keputusan desain sistem Lunia Cam V2, backend menggunakan **MySQL 8.x** yang dikelola melalui Eloquent ORM di Laravel. MySQL dipilih karena kehandalan ACID-nya, optimasi query berindeks, dan fleksibilitas tipe data JSON.

### Entity-Relationship Diagram (ERD):

```mermaid
erDiagram
    USERS ||--o{ PHOTOS : "owns (1:N, max 50)"
    USERS ||--o{ ASSETS : "creates custom (1:N)"
    USERS ||--o{ PERSONAL_ACCESS_TOKENS : "has (1:N)"
    ASSETS ||--o{ PHOTOS : "applied to (1:N)"

    USERS {
        bigint id PK
        string name
        string email UK
        string password
        string avatar_url
        int quota_used "Default 0"
        int max_quota "Default 50"
        datetime email_verified_at
        datetime created_at
        datetime updated_at
    }

    PHOTOS {
        uuid id PK
        bigint user_id FK
        uuid frame_id FK "Nullable"
        uuid effect_id FK "Nullable"
        string file_name
        string raw_path "Direct upload path"
        string final_path "Processed photo path"
        string thumbnail_path "300px width preview"
        int file_size_bytes
        int width
        int height
        string mime_type "image/jpeg, png, webp"
        boolean is_pinned "Default false (TTL exempt)"
        datetime expires_at "TTL 14 days for unpinned"
        datetime created_at
        datetime updated_at
    }

    ASSETS {
        uuid id PK
        bigint created_by FK "Nullable (null = official)"
        enum type "frame, effect, sticker"
        string name
        string preview_url
        string asset_url "SVG or PNG asset"
        boolean is_limited "Default false"
        datetime available_from "Nullable"
        datetime available_until "Nullable"
        boolean is_active "Default true"
        datetime created_at
        datetime updated_at
    }

    PERSONAL_ACCESS_TOKENS {
        bigint id PK
        string tokenable_type
        bigint tokenable_id
        string name
        string token UK
        text abilities
        datetime last_used_at
        datetime expires_at
        datetime created_at
        datetime updated_at
    }
```

---

## 2. Strategi Indexing & Foreign Key Constraints

Untuk menjamin performa query galeri foto kamera web yang responsif dengan ribuan request serentak:

| Tabel | Kolom Berindeks | Tipe Index | Tujuan Performa |
|:---|:---|:---:|:---|
| `users` | `email` | **UNIQUE** | Kecepatan verifikasi login & pencegahan duplikasi akun. |
| `photos` | `user_id`, `created_at` | **COMPOSITE** | Pengurutan cepat daftar galeri foto milik user (`ORDER BY created_at DESC`). |
| `photos` | `expires_at`, `is_pinned` | **COMPOSITE** | Efisiensi query scheduler background worker yang menghapus foto kedaluwarsa (`WHERE expires_at < NOW() AND is_pinned = FALSE`). |
| `photos` | `user_id` | **FOREIGN KEY** | `ON DELETE CASCADE` — jika akun dihapus, seluruh relasi foto dibersihkan otomatis. |
| `assets` | `type`, `is_active` | **COMPOSITE** | Filter katalog frame/effect yang sedang aktif di frontend. |
| `assets` | `is_limited`, `available_until` | **COMPOSITE** | Evaluasi aset edisi terbatas / musiman secara instan. |

---

## 3. Aturan Data Lifecycle & TTL (Time-To-Live)

Sistem database Lunia Cam V2 mengimplementasikan aturan penyimpanan efisien untuk menjaga beban storage dan database:
1. **Raw Photo (Foto Mentah dari Kamera):** Disimpan dengan masa simpan **7 hari**.
2. **Final Photo (Foto Terproses dengan Frame/Filter):** Disimpan dengan masa simpan **14 hari**.
3. **Pengecualian Pinned Photos:** Jika pengguna menyematkan foto (`is_pinned = true`), maka foto tersebut **dibebaskan dari TTL otomatis** selama kuota akun masih tersedia (maksimal 50 foto).

---

## 4. Pemeriksaan Faktual Repositori Saat Ini

| Elemen Database | Keberadaan di Repo Fisik | Keterangan Faktual |
|:---|:---:|:---|
| **Rancangan Skema & Relasi** | Ada di dokumentasi API | 100% terdefinisi di [`01-overview.md`](file:///e:/BELAJAR/OlimHouse/luniaCam/docs/api/01-overview.md) s.d [`05-gallery.md`](file:///e:/BELAJAR/OlimHouse/luniaCam/docs/api/05-gallery.md). |
| **Direktori `database/migrations/`** | Belum ada | Menunggu inisialisasi framework di Milestone 2. |
| **Model Eloquent (`app/Models/`)** | Belum ada | Menunggu implementasi model `User`, `Photo`, `Asset` di Milestone 2. |
| **Database Seeder (`database/seeders/`)** | Belum ada | Menunggu pembuatan seeder asset bawaan (frames & effects resmi) di Milestone 2. |

---

## 5. Gap Analysis & Kriteria Penerimaan

- [ ] **Berkas Migrasi:** Membuat 4 berkas migrasi database di `database/migrations/`:
  - `create_users_table.php`
  - `create_personal_access_tokens_table.php`
  - `create_assets_table.php`
  - `create_photos_table.php`
- [ ] **Eloquent Models & Relationships:** Mengonfigurasi relasi `hasMany` dan `belongsTo` pada model `User`, `Photo`, dan `Asset`.
- [ ] **Scheduler Task TTL:** Menyiapkan command `php artisan lunia:clean-expired-photos` yang dijalankan oleh Laravel Scheduler setiap hari untuk mempurge foto yang telah lewat TTL dan tidak berstatus `is_pinned`.

---

> ➡️ **Lanjut ke Modul Audit Berikutnya:** [04 - Authentication](./04-authentication.md)
