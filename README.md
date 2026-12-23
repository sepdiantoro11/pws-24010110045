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
