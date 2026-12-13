# ExploreSumedang V3.0.8A

ExploreSumedang adalah proyek Ujian Akhir Semester (UAS) mata kuliah **Pemrograman Berbasis Web** di **Universitas Sebelas April**. Aplikasi web ini membantu pengunjung menemukan destinasi wisata, kuliner, oleh-oleh, dan kerajinan di Sumedang serta melihat informasi usaha lokal yang tersedia.

**Rilis final UAS · 14 Desember 2026.** Katalog publik memuat 5 destinasi dan 11 UMKM dengan sampul berlabel ilustrasi kategori. Sebanyak 19 produk ditahan sebagai draf dan 2 menu tanpa satuan tetap tercatat pada daftar sumber privat. [Buka website production](https://exploresumedang.alwaysdata.net/)

## Fitur yang sudah tersedia

- Beranda, halaman kategori, dan halaman Tentang dengan navigasi responsif.
- Katalog dan detail destinasi wisata serta UMKM. Katalog menampilkan data berstatus publik dan menyediakan pencarian, filter kategori, serta paginasi sesuai halaman. Detail dapat menampilkan galeri, lokasi, dan informasi operasional yang tersedia.
- Registrasi pengguna, login, logout, pembatasan akses berdasarkan peran, dan dashboard admin serta mitra.
- Pengajuan mitra dengan verifikasi email OTP melalui SMTP, peninjauan oleh admin, dan pengelolaan profil, jam, galeri, serta produk usaha milik mitra.
- Master data katalog, review hak foto, publikasi batch dengan dry run dan checksum, serta rollback dengan jurnal bertanda tangan.
- Rating dan ulasan pengunjung dengan moderasi admin.
- Bino AI mencari kandidat dari katalog publik, menerima pertanyaan bahasa Indonesia, memvalidasi pilihan Gemini, serta memakai fallback katalog saat provider gagal atau dinonaktifkan.

## Dokumen rilis

- [Laporan final UAS, arsitektur, dan status production](docs/UAS-FINAL.md)
- [Pengujian black-box rilis final](docs/UAS-BLACK-BOX.csv)
- [Skenario demonstrasi dan daftar screenshot](docs/UAS-DEMO.md)
- [Spesifikasi kebutuhan dan desain](docs/PRD.md) · [Spesifikasi desain V2](docs/DESIGN.md)

Source rilis disiapkan pada branch `redesign/ui-ux-v2` dengan tag `v3.0.8a-uas-final-20261214`.

## Teknologi

- PHP 8.5 dan Laravel 13.46 dengan Blade serta Eloquent ORM.
- MariaDB pada production. SQLite dan MySQL/MariaDB lokal tersedia untuk pengembangan dan pengujian terisolasi.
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

Request browser melewati route dan middleware Laravel, lalu controller membaca atau memperbarui model Eloquent. Blade merender tampilan dan Vite membundel aset. Media galeri berada pada disk privat dan disajikan melalui endpoint yang memeriksa visibilitas katalog. OTP memakai SMTP. Bino mengolah pesan lokal dan mengirim fakta katalog terbatas ke provider Gemini saat diaktifkan. [Diagram arsitektur dan relasi data](docs/UAS-FINAL.md#arsitektur)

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

Buka `http://127.0.0.1:8000`. Untuk memakai aset hasil build, jalankan `npm run build` dan gunakan server Laravel. Build dengan cache font kosong memerlukan akses ke penyedia font yang dikonfigurasi pada Vite. Konfigurasi production tetap dikelola di hosting. Salinan source memakai `.env.example`; integrasi Gemini dan SMTP bersifat opsional di lokal. [Panduan OTP dan SMTP](docs/V2.9A-PARTNER-REGISTRATION.md)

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
