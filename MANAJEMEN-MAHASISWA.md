# KampusData — Manajemen Data Mahasiswa

Aplikasi Laravel untuk mengelola NIM, nama, email, program studi, angkatan, status akademik, telepon, dan alamat mahasiswa.

## Menjalankan proyek

Dari folder proyek, jalankan:

```powershell
php artisan migrate
npm.cmd run build
php artisan serve
```

Buka http://127.0.0.1:8000. Halaman utama dan `/mahasiswa` menampilkan direktori mahasiswa. Gunakan **Tambah mahasiswa** untuk memasukkan data pertama. Data disimpan di database yang dikonfigurasi dalam `.env` (saat ini SQLite).

Jika dependensi belum tersedia, jalankan `composer install` dan `npm.cmd install` terlebih dahulu. Untuk instalasi baru, salin `.env.example` ke `.env` dan jalankan `php artisan key:generate`.

## Fitur

- Dashboard jumlah mahasiswa, mahasiswa aktif, program studi, dan mahasiswa lulus.
- Tambah dan edit data; NIM dan email wajib unik.
- Konfirmasi sebelum menghapus data.
- Pencarian nama, NIM, email, dan program studi, serta filter status.
- Pagination 10 mahasiswa per halaman dengan filter tetap tersimpan.
- Validasi server, proteksi CSRF, dan escaping output Blade.
- Tampilan responsif, pesan sukses, dan pesan validasi.

Database awal dibiarkan kosong, tanpa data mahasiswa fiktif. Migrasi menambah tabel baru tanpa menghapus tabel yang ada. Template portofolio lama tetap tersedia sebagai berkas, tetapi tidak lagi digunakan oleh halaman utama.

## Pengujian

```powershell
php artisan test
```

Tes fitur menggunakan SQLite dalam memori sehingga tidak mengubah data aplikasi.

## Batas penggunaan

Aplikasi ini disiapkan untuk penggunaan lokal dan belum memiliki autentikasi atau pembatasan hak akses. Jangan gunakan untuk menyimpan data pribadi mahasiswa pada server publik sebelum menambahkan login dan otorisasi.
