# Webservice REST API Wilayah

Proyek Tugas 1 & 2 Pemrograman Web Service (Laravel 13).

## Identitas Mahasiswa

- **Nama:** Dwi Sepdiantoro
- **NIM:** 24010110045

## Perhitungan Nomor Provinsi

Berdasarkan ketentuan soal:

- Rumus: `Nomor provinsi = (dua digit terakhir NIM mod 38) + 1`
- Dua digit terakhir NIM `24010110045`: `45`
- Perhitungan: `(45 mod 38) + 1 = 7 + 1 = 8`
- Hasil: **Nomor 8 — Kode Wilayah `18` — Provinsi Lampung** (kode di `ProvinceSeeder`: `LAMPUNG`)

## Daftar Endpoint

### City (`/api/cities`)

| Method | URL | Keterangan | Status |
| --- | --- | --- | --- |
| GET | `/api/cities` | Daftar kota (paginasi 10/halaman, urut `code`) | 200 |
| GET | `/api/provinces/{province}/cities` | Daftar kota di satu provinsi (paginasi 10/halaman, urut `code`) | 200 / 404 |
| GET | `/api/cities/{city}` | Detail kota beserta data induk (`province`) | 200 / 404 |
| POST | `/api/cities` | Tambah kota baru | 201 / 422 |
| PUT / PATCH | `/api/cities/{city}` | Ubah data kota (`PUT` wajib lengkap, `PATCH` boleh sebagian) | 200 / 422 / 404 |
| DELETE | `/api/cities/{city}` | Hapus kota (soft delete) | 204 / 404 |

> Catatan: `DELETE /api/provinces/{province}` mengembalikan status **409** (`Province still has cities.`) apabila provinsi masih memiliki data kota.

### District (`/api/districts`)

| Method | URL | Keterangan | Status |
| --- | --- | --- | --- |
| GET | `/api/districts` | Daftar kecamatan (paginasi 10/halaman, urut `code`) | 200 |
| GET | `/api/cities/{city}/districts` | Daftar kecamatan di satu kota (paginasi 10/halaman, urut `code`) | 200 / 404 |
| GET | `/api/districts/{district}` | Detail kecamatan beserta data induk (`city`) | 200 / 404 |
| POST | `/api/districts` | Tambah kecamatan baru | 201 / 422 |
| PUT / PATCH | `/api/districts/{district}` | Ubah data kecamatan (`PUT` wajib lengkap, `PATCH` boleh sebagian) | 200 / 422 / 404 |
| DELETE | `/api/districts/{district}` | Hapus kecamatan (soft delete) | 204 / 404 |

> Catatan: `DELETE /api/cities/{city}` mengembalikan status **409** (`City still has districts.`) apabila kota masih memiliki data kecamatan.

## Tugas 3 — Autentikasi JWT, Hak Akses, dan Restore

### Tabel Hak Akses

| Endpoint | Tanpa Token | `user` | `operator` | `admin` |
| --- | --- | --- | --- | --- |
| `GET` semua endpoint `provinces`, `cities`, `districts` | 401 | 200 | 200 | 200 |
| `POST`, `PUT`, `PATCH`, `DELETE /api/provinces` | 401 | 403 | 403 | Diizinkan |
| `POST`, `PUT`, `PATCH`, `DELETE /api/cities` dan `/api/districts` | 401 | 403 | Diizinkan | Diizinkan |
| `POST /api/cities/{id}/restore` dan `/api/districts/{id}/restore` | 401 | 403 | 403 | Diizinkan |

### Akun Uji (`UserSeeder`)

| Email | Password | Role |
| --- | --- | --- |
| `admin@example.com` | `admin123` | `admin` |
| `operator@example.com` | `operator123` | `operator` |
| `user@example.com` | `user123` | `user` |

### Endpoint Restore

| Method | URL | Keterangan | Status |
| --- | --- | --- | --- |
| POST | `/api/cities/{id}/restore` | Memulihkan kota yang terhapus (khusus `admin`) | 200 / 401 / 403 / 404 / 409 |
| POST | `/api/districts/{id}/restore` | Memulihkan kecamatan yang terhapus (khusus `admin`) | 200 / 401 / 403 / 404 / 409 |

### Contoh Respons Restore

#### Berhasil (`200 OK`) — `POST /api/cities/5/restore`

```json
{
    "data": {
        "id": 5,
        "province_id": 4,
        "code": "99.99",
        "name": "Kota Uji",
        "created_at": "2026-12-23T08:00:00.000000Z",
        "updated_at": "2026-12-23T08:01:00.000000Z"
    }
}
```

#### Ditolak (`409 Conflict`) — `POST /api/cities/5/restore` (ketika provinsi induk terhapus)

```json
{
    "message": "Province is deleted."
}
```

#### Ditolak (`409 Conflict`) — `POST /api/districts/9/restore` (ketika kota induk terhapus)

```json
{
    "message": "City is deleted."
}
```

## Tugas 4 — Audit Log, Dokumentasi API, dan Pengujian Otomatis

### Ringkasan Implementasi
- **Channel Audit Log (`config/logging.php`)**: channel `audit` (`daily`, `storage/logs/audit.log`, formatter `Monolog\Formatter\JsonFormatter`, retensi `LOG_AUDIT_DAYS=90`).
- **Observer (`app/Observers/AuditObserver.php`)**: dipasang pada model `Province`, `City`, dan `District` dengan `#[ObservedBy(AuditObserver::class)]` untuk event `created`, `updated`, `deleted`, dan `restored` (mengecualikan `id`, `created_at`, `updated_at`, `deleted_at`; `restore()` menulis tepat 1 baris `*.restored`).
- **Seeder (`ProvinceSeeder`, `CitySeeder`, `DistrictSeeder`)**: menggunakan `WithoutModelEvents` agar proses seeding tidak menulis ke audit log.
- **Dokumentasi OpenAPI (`config/scramble.php`, `api.json`)**: seluruh endpoint `Auth`, `Province`, `City`, dan `District` terdokumentasi di `/docs/api` dan diekspor ke `api.json`.

### Contoh Baris Audit Log (`city.updated`)

```json
{"message":"city.updated","context":{"user_id":2,"id":4,"changes":{"name":{"old":"Kota Metro","new":"Kota Metro Baru"}}},"level":200,"level_name":"INFO","channel":"local","datetime":"2026-12-30T05:03:45.436364+00:00","extra":{"request_id":"e5fafe6e-fec6-43d9-9212-3f3fd3c45c39"}}
```

### Pengujian Otomatis (`php artisan test`)
- Total test lulus: **45 passed (415 assertions)** (mencakup `AuthTest`, `ProvinceApiTest`, `CityApiTest`, `DistrictApiTest`, `RestoreTest`, `AuditLogTest`, `ApiLoggingTest`, `JwtAuthTest`, dan `RegionAuthorizationTest`).

![Output php artisan test](docs/tugas-4-test.png)
