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
