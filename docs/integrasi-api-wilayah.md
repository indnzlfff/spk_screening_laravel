# Integrasi API Data Wilayah untuk Form Pendaftaran

## Ringkasan

Form pendaftaran memuat pilihan Provinsi, Kabupaten/Kota, Kecamatan, Kelurahan/Desa, dan Kode Pos secara bertingkat. Browser meminta data referensi ke API internal Laravel. Laravel mengambil data dari EMSIFA API Wilayah Indonesia v2, menormalkan respons, lalu menyimpan respons di cache server selama 24 jam. Browser hanya mengirim kode wilayah yang dipilih; data identitas anak dan keluarga tidak diteruskan ke penyedia.

## Arsitektur

```text
Browser: formulir pendaftaran
  | GET JSON same-origin
  v
Laravel API internal: /api/v1/regions/*
  | validasi kode, throttle, cache 24 jam, timeout
  v
EMSIFA API Wilayah Indonesia v2
  | data wilayah JSON
  v
Laravel menormalisasi { id, name, postal_code }
  | JSON
  v
Browser mengisi dropdown wilayah dan kode pos
```

Kode pos ditampilkan sebagai pilihan dropdown setelah kelurahan/desa dipilih. Jika kode pos tidak tersedia dari sumber, dropdown tidak mengarang nilai. Kegagalan pemuatan data wilayah ditangani dengan pesan yang aman dan fallback isian alamat manual pada form.

## Dokumentasi API

Semua endpoint internal memakai `GET`, menerima header `Accept: application/json`, dan tidak membutuhkan body, autentikasi, atau API key. Respons sukses memakai bentuk `{ "data": [...], "meta": {...} }`.

| Endpoint internal | Method | Parameter | Kegunaan |
|---|---|---|---|
| `/api/v1/regions/provinces` | GET | Tidak ada | Daftar provinsi |
| `/api/v1/regions/provinces/{provinceId}/regencies` | GET | `provinceId`: 2-10 digit, contoh `35` | Daftar kabupaten/kota |
| `/api/v1/regions/regencies/{regencyId}/districts` | GET | `regencyId`: kode berjenjang, contoh `35.14` | Daftar kecamatan |
| `/api/v1/regions/districts/{districtId}/villages` | GET | `districtId`: kode berjenjang, contoh `35.14.16` | Daftar kelurahan/desa dan kode pos |

Segmen kode bertingkat menerima 2-10 digit per segmen dan maksimal empat segmen yang dipisahkan titik. ID bertitik dipertahankan apa adanya ketika diteruskan ke EMSIFA.

### Contoh permintaan

```http
GET http://127.0.0.1:8000/api/v1/regions/provinces
Accept: application/json
```

```http
GET http://127.0.0.1:8000/api/v1/regions/regencies/35.14/districts
Accept: application/json
```

### Contoh JSON sukses

```json
{
  "data": [
    { "id": "35", "name": "Jawa Timur", "postal_code": null }
  ],
  "meta": {
    "source": "EMSIFA API Wilayah Indonesia v2",
    "level": "province"
  }
}
```

### Contoh JSON gagal

Jika penyedia gagal atau bentuk datanya tidak valid, Laravel mengembalikan HTTP `503` dengan pesan aman:

```json
{
  "message": "Data wilayah sementara tidak tersedia. Silakan isi alamat secara manual."
}
```

Kode yang melanggar format ditolak oleh route dan menghasilkan `404` tanpa memanggil penyedia. Batas permintaan yang terlampaui menghasilkan `429`.

## Penyedia eksternal

