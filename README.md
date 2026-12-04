# ExploreSumedang

ExploreSumedang adalah proyek Ujian Akhir Semester (UAS) mata kuliah **Pemrograman Berbasis Web** di **Universitas Sebelas April**. Aplikasi web ini membantu pengunjung menemukan destinasi wisata, kuliner, oleh-oleh, dan kerajinan di Sumedang serta melihat informasi usaha lokal yang tersedia.

Proyek ini mengembangkan katalog berbasis data dengan antarmuka responsif. Katalog membantu pengunjung menemukan informasi lokasi, jam operasional, harga, dan kontak usaha ketika data tersebut tersedia. Alur pengajuan mitra disiapkan untuk mendukung pengelolaan informasi usaha pada tahap berikutnya.

## Fitur yang sudah tersedia

- Beranda, halaman kategori, dan halaman Tentang dengan navigasi responsif.
- Katalog dan detail destinasi wisata serta UMKM. Katalog menampilkan data berstatus publik dan menyediakan pencarian, filter kategori, serta paginasi sesuai halaman. Detail dapat menampilkan galeri, lokasi, dan informasi operasional yang tersedia.
- Pendaftaran akun pengguna, login, logout, dan halaman akun atau dashboard dasar sesuai peran pengguna, admin, dan mitra.
- Pengajuan mitra dengan status awal menunggu peninjauan dan verifikasi email melalui kode OTP. Pengajuan perlu diaktifkan melalui konfigurasi dengan syarat yang valid dan kategori yang memenuhi ketentuan. Pengiriman OTP nyata memerlukan konfigurasi mailer yang sesuai.
  [Panduan persetujuan kebijakan, HTTPS lokal, dan SMTP](docs/V2.9A-PARTNER-REGISTRATION.md).
- Pratinjau antarmuka Bino AI untuk pengembangan dan demonstrasi lokal.

## Status pengembangan

Proyek berada pada tahap progres UAS. Alur persetujuan pengajuan mitra, penetapan kepemilikan usaha atau destinasi, serta dashboard operasional admin dan mitra masih dalam pengembangan. Pengelolaan katalog oleh admin dan mitra, produk atau menu, rating dan moderasi ulasan, laporan, serta layanan percakapan Bino AI masih tercantum dalam rencana pengembangan. Rincian tersedia di [dokumen kebutuhan produk](docs/PRD.md) dan [spesifikasi desain](docs/DESIGN.md).

| Branch | Cakupan |
| --- | --- |
| `main` | Baseline aplikasi sebelum redesign V2, termasuk katalog, autentikasi berbasis peran, pengajuan mitra, dan verifikasi email OTP. |
| `redesign/ui-ux-v2` | Branch aktif progres UAS dengan fondasi desain V2, tata letak responsif, dan pembaruan halaman publik, katalog, serta halaman detail. |

## Teknologi

- PHP 8.5 dan Laravel 13 dengan Blade serta Eloquent ORM.
- SQLite atau MySQL untuk penyimpanan lokal. Suite pengujian standar memakai SQLite dalam memori.
- JavaScript, CSS, Tailwind CSS 4, Vite 8, dan npm untuk aset antarmuka.
- Composer untuk dependensi PHP dan PHPUnit 12 untuk pengujian.

## Struktur aplikasi

| Lokasi | Isi |
| --- | --- |
| `app/Http/` | Controller, validasi request, dan middleware. |
| `app/Models/` | Model Eloquent dan relasi data. |
| `routes/` | Rute web dan perintah konsol. |
| `resources/` | Template Blade, JavaScript, CSS, font, dan aset desain. |
| `public/` | Titik masuk web dan aset publik. |
| `database/` | Migration, factory, dan seeder. |
| `tests/` | Suite unit, fitur, dan integrasi MySQL terpisah. |
| `docs/` | Spesifikasi kebutuhan produk dan desain V2. |

## Instalasi lokal

Siapkan PHP 8.5, Composer, ekstensi `pdo_sqlite` untuk SQLite dan pengujian, serta `pdo_mysql` jika memakai MySQL. Vite memerlukan Node.js 20.19+ pada seri 20 atau Node.js 22.12 ke atas.

Pada salinan baru, jalankan perintah berikut dari root proyek.

```bash
composer install
npm ci
cp .env.example .env
php artisan key:generate --no-interaction
```

Di PowerShell, gunakan `Copy-Item .env.example .env` untuk menyalin konfigurasi dan `npm.cmd` jika eksekusi skrip PowerShell dibatasi.

### Database

**SQLite.** Pertahankan `DB_CONNECTION=sqlite` dari `.env.example`. Buat berkas kosong `database/database.sqlite` jika belum ada.

```bash
php -r "if (!file_exists('database/database.sqlite')) { touch('database/database.sqlite'); }"
```

**MySQL.** Siapkan skema dan akun pengembangan lokal tersendiri. Aktifkan pengaturan MySQL pada `.env` yang disalin dari template. Isi `DB_CONNECTION=mysql`, `DB_HOST`, `DB_PORT`, `DB_DATABASE`, `DB_USERNAME`, dan `DB_PASSWORD` sesuai lingkungan lokal. Simpan nilai kredensial di `.env` lokal yang diabaikan Git.

Setelah memastikan koneksi mengarah ke database pengembangan lokal, siapkan skema.

```bash
php artisan migrate --no-interaction
```

Untuk demonstrasi lokal, seeder katalog berikut mengisi contoh destinasi dan usaha pada database pengembangan.

```bash
php artisan db:seed --class=DestinationSeeder --no-interaction
php artisan db:seed --class=UmkmSeeder --no-interaction
```

### Menjalankan aplikasi dan Vite

Jalankan server Laravel pada terminal pertama.

```bash
php artisan serve --host=127.0.0.1 --no-interaction
```

Jalankan Vite pada terminal kedua untuk memuat perubahan aset saat pengembangan.

```bash
npm run dev
```

Buka `http://127.0.0.1:8000`. Untuk memakai aset hasil build, jalankan `npm run build` dan gunakan server Laravel. Build dengan cache font kosong memerlukan akses ke penyedia font yang dikonfigurasi pada Vite.

## Pengujian terisolasi

Aktifkan `pdo_sqlite` dan siapkan aset Vite dengan `npm run build`. Jalankan suite standar dengan konfigurasi aplikasi tanpa cache.

```bash
php vendor/bin/phpunit
```

`phpunit.xml` menggunakan SQLite `:memory:`, cache dan sesi `array`, mailer `array`, serta antrean sinkron. Pengujian memakai skema dan data sementara. Gunakan terminal tanpa variabel lingkungan mailer, antrean, atau layanan eksternal yang mengubah konfigurasi pengujian.

Suite integrasi MySQL bersifat opsional. Salin `.env.mysql-testing.example` menjadi `.env.mysql-testing`, isi password akun pengujian secara lokal, lalu jalankan suite hanya pada skema pengujian khusus dengan hak akses terbatas.

```bash
php vendor/bin/phpunit -c phpunit.mysql.xml
```
