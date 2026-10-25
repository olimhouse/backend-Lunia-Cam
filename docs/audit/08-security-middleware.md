# 🧱 08 - Periksa Security Middleware

> **Audit Item 8:** Periksa lapisan middleware keamanan, Cross-Origin Resource Sharing (CORS), rate limiting/throttling bertingkat, mitigasi DoS, dan header HTTP security.  
> **Status Audit:** 🟢 **Design & Security Policy 100% Complete** | ⏳ **Middleware Classes Pending**  
> **Spesifikasi Referensi:** [`docs/api/01-overview.md`](file:///e:/BELAJAR/OlimHouse/luniaCam/docs/api/01-overview.md) dan [`docs/api/07-error-reference.md`](file:///e:/BELAJAR/OlimHouse/luniaCam/docs/api/07-error-reference.md)  

---

## 1. Temuan Arsitektur Keamanan (Security Middleware Baseline)

Sebagai backend API publik yang melayani web camera client berbasis browser modern, Lunia Cam V2 mengimplementasikan rantai middleware keamanan (*security pipeline*) untuk melindungi server dari serangan eksternal, penyalahgunaan kuota, dan kebocoran data.

### Pipeline Eksekusi Middleware:

```mermaid
graph LR
    Req[Incoming HTTP Request] --> CORS[1. HandleCors Middleware]
    CORS --> FJSON[2. ForceJsonResponse]
    FJSON --> Throt[3. RateLimiter / Throttle]
    Throt --> AuthG[4. Sanctum Guard auth:sanctum]
    AuthG --> Ctrl[5. Api Controller Action]
```

---

## 2. Kebijakan Cross-Origin Resource Sharing (CORS)

Karena frontend di-deploy secara terpisah (misalnya di Vercel: `https://effectcam.vercel.app/` atau sub-domain Lunia Cam) sedangkan backend berjalan di domain API sendiri, konfigurasi CORS dirancang ketat:

### Spesifikasi Konfigurasi CORS:
* **Allowed Origins:**
  * `https://effectcam.vercel.app` (Production V1 & V2)
  * `https://*.vercel.app` (Staging / Preview branch PR)
  * `http://localhost:3000`, `http://localhost:5173` (Local frontend dev)
* **Allowed Methods:** `GET, POST, PATCH, DELETE, OPTIONS`
* **Allowed Headers:** `Content-Type, Authorization, X-Requested-With, Accept`
* **Exposed Headers:** `X-RateLimit-Limit, X-RateLimit-Remaining, Retry-After`
* **Max Age:** `86400` detik (cache preflight request selama 24 jam).

---

## 3. Strategi Rate Limiting & Throttling Bertingkat

Menggunakan facade `Illuminate\Support\Facades\RateLimiter` di Laravel untuk mencegah serangan *Denial of Service* (DoS) dan *brute-force credential stuffing*:

| Nama Limiter | Batas Frekuensi | Target Endpoint / Kategori | Kunci Segmentasi |
|:---|:---:|:---|:---|
| **`auth`** | **5 request / menit** | `POST /auth/login`, `POST /auth/register` | Client IP Address |
| **`uploads`** | **10 request / menit** | `POST /media/request-upload-url` | Authenticated User ID |
| **`api`** | **60 request / menit** | Seluruh endpoint terproteksi (`/gallery/*`, `/users/*`) | User ID (atau IP jika anonim) |
| **`public`** | **120 request / menit** | Endpoint publik (`GET /assets/*`, `GET /health`) | Client IP Address |

Jika limit terlampaui, middleware akan melempar response `HTTP 429 Too Many Requests` disertai header `Retry-After: <detik>`.

---

## 4. Header Keamanan HTTP (Security Headers)

Middleware kustom `AddSecurityHeaders` diwajibkan untuk menginjeksi header perlindungan browser modern:
```http
X-Content-Type-Options: nosniff
X-Frame-Options: SAMEORIGIN
X-XSS-Protection: 1; mode=block
Referrer-Policy: strict-origin-when-cross-origin
Strict-Transport-Security: max-age=31536000; includeSubDomains
```

---

## 5. Pemeriksaan Faktual Repositori Saat Ini

| Komponen Security Middleware | Keberadaan di Repo Fisik | Keterangan Faktual |
|:---|:---:|:---|
| **Definisi Rate Limiting & Error 429** | Ada ([`docs/api/01-overview.md`](file:///e:/BELAJAR/OlimHouse/luniaCam/docs/api/01-overview.md)) | Terdokumentasi lengkap dengan struktur payload error. |
| **File `config/cors.php`** | Belum ada | Menunggu implementasi framework di Milestone 2. |
| **Definisi Limiter di `AppServiceProvider`** | Belum ada | Menunggu implementasi framework di Milestone 2. |
| **Middleware `ForceJsonResponse`** | Belum ada | Menunggu implementasi framework di Milestone 2. |

---

## 6. Gap Analysis & Kriteria Penerimaan

- [ ] **Middleware `ForceJsonResponse`:** Membuat middleware global yang menyisipkan `Accept: application/json` agar Laravel selalu melempar error JSON dan tidak pernah mengarahkan ulang (*redirect*) ke halaman HTML login.
- [ ] **Registrasi RateLimiter:** Mendeklarasikan limiter `api`, `auth`, dan `uploads` di dalam method `boot()` pada `AppServiceProvider.php`.
- [ ] **Whitelist CORS Production:** Menyiapkan variabel lingkungan `CORS_ALLOWED_ORIGINS` di `.env` agar domain produksi dapat ditambahkan secara fleksibel tanpa hardcoding.

---

> ➡️ **Lanjut ke Modul Audit Berikutnya:** [09 - Logging](./09-logging.md)