- Base URL: `https://www.emsifa.com/api-wilayah-indonesia/v2`
- Contoh path: `/provinces.json`, `/regencies/35.json`, `/districts/35.14.json`, `/villages/35.14.16.json`
- Method: `GET`
- Autentikasi: tidak diperlukan
- Referensi: [EMSIFA API Wilayah Indonesia](https://www.emsifa.com/api-wilayah-indonesia/)

## Keamanan dan penanganan error

- Integrasi hanya mengirim kode wilayah referensi. Nama anak, NIK, nomor HP, alamat lengkap, dan jawaban screening tidak dikirim ke EMSIFA.
- Base URL ditetapkan di konfigurasi server melalui `INDONESIA_REGIONS_API_BASE_URL`; klien tidak dapat memberi URL tujuan sendiri.
- Parameter wilayah divalidasi dan dibatasi pada pola kode angka bertingkat.
- Timeout koneksi default 3 detik dan timeout total 8 detik mencegah permintaan menggantung.
- Cache server 24 jam mengurangi trafik eksternal dan membuat pilihan wilayah lebih responsif.
- Endpoint read-only dibatasi 60 permintaan per menit.
- Respons penyedia dinormalisasi dan divalidasi. Detail internal exception tidak diberikan ke browser; log hanya mencatat tingkat wilayah dan kelas exception.
- Saat penyedia gagal, API internal mengembalikan `503`; form tetap memiliki fallback alamat manual. Kode pos hanya dapat dipilih dari daftar yang tersedia dan tidak ditebak.
- Untuk hosting publik, jalankan aplikasi melalui HTTPS dan simpan konfigurasi rahasia di environment server.

Konfigurasi contoh di `.env.example`:

```dotenv
INDONESIA_REGIONS_API_BASE_URL=https://www.emsifa.com/api-wilayah-indonesia/v2
INDONESIA_REGIONS_API_TIMEOUT=8
INDONESIA_REGIONS_API_CONNECT_TIMEOUT=3
INDONESIA_REGIONS_API_CACHE_MINUTES=1440
```

## Pengujian dan demonstrasi

Perintah pengujian:

```powershell
php artisan test --filter=RegionApiTest
```

Pengujian memakai `Http::fake()`, sehingga hasil otomatis tidak bergantung pada koneksi internet atau mengubah database.

| No. | Skenario | Hasil yang diharapkan | Hasil bukti |
|---|---|---|---|
| 1 | Meminta daftar provinsi valid dua kali | JSON ternormalisasi `200`; respons kedua menggunakan cache | Lulus |
| 2 | Meminta daftar kabupaten dengan kode tidak valid | `404`; tidak ada panggilan ke penyedia | Lulus |
| 3 | Meminta kecamatan dengan kode kabupaten bertitik `35.14` | Kode diteruskan dengan benar; JSON `200` | Lulus |
| 4 | Penyedia membalas `502` | API internal memberi `503` dan pesan aman untuk fallback | Lulus |

**Hasil eksekusi yang dilampirkan:** 4 pengujian lulus dengan 16 assertion. Angka ini berdasarkan tangkapan layar terminal yang diberikan pemilik proyek. Demonstrasi browser juga menunjukkan endpoint daftar provinsi dan pilihan alamat Jawa Timur > Kabupaten Pasuruan > Kraton > Tambakrejo > kode pos 67151.

Screenshot bukti terbaru (27 November 2026) disimpan di `docs/bukti-api/revisi-2026-11-27/`:

1. `01-form-wilayah-terpilih.png` - pilihan Provinsi sampai Kode Pos pada formulir.
2. `02-api-provinsi.json.png` - respons endpoint provinsi lokal.
3. `03-pengujian-region-api.png` - hasil empat skenario otomatis lulus.
4. `04-respons-villages-kode-pos.png` - respons daftar kelurahan/desa beserta `postal_code`.

Screenshot formulir dipotong agar data identitas dan alamat rinci tidak masuk ke dokumen. Screenshot Network juga tidak menyertakan URL draft pendaftaran.

## Prompt AI, hasil analisis, dan verifikasi mandiri

**Prompt yang digunakan**

> Tinjau integrasi pemilihan wilayah pada formulir Laravel ini. Rancang API internal read-only yang menjadi perantara ke EMSIFA API Wilayah Indonesia v2. Pertahankan pilihan alamat bertingkat, batasi kode wilayah, gunakan timeout dan cache, jangan mengirim data pribadi ke provider, sediakan fallback isian manual saat provider gagal, dan siapkan pengujian untuk respons sukses, parameter tidak valid, kode wilayah berjenjang, dan kegagalan provider.

**Hasil analisis AI**

API perantara Laravel menjaga komunikasi browser tetap same-origin dan menyeragamkan respons penyedia. Validasi mencegah kode yang tidak sesuai dikirim ke luar, cache menekan permintaan berulang, timeout membatasi waktu tunggu, dan respons aman membantu form menangani gangguan provider.

**Verifikasi mandiri**

Implementasi diperiksa terhadap route, service, controller, dan form. Empat endpoint menggunakan kode induk yang sesuai; respons dinormalisasi ke `id`, `name`, dan `postal_code`; kode bertitik seperti `35.14` didukung; nilai kode pos diambil dari pilihan wilayah; dan error provider menghasilkan `503` tanpa detail internal. Tangkapan layar terminal membuktikan 4 tes dan 16 assertion lulus. Bukti browser memperlihatkan JSON provinsi dan kode pos `67151` yang dipilih dari dropdown.

## Menjalankan demonstrasi lokal

Di folder proyek Laravel:

```powershell
php artisan serve
```

Kemudian buka `http://127.0.0.1:8000/api/v1/regions/provinces` untuk melihat respons JSON, atau `http://127.0.0.1:8000/pendaftaran` untuk mencoba pilihan wilayah dan kode pos. Jalankan perintah tes di atas untuk mengulang skenario otomatis.

## Status deployment dan repositori

Integrasi ini dibuktikan berjalan di lingkungan lokal `localhost:8000`, sesuai opsi simulasi lokal/staging pada tugas. Belum ada klaim domain publik atau HTTPS produksi. Repositori proyek: [GitHub - spk_screening_laravel](https://github.com/indnzlfff/spk_screening_laravel). File `.env` lokal tidak dibagikan; konfigurasi contoh yang aman tersedia di `.env.example`.