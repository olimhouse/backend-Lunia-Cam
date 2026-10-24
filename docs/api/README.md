# 📋 Lunia Cam V2 — API Contract Documentation

> **Versi:** v1.0.0  
> **Tanggal:** 24 Oktober 2026  
> **Target Release:** 5 Desember 2026  
> **Backend:** Laravel 13.x + MySQL 8.x  

---

## Daftar Dokumen

| # | Dokumen | Deskripsi |
|---|---------|-----------|
| 1 | [Overview & Conventions](./01-overview.md) | Arsitektur, format response, HTTP status, validasi file, rate limiting |
| 2 | [Authentication](./02-authentication.md) | Register, Login, Refresh Token, Logout |
| 3 | [User Profile](./03-user-profile.md) | Get profile, Update profile, Upload avatar |
| 4 | [Media Upload](./04-media-upload.md) | Presigned URL upload pipeline (intent + confirm) |
| 5 | [User Gallery](./05-gallery.md) | List, Detail, Pin/Unpin, Delete, Download, Share |
| 6 | [Assets Catalog](./06-assets.md) | Effects, Frames, Limited-time, Custom upload |
| 7 | [Error Reference](./07-error-reference.md) | Katalog lengkap error code, validasi, dan contoh |
| 8 | [OpenAPI 3.0 Spec](./openapi.yaml) | Spesifikasi mesin OpenAPI 3.0 untuk Swagger, Postman, & TS Codegen |

---

## Quick Reference — Endpoint Map

### 🔓 Public Endpoints (Tanpa Login)
| Method | Path | Dokumen |
|--------|------|---------|
| `POST` | `/api/v1/auth/register` | [Auth](./02-authentication.md#1-register) |
| `POST` | `/api/v1/auth/login` | [Auth](./02-authentication.md#2-login) |
| `POST` | `/api/v1/auth/refresh` | [Auth](./02-authentication.md#3-refresh-token) |
| `GET` | `/api/v1/assets/effects` | [Assets](./06-assets.md#1-list-effects) |
| `GET` | `/api/v1/assets/frames` | [Assets](./06-assets.md#2-list-frames) |
| `GET` | `/api/v1/assets/limited-time` | [Assets](./06-assets.md#3-limited-time-assets) |

### 🔐 Protected Endpoints (Wajib Login)
| Method | Path | Dokumen |
|--------|------|---------|
| `POST` | `/api/v1/auth/logout` | [Auth](./02-authentication.md#4-logout) |
| `GET` | `/api/v1/users/me` | [Profile](./03-user-profile.md#1-get-profile) |
| `PATCH` | `/api/v1/users/me` | [Profile](./03-user-profile.md#2-update-profile) |
| `POST` | `/api/v1/users/me/avatar` | [Profile](./03-user-profile.md#3-upload-avatar) |
| `POST` | `/api/v1/media/upload-intent` | [Media](./04-media-upload.md#1-upload-intent) |
| `POST` | `/api/v1/media/confirm` | [Media](./04-media-upload.md#2-upload-confirm) |
| `GET` | `/api/v1/gallery` | [Gallery](./05-gallery.md#1-list-gallery) |
| `GET` | `/api/v1/gallery/{photo_id}` | [Gallery](./05-gallery.md#2-photo-detail) |
| `PATCH` | `/api/v1/gallery/{photo_id}/pin` | [Gallery](./05-gallery.md#3-pinunpin-photo) |
| `DELETE` | `/api/v1/gallery/{photo_id}` | [Gallery](./05-gallery.md#4-delete-photo) |
| `GET` | `/api/v1/gallery/{photo_id}/download` | [Gallery](./05-gallery.md#5-download-photo) |
| `GET` | `/api/v1/gallery/{photo_id}/share` | [Gallery](./05-gallery.md#6-share-photo) |
| `POST` | `/api/v1/assets/custom` | [Assets](./06-assets.md#4-upload-custom-asset) |

---

## Changelog

| Tanggal | Versi | Perubahan |
|---------|-------|-----------|
| 24 Okt 2026 | v1.0.0 | Initial API Contract — 19 endpoints |
