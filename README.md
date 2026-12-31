<p align="center">
  <img src="docs/ui-ux/assets/fti-unsap.png" height="68" alt="Fakultas Teknologi Informasi UNSAP">
  &nbsp;&nbsp;&nbsp;
  <img src="public/images/home/logo.png" height="72" alt="ExploreSumedang">
</p>

# ExploreSumedang V3.1.2

**Panduan wisata dan UMKM Kabupaten Sumedang** · Kelompok 3 · Informatika IF-5B · Universitas Sebelas April

[![Pengujian otomatis branch rilis](https://github.com/deniwid24/ExploreSumedang/actions/workflows/v311-regression.yml/badge.svg?branch=release%2Fv3.1.1)](https://github.com/deniwid24/ExploreSumedang/actions/workflows/v311-regression.yml)

[Buka website](https://exploresumedang.alwaysdata.net/) · [Panduan pengguna](docs/user-guide/PANDUAN-PENGGUNA-V3.1.2.md) · [Instalasi lokal](#instalasi-lokal) · [Dokumen dan hasil uji](#dokumen-dan-hasil-uji) · [Riwayat kontribusi](https://github.com/deniwid24/ExploreSumedang/commits/release/v3.1.1/)

Pengunjung dapat mencari destinasi, kuliner, oleh-oleh dan kerajinan, lalu memeriksa lokasi, harga dan kontak pengelola. Mitra mengelola informasi usaha dan produk. Admin meninjau pengajuan, mengatur penerbitan katalog dan menindaklanjuti pengaduan.

## Mencoba aplikasi

| Peran | Mulai di | Contoh aktivitas |
| --- | --- | --- |
| Pengunjung | [Wisata](https://exploresumedang.alwaysdata.net/wisata), [UMKM](https://exploresumedang.alwaysdata.net/umkm) atau [Bino AI](https://exploresumedang.alwaysdata.net/bino-ai) | Cari tempat, buka detail, lihat rute dan baca ulasan. |
| Mitra | [Daftar Mitra](https://exploresumedang.alwaysdata.net/daftar-mitra) atau [Masuk Mitra](https://exploresumedang.alwaysdata.net/login) | Verifikasi email, tunggu persetujuan, lengkapi profil dan kelola produk. |
| Administrator | [Masuk admin](https://exploresumedang.alwaysdata.net/admin/login) | Tinjau pengajuan, terbitkan profil, moderasi ulasan dan kelola pengaduan. |

Gunakan akun uji yang disediakan tim secara terpisah untuk demonstrasi. Lakukan latihan yang mengubah atau menghapus data di lingkungan uji.

### Yang baru di V3.1.2

- **Wisata.** Pilih kategori Wisata saat mendaftar untuk menawarkan tiket, paket kunjungan atau wahana. Setelah disetujui, profil masih berupa draf. Admin menerbitkan profil melalui **Data Wisata**. Mitra menerbitkan paket melalui **Produk Wisata**. Pengunjung dapat mencari nama tempat atau paket di [katalog Wisata](https://exploresumedang.alwaysdata.net/wisata).
- **Lupa kata sandi.** Pengguna dan mitra dapat [meminta tautan pemulihan](https://exploresumedang.alwaysdata.net/lupa-kata-sandi) melalui email. Tautan berlaku 15 menit untuk satu kali penggunaan. Setelah kata sandi disimpan, sesi lama berakhir dan pemilik akun perlu masuk kembali. Akun admin dan mitra yang ditangguhkan tidak dapat menggunakan alur ini.

## Tampilan aplikasi

| Beranda dan kategori | Rekomendasi Bino AI |
| --- | --- |
| ![Kolom pencarian dan pilihan kategori](docs/ui-ux/assets/beranda.jpg) | ![Pertanyaan cepat dan rekomendasi Bino AI](docs/ui-ux/assets/bino.jpg) |
| **Dashboard mitra** | **Dashboard admin** |
| ![Profil usaha dan ringkasan produk](docs/ui-ux/assets/mitra.jpg) | ![Ringkasan data dan status publikasi](docs/ui-ux/assets/admin.jpg) |

Tangkapan layar berasal dari SRS kelompok. Data contoh dan susunan menu dapat berbeda pada situs aktif.

## Tim dan kontribusi

UAS Pemrograman Berbasis Web · Fakultas Teknologi Informasi · Semester ganjil 2026/2027 · Dosen pengampu Irfan Fadil, M.Kom.

| Anggota | NIM | Kontribusi | Bukti di GitHub |
| --- | --- | --- | --- |
| Deni Widayat | 240160121020 | Pengembangan aplikasi, integrasi rilis, deployment dan pengujian otomatis | [@deniwid24](https://github.com/deniwid24/ExploreSumedang/commit/2e74532ef00faa890cc99872144e889e6dec274a) · [Alur CI](https://github.com/deniwid24/ExploreSumedang/commit/b2bf6e8f194747fc3042b5d3a342169a8729fddf) |
| Jajang Didin | 240160121050 | Pengembangan antarmuka, pengaduan, foto profil dan pertanyaan cepat Bino AI | [@Cardboxs](https://github.com/deniwid24/ExploreSumedang/commit/bff38c61086be1e812afedd1d5fa1ef917a39240) |
| Muhammad Nurlatif Mulya Zakaria | 240160121086 | Dokumentasi skema basis data, validasi ERD dan evaluasi bukti pengujian | [@lovusdelriot · PR #3](https://github.com/deniwid24/ExploreSumedang/pull/3) |
| Rajiv Malik Fajar | 240160121098 | Evaluasi antarmuka dan panduan pengguna | [@rajivmlkfjr-lab · PR #4](https://github.com/deniwid24/ExploreSumedang/pull/4) |
| Revaliana Indriyani Surachman | 240160121105 | Dokumentasi spesifikasi kebutuhan perangkat lunak kelompok | [@revalianais · PR #1](https://github.com/deniwid24/ExploreSumedang/pull/1) |

## Fitur dalam kode rilis

- Beranda, halaman kategori, dan halaman Tentang dengan navigasi responsif.
- Katalog dan detail destinasi wisata serta UMKM. Katalog menampilkan data berstatus publik dan menyediakan pencarian, filter kategori, serta paginasi sesuai halaman. Detail dapat menampilkan galeri, lokasi, dan informasi operasional yang tersedia.
- Registrasi pengguna, login, logout, pembatasan akses berdasarkan peran, dan dashboard admin serta mitra.
- Pengajuan mitra dengan verifikasi email OTP melalui SMTP, peninjauan oleh admin, dan pengelolaan profil, jam, galeri, serta produk usaha milik mitra.
- Master data katalog, review hak foto, publikasi batch dengan dry run dan checksum, serta rollback dengan jurnal bertanda tangan.
- Rating dan ulasan pengunjung dengan moderasi admin.
- Kontak publik yang dapat diperbarui admin. Pengaduan pengunjung dan mitra disimpan privat dengan isi sensitif terenkripsi. Admin dapat memfilter sumber/status, memperbarui status, dan membuka aplikasi email atau WhatsApp untuk membalas secara manual.
- Produk dapat diarsipkan atau dipindahkan ke Sampah (soft delete). Produk yang dipulihkan kembali menjadi draf, bukan langsung terbit.
- Foto profil admin dan mitra serta pengelolaan quick prompt Bino AI oleh admin. Tombol tindakan detail pada mobile dan pintasan Bino publik mengikuti viewport.
- Bino AI mencari kandidat dari katalog publik, menerima pertanyaan bahasa Indonesia, memvalidasi pilihan Gemini, serta memakai fallback katalog saat provider gagal atau dinonaktifkan.

## Dokumen dan hasil uji

| Dokumen | Kegunaan |
| --- | --- |
| [SRS kelompok (DOCX)](docs/srs/SRS-ExploreSumedang-Kelompok-3.docx) | Kebutuhan fungsional, nonfungsional dan rancangan sistem. |
| [Panduan pengguna](docs/user-guide/PANDUAN-PENGGUNA-V3.1.2.md) | Langkah penggunaan untuk pengunjung, mitra dan admin. |
| [Evaluasi UI/UX](docs/ui-ux/EVALUASI-UI-UX-V3.1.1.md) | Tinjauan antarmuka dan kemudahan penggunaan. |
| [ERD](docs/ERD-V3.1.1.md) · [Validasi basis data](docs/database/VALIDASI-DATABASE-V3.1.1.md) | Relasi, inventaris 23 tabel dan pemeriksaan skema. |
| [Catatan rilis](docs/RELEASE-V3.1.1.md) · [Matriks black-box](docs/UAS-BLACK-BOX-V3.1.1.csv) | Perubahan V3.1.1 dan bukti per skenario. |
| [Evaluasi QA](docs/testing/QA-INDEPENDEN-V3.1.1.md) · [Issue #2](https://github.com/deniwid24/ExploreSumedang/issues/2) | Cakupan pengujian dan tindak lanjut uji manual. |

**Pengujian V3.1.2.** Seluruh 537 tes lulus pada salinan lokal dengan SQLite, termasuk [pemulihan kata sandi](tests/Feature/PasswordRecoveryTest.php) dan [publikasi produk wisata](tests/Feature/PartnerApplicationTest.php). Pengiriman email diuji dengan simulasi SMTP. Lihat [hasil GitHub Actions per commit](https://github.com/deniwid24/ExploreSumedang/actions/workflows/v311-regression.yml) untuk status build dan tes di PHP 8.5.

**Arsip pengujian V3.1.1.** [GitHub Actions](https://github.com/deniwid24/ExploreSumedang/actions/runs/52232835623) mencatat 524 tes otomatis dengan 6.532 pemeriksaan yang lulus di SQLite terisolasi. Build frontend juga berhasil. Angka ini berlaku untuk versi yang diuji pada proses tersebut. Uji manual seperti memilih **Batal** saat menghapus produk dan memeriksa daftar setelah memuat ulang dicatat terpisah.

<details>
<summary>Versi dan arsip pengembangan</summary>

- [Laporan final UAS V3.0.8A (arsip historis)](docs/UAS-FINAL.md)
- [Pengujian black-box V3.0.8A](docs/UAS-BLACK-BOX.csv) · [Skenario demonstrasi lama](docs/UAS-DEMO.md)
- [Spesifikasi kebutuhan](docs/PRD.md) · [Spesifikasi desain V2](docs/DESIGN.md)

Nama branch bawaan tetap [`release/v3.1.1`](https://github.com/deniwid24/ExploreSumedang/tree/release/v3.1.1). Riwayat `redesign/ui-ux-v2`, `improvement/ui-ux-v3.1.0`, dan tag `v3.0.8a-uas-final-20261214` tetap dipertahankan.

</details>

## Teknologi

- PHP 8.5 dan Laravel 13.46 dengan Blade serta Eloquent ORM.
- MariaDB pada production. SQLite dan MySQL/MariaDB lokal tersedia untuk pengembangan dan pengujian terisolasi.
- JavaScript, CSS, Tailwind CSS 4, Vite 8, dan npm untuk aset antarmuka.
- Composer untuk dependensi PHP dan PHPUnit 12 untuk pengujian.
- Aplikasi berjalan di Alwaysdata melalui HTTPS dengan MariaDB sebagai basis data produksi.

## Struktur dan arsitektur aplikasi

| Lokasi | Isi |
| --- | --- |
| `app/Http/` | Controller, validasi request, dan middleware. |
| `app/Models/` | Model Eloquent dan relasi data. |
| `routes/` | Rute web dan perintah konsol. |
| `resources/` | Template Blade, JavaScript, CSS, font, dan aset desain. |
| `public/` | Titik masuk web dan aset publik. |
| `database/` | Migration, factory, dan seeder. |
| `tests/` | Suite unit, fitur, dan integrasi MySQL terpisah. |
| `docs/` | SRS, panduan, ERD, evaluasi UI/UX, laporan QA dan arsip rilis. |

```mermaid
flowchart TD
    A["Browser pengunjung, mitra atau admin"] --> B["Rute dan middleware Laravel"]
    B --> C["Controller dan aturan aplikasi"]
    C --> D["Eloquent"]
    D <--> E["MariaDB atau SQLite lokal"]
    C --> F["Tampilan Blade dan aset Vite"]
    F --> A
    C --> G["SMTP untuk OTP dan pemulihan akun"]
    C --> H["Bino AI dan katalog publik"]
    H --> I["Gemini jika diaktifkan"]
```

Media galeri berada pada disk privat dan disajikan melalui endpoint yang memeriksa visibilitas katalog. OTP pendaftaran dan tautan pemulihan kata sandi dikirim melalui SMTP. Bino mengolah pesan lokal dan mengirim fakta katalog terbatas ke provider Gemini saat diaktifkan. [Diagram arsitektur V3.0.8A (arsip)](docs/UAS-FINAL.md#arsitektur) · [ERD V3.1.1](docs/ERD-V3.1.1.md)

## Instalasi lokal

Siapkan PHP 8.5, Composer, ekstensi `pdo_sqlite` untuk SQLite dan pengujian, serta `pdo_mysql` jika memakai MySQL. Vite memerlukan Node.js 20.19+ pada seri 20 atau Node.js 22.12 ke atas.

Untuk instalasi pertama, buka terminal di direktori induk yang akan menampung proyek.

```bash
git clone --branch release/v3.1.1 https://github.com/deniwid24/ExploreSumedang.git
cd ExploreSumedang
```

Jalankan langkah berikut hanya pada salinan baru. Jika sudah memiliki `.env`, pertahankan konfigurasi yang ada dan jangan buat ulang kunci aplikasi.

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

Buka `http://127.0.0.1:8000`. Untuk memakai aset hasil build, jalankan `npm run build` dan gunakan server Laravel. Build dengan cache font kosong memerlukan akses ke penyedia font yang dikonfigurasi pada Vite. Konfigurasi production tetap dikelola di hosting. Salinan source memakai `.env.example`. Integrasi Gemini dan SMTP bersifat opsional di lokal. [Panduan OTP dan SMTP](docs/V2.9A-PARTNER-REGISTRATION.md)

### Menyiapkan Wisata dan email di salinan lokal

Pendaftaran mitra dinonaktifkan secara bawaan. Untuk mengujinya dengan data lokal, ikuti [panduan pendaftaran dan OTP](docs/V2.9A-PARTNER-REGISTRATION.md), lalu periksa tiga hal berikut.

1. Di menu kategori admin, buat atau periksa kategori bernama **Wisata** dengan tipe **UMKM**, slug `jasa-wisata` dan status aktif. Kategori ini menampung produk milik mitra. Kategori destinasi seperti Wisata Alam tetap terpisah.
2. Tambahkan `jasa-wisata` ke daftar `PARTNER_UMKM_CATEGORY_SLUGS` di `.env` lokal. Pertahankan slug lain yang sudah diizinkan. Contoh untuk empat kategori adalah `kuliner,oleh-oleh,kerajinan,jasa-wisata`. Pastikan versi ketentuan dan pengiriman OTP sudah dikonfigurasi sebelum membuka pendaftaran.
3. Untuk mencoba pemulihan akun, sesuaikan `APP_URL` dengan alamat aplikasi dan gunakan `MAIL_MAILER=smtp` dengan server SMTP uji. Driver `log` tidak mengirim tautan. Gunakan HTTPS di produksi. Jalankan `php artisan config:clear` di salinan lokal setelah mengubah konfigurasi.

Gunakan email uji yang Anda kuasai. Buka tautan terbaru di browser dengan JavaScript aktif, atur kata sandi, lalu masuk kembali. Jangan menyimpan kredensial SMTP, tautan pemulihan atau berkas `.env` di Git.

## Pengujian terisolasi

Aktifkan `pdo_sqlite` dan siapkan aset Vite dengan `npm run build`. Jalankan suite standar dengan konfigurasi aplikasi tanpa cache.

```bash
php vendor/bin/phpunit
```

`phpunit.xml` menggunakan SQLite `:memory:`, cache dan sesi `array`, mailer `array`, serta antrean sinkron. Pengujian memakai skema dan data sementara. Gunakan terminal tanpa variabel lingkungan mailer, antrean, atau layanan eksternal yang mengubah konfigurasi pengujian.

V3.1.2 memakai skema V3.1.1 tanpa migrasi tambahan. Pemulihan akun menggunakan tabel `password_reset_tokens` yang sudah tersedia. Selalu jalankan pengujian di salinan lokal dengan database terisolasi, bukan pada production. Hasil pengujian per checkpoint tercatat pada [catatan rilis](docs/RELEASE-V3.1.1.md).

Suite integrasi MySQL bersifat opsional. Salin `.env.mysql-testing.example` menjadi `.env.mysql-testing`, isi password akun pengujian secara lokal, lalu jalankan suite hanya pada skema pengujian khusus dengan hak akses terbatas.

```bash
php vendor/bin/phpunit -c phpunit.mysql.xml
```
