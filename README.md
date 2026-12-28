# ExploreSumedang V3.1.1

ExploreSumedang adalah proyek Ujian Akhir Semester (UAS) mata kuliah **Pemrograman Berbasis Web** di **Universitas Sebelas April**. Aplikasi web ini membantu pengunjung menemukan destinasi wisata, kuliner, oleh-oleh, dan kerajinan di Sumedang serta melihat informasi usaha lokal yang tersedia.

**Pembaruan V3.1.1 · 27 Desember 2026.** Source rilis disinkronkan ke GitHub pada 28 Desember 2026. ExploreSumedang V3.1.1 menambahkan pengelolaan kontak publik, kotak masuk pengaduan admin, serta Sampah dan pemulihan produk. [Buka website production](https://exploresumedang.alwaysdata.net/).

## Fitur yang sudah tersedia

- Beranda, halaman kategori, dan halaman Tentang dengan navigasi responsif.
- Katalog dan detail destinasi wisata serta UMKM. Katalog menampilkan data berstatus publik dan menyediakan pencarian, filter kategori, serta paginasi sesuai halaman. Detail dapat menampilkan galeri, lokasi, dan informasi operasional yang tersedia.
- Registrasi pengguna, login, logout, pembatasan akses berdasarkan peran, dan dashboard admin serta mitra.
- Pengajuan mitra dengan verifikasi email OTP melalui SMTP, peninjauan oleh admin, dan pengelolaan profil, jam, galeri, serta produk usaha milik mitra.
- Master data katalog, review hak foto, publikasi batch dengan dry run dan checksum, serta rollback dengan jurnal bertanda tangan.
- Rating dan ulasan pengunjung dengan moderasi admin.
- Kontak publik yang dapat diperbarui admin; pengaduan pengunjung dan mitra disimpan privat dengan isi sensitif terenkripsi. Admin dapat memfilter sumber/status, memperbarui status, dan membuka aplikasi email atau WhatsApp untuk membalas secara manual.
- Produk dapat diarsipkan atau dipindahkan ke Sampah (soft delete). Produk yang dipulihkan kembali menjadi draf, bukan langsung terbit.
- Foto profil admin dan mitra serta pengelolaan quick prompt Bino AI oleh admin. Tombol tindakan detail pada mobile dan pintasan Bino publik mengikuti viewport.
- Bino AI mencari kandidat dari katalog publik, menerima pertanyaan bahasa Indonesia, memvalidasi pilihan Gemini, serta memakai fallback katalog saat provider gagal atau dinonaktifkan.

## Dokumen rilis

- [Catatan rilis, alur pengguna, dan bukti QA V3.1.1](docs/RELEASE-V3.1.1.md)
- [ERD dan inventaris 23 tabel V3.1.1](docs/ERD-V3.1.1.md)
- [Skenario uji black-box V3.1.1](docs/UAS-BLACK-BOX-V3.1.1.csv)
- [Laporan final UAS V3.0.8A (arsip historis)](docs/UAS-FINAL.md)
- [Pengujian black-box V3.0.8A](docs/UAS-BLACK-BOX.csv) · [Skenario demonstrasi lama](docs/UAS-DEMO.md)
- [Spesifikasi kebutuhan](docs/PRD.md) · [Spesifikasi desain V2](docs/DESIGN.md)

**Regresi V3.1.1:** [GitHub Actions](https://github.com/deniwid24/ExploreSumedang/actions/runs/52232835623) mencatat 524 tes dan 6.532 assertion lulus (SQLite terisolasi) serta build frontend berhasil.

Branch source terbaru: [`release/v3.1.1`](https://github.com/deniwid24/ExploreSumedang/tree/release/v3.1.1). Riwayat `redesign/ui-ux-v2`, `improvement/ui-ux-v3.1.0`, dan tag `v3.0.8a-uas-final-20261214` tetap dipertahankan.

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

Request browser melewati route dan middleware Laravel, lalu controller membaca atau memperbarui model Eloquent. Blade merender tampilan dan Vite membundel aset. Media galeri berada pada disk privat dan disajikan melalui endpoint yang memeriksa visibilitas katalog. OTP memakai SMTP. Bino mengolah pesan lokal dan mengirim fakta katalog terbatas ke provider Gemini saat diaktifkan. [Diagram arsitektur V3.0.8A (arsip)](docs/UAS-FINAL.md#arsitektur) · [ERD V3.1.1](docs/ERD-V3.1.1.md)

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

Versi V3.1.1 memakai 23 migration dan 23 tabel pada MariaDB production menurut hasil pemeriksaan deployment. Selalu jalankan pengujian di salinan lokal dengan database terisolasi, bukan pada production. Hasil pengujian per checkpoint tercatat pada [catatan rilis](docs/RELEASE-V3.1.1.md).

Suite integrasi MySQL bersifat opsional. Salin `.env.mysql-testing.example` menjadi `.env.mysql-testing`, isi password akun pengujian secara lokal, lalu jalankan suite hanya pada skema pengujian khusus dengan hak akses terbatas.

```bash
php vendor/bin/phpunit -c phpunit.mysql.xml
```
