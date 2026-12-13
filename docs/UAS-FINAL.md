# ExploreSumedang V3.0.8A · Rilis final UAS

[Status rilis](#status-rilis) · [Black-box final](UAS-BLACK-BOX.csv) · [Skenario demonstrasi](UAS-DEMO.md) · [Arsitektur](#arsitektur)

ExploreSumedang adalah aplikasi informasi wisata dan promosi UMKM di Sumedang. Aplikasi menyajikan katalog, produk, ulasan, dan rekomendasi Bino. Mitra yang disetujui dapat mengelola usaha miliknya. Admin mengelola katalog, hak penggunaan foto, pengajuan mitra, serta moderasi ulasan.

## Status rilis

Target pengumpulan **Senin, 14 Desember 2026**. Rilis source disiapkan pada branch `redesign/ui-ux-v2` dan tag `v3.0.8a-uas-final-20261214`. Situs utama menggunakan HTTPS alwaysdata. Menurut operator, tunnel ngrok telah dihentikan. [Website production](https://exploresumedang.alwaysdata.net/)

- **Teruji langsung pada 13 Desember 2026.** Sembilan endpoint publik mengembalikan HTTP 200 tanpa autentikasi, termasuk health, katalog, halaman Bino dan formulir masuk. Lima detail destinasi dan sebelas detail UMKM mengembalikan HTTP 200 serta menampilkan keterangan ilustrasi. Keenam belas URL sampul menyajikan JPEG dengan HTTP 200. Tamu yang membuka dashboard admin dan mitra diarahkan ke halaman masuk masing-masing dengan HTTP 302.
- **Status internal menurut operator.** Gemini, SMTP Gmail, OTP dan dashboard setelah login berfungsi. Pemeriksaan final hanya memakai GET publik. Pengiriman OTP, panggilan Gemini, dan mutasi production tidak dijalankan ulang. Pengujian lokal mencakup alur tersebut melalui fixture, respons provider tiruan, atau kotak masuk pengujian sesuai skenario.
- **Katalog dipertahankan.** 19 produk tetap draf dan 2 menu tanpa satuan hanya berada pada daftar sumber. Tidak ada batch publikasi produk pada finalisasi ini. Sampul tetap berupa ilustrasi kategori berlabel.
- **Artefak rilis.** ZIP source berasal dari tree commit final dan didistribusikan bersama SHA-256. Berkas konfigurasi privat, data production, jurnal, paket sumber katalog privat, dan bukti QA yang memuat data privat disimpan terpisah. Instruksi instalasi tersedia di [README](../README.md#instalasi-lokal).

## Verifikasi akhir

| Pemeriksaan | Hasil final |
| --- | --- |
| PHPUnit · SQLite dalam memori | 493 tes lulus dengan 5.891 assertion. Cakupan meliputi Bino, katalog, akses berdasarkan peran, OTP, ulasan, dan publikasi. |
| Vite 8.4.2 dan Composer | Build Vite lulus pada salinan source tanpa `.env` workspace. Vite melaporkan satu peringatan optimasi fallback font opsional. `composer validate --no-check-publish` lulus. |
| Situs publik | 9 respons HTTP 200, 2 redirect dasbor untuk tamu, 16 detail dengan keterangan ilustrasi, dan 16 JPEG terlayani. |
| Kredensial dan berkas privat | Pemeriksaan pola kredensial, path sensitif, Git refs dan reflog membedakan template kosong dan fixture sintetis dari temuan yang perlu ditindaklanjuti. Audit tidak mencetak nilai kredensial. |

[Matriks hasil dan batas uji](UAS-BLACK-BOX.csv). Angka integrasi MariaDB di bagian riwayat berasal dari pelaksanaan sebelumnya.

## Arsitektur

```mermaid
flowchart LR
    Browser[Browser publik, admin, dan mitra] --> Web[HTTPS alwaysdata]
    Web --> Laravel[Laravel 13 dan PHP 8.5]
    Web --> Assets[Aset Blade dan Vite terkompilasi]
    Laravel --> DB[(MariaDB khusus production)]
    Laravel --> Files[Media publik dan penyimpanan privat]
    Laravel --> Mail[SMTP untuk OTP saat pendaftaran diaktifkan]
    Laravel --> Bino[Bino dengan pencarian katalog lokal]
    Bino -. Penyedia opsional .-> Gemini[Gemini dengan batas kuota]
    Operator[Operator deployment] --> CLI[Artisan review dan publikasi]
    CLI --> DB
    CLI --> Files
```

Browser memakai route Laravel dan session `web`. Middleware memeriksa autentikasi, role, CSRF, dan pembatasan frekuensi pada aksi terkait. Blade merender halaman. Vite membangun CSS dan JavaScript yang disajikan sebagai aset statis. Pada production, document root mengarah ke `public/`, dan direktori paket serta unggahan privat berada di luar document root.

MariaDB production memakai schema dan akun aplikasi tersendiri. Laravel menggunakan database tersebut untuk data aplikasi, session, dan cache. SQLite dipakai untuk pengujian lokal. Paket V3.0.7B, laporan persetujuan, serta jurnal rollback berada di penyimpanan privat. Bino menyusun jawaban dari data katalog publik dan dapat memakai pencarian lokal ketika penyedia eksternal nonaktif atau gagal. OTP dikirim melalui konfigurasi SMTP yang disetujui.

## Fitur dan akses

| Aktor | Fitur | Perilaku yang diuji |
| --- | --- | --- |
| Pengunjung | Beranda, kategori, detail wisata dan UMKM, produk dan foto | Hanya entri yang memenuhi scope publik yang tampil. Galeri kosong memakai placeholder. |
| Pengunjung | Bino AI | Pencarian katalog lokal, pembatasan frekuensi, dan fallback saat penyedia gagal. Hasil provider dipetakan kembali ke entri yang sah. |
| Pengunjung | Rating dan ulasan | Rating 1–5, ulasan baru menunggu moderasi, dan agregat menghitung ulasan yang disetujui. |
| Calon mitra | Pengajuan, OTP, dan status pengajuan | OTP terikat akun, dibatasi, kedaluwarsa, dan dikonsumsi sekali. Admin tetap menentukan status pengajuan. |
| Admin | Dashboard, master wisata/UMKM/kategori, akun mitra, ulasan, laporan, dan pengaturan | Aksi admin dibatasi role dan sesi. Preview foto paket bersifat privat dan tidak boleh di-cache. |
| Mitra | Dashboard, profil usaha, jam, galeri, produk, ulasan, dan pengaturan | Data dan tindakan mengikuti kepemilikan usaha. Produk tetap mengikuti status publikasi usaha. |
| Operator | Review batch, pemasangan foto berizin, publikasi, dan rollback | Dry run, persetujuan checksum, transaksi, pemrosesan ulang idempoten, dan jurnal publikasi bertanda tangan. |

Route utama mencakup `/kategori`, `/wisata`, `/umkm`, `/bino-ai`, `/daftar-mitra`, `/verifikasi-email`, `/admin/dashboard`, dan `/mitra/dashboard`. Command terkait adalah `app:import-catalog`, `app:review-catalog-photos`, dan `app:publish-catalog`.

## Struktur database

Snapshot lokal yang diverifikasi memuat **17 migration dan 20 tabel aplikasi**. Diagram menampilkan relasi inti.

```mermaid
erDiagram
    CATEGORIES ||--o{ DESTINATIONS : mengelompokkan
    CATEGORIES ||--o{ UMKMS : mengelompokkan
    CATEGORIES ||--o{ PARTNER_APPLICATIONS : dipilih
    USERS o|--o{ DESTINATIONS : mencatat
    USERS o|--o{ UMKMS : memiliki
    USERS ||--o{ PARTNER_APPLICATIONS : mengajukan
    USERS ||--o| PARTNER_EMAIL_CHALLENGES : memverifikasi
    USERS o|--o{ CATALOG_PHOTO_REVIEWS : menyetujui
    USERS o|--o{ VISITOR_REVIEWS : memoderasi
    DESTINATIONS ||--o{ DESTINATION_IMAGES : memiliki
    UMKMS ||--o{ UMKM_IMAGES : memiliki
    UMKMS ||--o{ UMKM_PRODUCTS : memiliki
    DESTINATIONS o|--o{ VISITOR_REVIEWS : menerima
    UMKMS o|--o{ VISITOR_REVIEWS : menerima
```

| Kelompok | Tabel dan fungsi |
| --- | --- |
| Identitas dan sesi | `users` menyimpan role dan status sesi. `sessions` dan `password_reset_tokens` adalah tabel infrastruktur autentikasi. |
| Taksonomi dan katalog | `categories`, `destinations`, `umkms`, dan `umkm_products`. Katalog menggunakan status draf, terbit, atau arsip. Destinasi dan UMKM mendukung soft delete. |
| Media | `destination_images` dan `umkm_images` menyimpan path, alt, caption, dan urutan. Produk menyimpan path foto serta caption. `catalog_photo_reviews` mengikat paket, path, SHA-256, target logis, dan keputusan admin. Pasangan paket dan path unik. Target foto dapat berupa wisata, UMKM, atau produk sehingga relasinya diperiksa oleh aplikasi. |
| Kemitraan | `partner_applications` terhubung ke pengguna, kategori, reviewer, dan UMKM hasil persetujuan bila ada. `partner_email_challenges` memakai `user_id` sebagai primary key dan menyimpan status verifikasi, batas percobaan, serta kedaluwarsa. |
| Ulasan | `visitor_reviews` mengacu tepat ke satu destinasi atau satu UMKM dan mencatat status serta moderator. |
| Infrastruktur dan modul akademik | `cache`, `cache_locks`, `jobs`, `job_batches`, `failed_jobs`, `migrations`, dan `mahasiswa`. |

Daftar seluruh kolom, foreign key aktual, serta urutan migration dari salinan terisolasi tersedia di inventaris skema (`storage/app/deploy/uas-final/database-schema.json`). Dump database dan media privat disimpan terpisah dari dokumentasi.

## Keadaan katalog dan alur publikasi

Snapshot QA V3.0.8A berisi **5 draf wisata, 11 draf UMKM, dan 19 draf produk**. Ada 49 review foto dengan 45 target cocok dan 4 belum terpetakan. Snapshot ini dipakai untuk uji dry run, isolasi draf, dan pemulihan. Status izin serta publikasi aktual dicatat oleh operator di lingkungan tujuan.

Admin memeriksa bukti pemakaian per foto melalui preview privat. Operator memasang seluruh baris foto layak dengan satu checksum dalam mode `--photos` selagi target masih draf. Untuk publikasi, operator mengisi referensi verifikasi katalog dan harga/satuan, lalu menyetujui satu checksum untuk seluruh baris `ready`. Produk tanpa konfirmasi ketersediaan memakai nilai `is_available=false`. Foto tanpa izin tetap tersimpan privat dan halaman dengan galeri kosong memakai placeholder.

## Riwayat pengujian sebelum Final QA

| Pemeriksaan | Cakupan dan hasil |
| --- | --- |
| Regresi V3.0.8A | 483 tes SQLite dan 70 tes MariaDB 11.8.10 lulus pada checkpoint V3.0.8A sebelum hardening jadwal. |
| QA final terfokus pada baseline | 201 tes dan 2.777 assertion lulus. Mencakup Bino, registrasi, OTP, rating publik, dashboard, autentikasi, review foto, publikasi, dan perlindungan koneksi tes. |
| Regresi setelah hardening jadwal | 47 tes SQLite dengan 740 assertion, serta 5 tes MariaDB dengan 56 assertion lulus. |
| Regresi setelah pembaruan dependency | 485 tes SQLite dengan 5.819 assertion dan 70 tes MariaDB 11.8.10 dengan 356 assertion lulus. |
| Smoke ZIP dependency | Instalasi PHP dari lockfile dengan `--no-dev --audit` dan 14 pemeriksaan HTTP loopback lulus setelah cache provider lama dipindahkan. |
| Pengecekan HTTP | 19 pemeriksaan loopback lulus. Route utama dan aset mengembalikan 200, route privat mengarahkan guest ke login, dan draf serta path privat yang diperiksa mengembalikan 404. |
| Pemulihan | Salinan SQLite dan paket privat dipulihkan ke lokasi terpisah. 59 file cocok dengan manifest, termasuk 49 foto, dan integritas SQLite lulus. Dump MariaDB 11.8.10 memulihkan 20 tabel dan 17 migration ke schema kedua dengan akun berbeda. |
| Dependency | Composer Audit lulus dengan 0 advisori dan 0 paket abandoned. npm Audit melaporkan 0 kerentanan. Build Vite dan pemeriksaan platform Composer lulus. |

Pengujian provider dan OTP menggunakan simulasi. Kirim-terima email sungguhan, status Basic Auth dari panel, grant akun MariaDB production, dan HTTPS production merupakan verifikasi operator. Smoke HTTP loopback memeriksa respons dan aset, dengan cakupan visual perangkat fisik tetap di luar hasil ini.

Bukti lokal tersedia sebagai hasil QA terfokus (`storage/app/deploy/uas-final/targeted-phpunit.json`), smoke HTTP (`storage/app/deploy/uas-final/http-smoke.json`), restore SQLite/media (`storage/app/deploy/uas-final/backup-restore-qa.json`), dan restore MariaDB (`storage/app/deploy/uas-final/mariadb-restore-qa.json`).

## Pembaruan keamanan dan akses publik

Runtime lokal memakai **Laravel 13.46.0**, versi perbaikan advisori validasi dan proxy yang ditinjau. Form jadwal admin/mitra dan importer tetap memakai aturan tujuh hari dengan key eksplisit. Audit Composer awal setelah upgrade menemukan advisori pada Pint. Setelah Pint diperbarui ke **1.32.3**, audit lockfile bersih. Pint hanya dipasang untuk lingkungan pengembangan. [Advisori validasi Laravel](https://github.com/laravel/framework/security/advisories/GHSA-95r9-r7qm-3h5q) · [Advisori proxy Laravel](https://github.com/laravel/framework/security/advisories/GHSA-ghf7-h74p-xxrm) · [Advisori Pint](https://github.com/laravel/pint/security/advisories/GHSA-x3fj-vxgr-g763)

Vite diperbarui dari **8.3.5 ke 8.4.2**. Paket deployment berisi build production dari versi baru dan hasil audit lockfile. Production menyajikan aset terkompilasi dan tetap memerlukan pemeriksaan HTTPS serta Basic Auth oleh operator. [Advisori Vite](https://github.com/vitejs/vite/security/advisories/GHSA-p4f5-76q4-ffq7)

Instruksi pemasangan terbaru ada di runbook dependency alwaysdata (`storage/app/deploy/uas-dependencies/RUNBOOK.md`). Bukti pemeriksaan tersedia di Composer Audit (`storage/app/deploy/uas-dependencies/composer-audit.json`) dan npm Audit (`storage/app/deploy/uas-dependencies/npm-audit.json`). Gunakan checklist konfirmasi katalog (`storage/app/deploy/uas-dependencies/CHECKLIST-KATALOG.md`) untuk persetujuan konten dan hak foto.

## Riwayat deployment sebelum pembukaan publik

Pada pemeriksaan sebelum pembukaan publik, operator melaporkan patch V3.0.8A dan hardening sudah terpasang, backup production telah diverifikasi, dan 17 migration telah berjalan. Saat itu `/up` mengembalikan HTTP 200 dalam 1,33 detik dan Basic Auth masih digunakan selama QA. Pekerjaan finalisasi source tidak menerapkan perubahan ke alwaysdata.

### Arsip demonstrasi lokal dan ngrok

Demo berjalan di `http://127.0.0.1:8189` memakai PHP portabel **8.5.13**, Laravel **13.46.0**, Vite **8.4.2**, dan SQLite khusus demo. Aplikasi dijalankan dari salinan dengan document root `public/`. Database, media unggahan, dan kredensial berada di penyimpanan privat. Akun demonstrasi memakai kredensial acak. Setelah operator menyetujui batch, katalog pengunjung menampilkan **5 destinasi dan 11 UMKM** dari paket V3.0.7B. Enam entri contoh diarsipkan. Sembilan belas produk masih draf dan dua calon menu tertahan karena satuan belum lengkap. Foto paket menunggu izin, sehingga katalog memakai ikon kategori sebagai placeholder. Penginapan dan Jasa Lokal dapat dibuka dan belum memiliki entri dalam batch. Persetujuan operator (`storage/app/deploy/uas-final/catalog-approval/persetujuan-operator.json`) · Rujukan profil (`storage/app/deploy/uas-final/catalog-approval/bukti-profil-demo.json`) · Verifikasi konten ngrok (`storage/app/deploy/uas-final/catalog-approval/ngrok-content-smoke.json`)

| Urutan presentasi | Halaman dan perilaku yang terlihat |
| --- | --- |
| 1 | Buka beranda, kategori, daftar wisata/UMKM, lalu detail `Curug Gorobog` dan `NOMA SPACE`. Kartu tanpa foto berizin memakai ilustrasi kategori berlabel *Foto belum tersedia*. |
| 2 | Buka `/bino-ai` dan masukkan `Cari Curug Gorobog`. Jawaban berasal dari profil katalog yang telah terbit. |
| 3 | Masuk lewat `/admin/login` untuk membuka dashboard dan antrean review foto. |
| 4 | Masuk lewat `/login` dengan akun mitra. Buka Produk dan Menu untuk mendemonstrasikan ruang kerja mitra dari balik autentikasi. |
| 5 | Gunakan alamat fiktif seperti `peserta@example.test` di `/daftar-mitra`. Buka kotak masuk Mailpit di `http://127.0.0.1:8026` dari komputer operator, lalu gunakan OTP pada formulir verifikasi. Mailpit mendengarkan di loopback dan memerlukan Basic Auth. |

Build Vite berhasil pada salinan demo. Pengujian lokal mencatat 19 respons HTTP sesuai harapan, termasuk Basic Auth untuk health endpoint dan aset, redirect guest pada dashboard privat, serta HTTP 404 untuk file privat. Alur HTTP menguji login kedua role, unggah PNG, kesamaan SHA-256 foto setelah restart, jawaban katalog Bino, pengiriman OTP melalui SMTP Mailpit 1.35.0, dan penggunaan OTP pada formulir verifikasi. Integritas SQLite, 17 migration, dan SHA-256 foto diverifikasi pada salinan pemulihan terpisah. SMTP eksternal dan Gemini live menunggu kredensial serta verifikasi pada tujuan permanen. Smoke HTTP demo (`storage/app/deploy/uas-final/demo-runtime/loopback-smoke.json`) · Alur fungsional demo (`storage/app/deploy/uas-final/demo-runtime/workflow-smoke.json`) · Uji OTP (`storage/app/deploy/uas-final/demo-runtime/otp-smoke.json`) · Uji pemulihan (`storage/app/deploy/uas-final/demo-restore-smoke.json`) · [Rilis Mailpit](https://github.com/axllent/mailpit/releases)

Regresi SQLite dijalankan ulang dengan kunci aplikasi khusus tes, menghasilkan **485 tes dan 5.819 assertion lulus**. Hasil 70 tes MariaDB pada tabel QA sebelumnya berasal dari checkpoint dependency yang sudah terverifikasi. Regresi SQLite (`storage/app/deploy/uas-final/current-regression-with-test-key.xml`)

Setelah pengguna memberi persetujuan, tunnel demo historis dibuka. Pemeriksaan dari luar mencatat **19 respons HTTP sesuai harapan**. `/up` mengembalikan 401 tanpa Basic Auth dan 200 dengan kredensial. Aset Vite, URL HTTPS, cookie `Secure`, login kedua role, dan SHA-256 foto juga terverifikasi melalui tunnel. Agen berjalan dengan inspeksi request dimatikan. Kotak masuk SMTP tetap hanya dapat dijangkau di loopback komputer operator dan jalur API Mailpit mengembalikan 404 melalui tunnel. Demo HTTPS historis · Bukti smoke HTTPS (`storage/app/deploy/uas-final/demo-runtime/tunnel-smoke.json`) · Bukti alur melalui tunnel (`storage/app/deploy/uas-final/demo-runtime/tunnel-workflow.json`) · [Batas ngrok Free](https://ngrok.com/docs/pricing-limits/free-plan-limits)

Skrip `demo.ps1` menyiapkan runtime loopback, menjalankan pemeriksaan sebelum publikasi, dan membuka tunnel pada domain dev yang disetujui. Proses tunnel dihentikan jika verifikasi gagal. Aksi `Unpublish` menutup tunnel dan mempertahankan demo lokal. Aksi `Stop` menghentikan tunnel, server demo, dan Mailpit. Kredensial demo disimpan di `demo-runtime/access.json` untuk operator. Skrip demo (`storage/app/deploy/uas-final/demo.ps1`)

### Evaluasi hosting permanen gratis

Lockfile saat ini mengunci komponen Symfony 8.1 dengan syarat **PHP ≥ 8.4.1**, sementara baseline operasi ExploreSumedang memakai PHP 8.5. Untuk menyetujui migrasi, verifikasi versi PHP web dan CLI, koneksi basis data terenkripsi dengan grant khusus aplikasi, ruang persisten untuk unggahan dan rollback, SMTP, serta akses Gemini dari runtime akun tujuan.

| Kandidat | Temuan dan keputusan |
| --- | --- |
| Serv00 | Menyediakan 3 GB, PHP 8.5 melalui web dan CLI, MySQL, SMTP STARTTLS di port 587 dan konfigurasi Basic Auth. Pendaftaran dapat memerlukan peninjauan hingga 72 jam. Cocok sebagai kandidat. Perlu drill versi/TLS MySQL dan kompatibilitas restore dump MariaDB, akses HTTPS Gemini, email OTP, serta unggah yang bertahan setelah restart. [Paket gratis](https://www.serv00.com/) · [PHP 8.5](https://forum.serv00.com/d/3641-php-85) · [MySQL](https://docs.serv00.com/MySQL/) · [SMTP](https://docs.serv00.com/Mail/) · [Pendaftaran](https://www.serv00.com/register-account/) |
| HelioHost Johnny | Menyediakan PHP 8.5, MariaDB, disk akun, serta Laravel Toolkit. Slot pendaftaran terbatas dan login bulanan diperlukan. Endpoint SMTP, versi dan TLS MariaDB, batas unggahan, serta akses Gemini perlu diuji pada akun. [Paket Johnny](https://wiki.helionet.org/Johnny) · [Versi PHP](https://wiki.helionet.org/PHP) · [Laravel Toolkit](https://wiki.helionet.org/Laravel) |
| InfinityFree | PHP 8.4.25 terkonfirmasi pada informasi dari administrator, dengan versi yang ditetapkan penyedia. SMTP eksternal 587 didukung menurut staf. PHP 8.5 untuk baseline operasi dan batas `open_basedir` saat unggah Laravel belum terverifikasi. [Versi PHP dan batas unggah](https://forum.infinityfree.com/t/please-confirm-php-8-3-support-for-my-free-hosting-account/121288) · [SMTP](https://forum.infinityfree.com/t/support-for-php-mailer/115366) |
| Render Free | Disk aplikasi bersifat sementara, database Postgres gratis kedaluwarsa setelah 30 hari, dan port SMTP umum diblokir. Paket ini tidak memenuhi kebutuhan persistensi dan SMTP saat ini. [Batas Render Free](https://render.com/docs/free) |

Gemini 3.5 Flash-Lite memiliki tingkat gratis tersendiri. Uji satu permintaan model dari runtime tujuan dengan proyek API yang memiliki kuota gratis dan gunakan input sintetis. Verifikasi ini juga diperlukan bila koneksi keluar melalui HTTPS tersedia. [Harga dan kuota Gemini](https://ai.google.dev/gemini-api/docs/pricing?hl=id)

Arsip `ExploreSumedang-UAS-release.tar.gz` berisi kode, vendor production, aset Vite yang dibangun ulang, dan `.htaccess` Laravel. File `.env`, dump, SQLite demo, log, dan kredensial dikecualikan. Arsip dan checksum siap untuk staging privat. Aktivasi memerlukan akun tujuan dan hasil pengujian. Arsip rilis (`storage/app/deploy/uas-final/ExploreSumedang-UAS-release.tar.gz`) · SHA-256 (`storage/app/deploy/uas-final/ExploreSumedang-UAS-release.tar.gz.sha256`)

Urutan cutover setelah akun tujuan lolos adalah memverifikasi SHA-256, menyiapkan rilis dan shared storage di luar document root, mengaktifkan Basic Auth, mengimpor backup ke schema baru, menjalankan `migrate:status`, lalu membuktikan health, TLS, login, OTP, Bino, dan unggah sebelum meminta persetujuan publikasi. Rilis sebelumnya, dump konsisten dan media ber-checksum menjadi titik rollback. Uji pemulihan ke schema dan direktori kedua dijalankan sebelum cutover. Paket lokal dan runbook existing bisa digunakan kembali. Gate production lama memeriksa identitas alwaysdata dan perlu gate khusus target setelah provider terpilih. Runbook backup dan rollback (`storage/app/deploy/uas-final/RUNBOOK.md`)

## Riwayat QA lokal dan ngrok · 13 Desember 2026

Demo ngrok menyajikan **5 destinasi dan 11 profil UMKM** dengan Basic Auth. Final QA menjalankan **485 tes SQLite dengan 5.819 assertion** dan **70 tes MariaDB 11.8.10 dengan 356 assertion**. MariaDB memakai instance loopback, schema khusus tes, dan salinan konfigurasi pengujian dengan port `33343`. Pengujian yang menulis data dilakukan pada salinan SQLite, folder media, dan kotak masuk SMTP yang terpisah. Pemeriksaan HTTPS ngrok berjalan dalam mode baca-saja. Seluruh aktivitas QA berjalan pada lingkungan lokal dan demo gratis. Demo HTTPS historis · JUnit SQLite (`storage/app/deploy/uas-final/final-qa/sqlite-regression.xml`) · JUnit MariaDB (`storage/app/deploy/uas-final/final-qa/mariadb-regression.xml`)

Pada demo aktif, hitungan baca-saja menunjukkan 5 destinasi, 11 profil UMKM, 0 produk publik, 0 ulasan disetujui, dan 0 foto paket terpasang. Entri uji tetap di luar katalog publik. Sembilan belas produk katalog tetap draf. Penginapan dan Jasa Lokal menampilkan keadaan kosong. SMTP pengujian menggunakan Mailpit lokal. Gemini pada runtime demo berstatus nonaktif dan Bino menjawab dari katalog lokal. Integrasi Google live dan SMTP eksternal belum terverifikasi pada sesi ini. Integritas dan hitungan katalog (`storage/app/deploy/uas-final/final-qa/live-data-check.json`) · [Persyaratan Free Tier Gemini](https://aistudio.google.com/docs/billing)

### Tabel pengujian black box

Status **Lulus** berarti hasil aktual cocok dengan harapan pada konteks yang tercantum. **Gagal** menunjukkan perbedaan aplikasi yang dapat direproduksi. **Belum terverifikasi** berarti lingkungan atau pihak ketiga belum diuji pada sesi ini.

| ID | Skenario | Hasil yang diharapkan | Hasil aktual | Status |
| --- | --- | --- | --- | --- |
| BB-01 | Admin membuat, membaca, mengubah, menerbitkan, mengarsipkan, dan menghapus wisata | Draf dan arsip tersembunyi. Data terbit tampil. Hapus menghilangkan detail. | HTTP salinan QA membuktikan buat, baca, edit, terbit dan hapus. Regresi membuktikan keadaan arsip dan soft delete. | Lulus |
| BB-02 | Admin melakukan CRUD UMKM | Status serta validasi berlaku sama. Publik melihat profil terbit. | Buat, baca, edit, terbit dan hapus berhasil lewat HTTP salinan QA. Profil terhapus mengembalikan 404. Regresi memeriksa arsip. | Lulus |
| BB-03 | Admin melakukan CRUD kategori non-inti | Kategori dapat dibuat, dibaca, diubah, lalu dihapus jika kosong. | Empat operasi berhasil lewat HTTP. Detail kategori terhapus mengembalikan 404. | Lulus |
| BB-04 | Admin mengubah slug kategori inti atau menghapus kategori terpakai | Slug inti terlindungi dan penghapusan ditolak selama referensi ada. | Regresi membuktikan aturan kategori inti dan referensi dari entri atau pengajuan. | Lulus |
| BB-05 | Mitra mengelola profil usaha sendiri | Mitra aktif dapat mengubah profil miliknya. Profil pihak lain terlindungi. | Regresi menguji kepemilikan, perubahan profil, jadwal, galeri dan sampul. HTTP salinan QA mengembalikan 404 untuk usaha mitra lain. | Lulus |
| BB-06 | Mitra pemilik menambah, membaca, mengubah, dan mengarsipkan produk | Nama dan ketersediaan berubah sesuai isian. Arsip menyembunyikan produk dari publik. | Keempat operasi berhasil lewat HTTP. Status `archived` tersimpan dan media produk arsip mengembalikan 404. | Lulus |
| BB-07 | Tamu, user, admin, dan mitra membuka area yang dibatasi | Tamu diarahkan ke login. Peran yang salah ditolak dan data milik pihak lain terlindungi. | HTTP mencatat redirect 302, penolakan lintas peran 403, dan akses usaha lain 404. | Lulus |
| BB-08 | Registrasi publik dengan akun sintetis | Akun berperan `user` dan sesi terbentuk. Input salah atau email berulang ditolak. | HTTP berhasil membuka akun sendiri dan menolak dashboard admin. Regresi membuktikan validasi, duplikasi, hashing, serta pencegahan pemberian role istimewa. | Lulus |
| BB-09 | Login admin dan mitra | Portal menerima peran yang sesuai dan merotasi sesi. | Kedua login sukses dengan cookie sesi baru. Regresi membuktikan penolakan kredensial atau peran yang salah. | Lulus |
| BB-10 | Logout dengan dan tanpa CSRF | Permintaan sah memutus sesi. Permintaan tanpa token ditolak. | HTTP mengembalikan 419 tanpa token. Setelah logout sah, `/akun` mengarahkan ke login. | Lulus |
| BB-11 | Daftar mitra dan verifikasi OTP | OTP diterima pada alamat uji lokal dan kode sah memverifikasi email satu kali. | HTTP membuktikan SMTP Mailpit, penerimaan kode, dan redirect ke dashboard. Regresi membuktikan kedaluwarsa, batas percobaan, resend dan konsumsi tunggal. | Lulus |
| BB-12 | Admin menyetujui atau menolak permohonan mitra | Persetujuan akun terverifikasi membuat satu usaha draf yang dimiliki mitra. Penolakan tidak memberi hak mitra. | HTTP membuat usaha draf privat dan akun pemilik membuka dashboard mitra. Regresi menguji penolakan, keputusan ulang dan konflik. | Lulus |
| BB-13 | Admin membuka dashboard dan navigasi pengelolaan | Metrik memakai data aktual dan halaman privat tidak di-cache. | 10 layar admin memberikan 200 dengan `no-store`. Regresi menguji perhitungan metrik. | Lulus |
| BB-14 | Mitra membuka dashboard dan area kerjanya | Profil, produk, ulasan dan pengaturan milik mitra dapat dibuka secara privat. | Lima layar mitra memberikan 200 dengan `no-store`. Regresi menguji sesi dicabut pada penangguhan. | Lulus |
| BB-15 | Pengunjung mengirim rating dan ulasan | Rating 1–5 diterima sebagai pending, input di luar rentang ditolak. | Rating 6 ditolak 422. Rating 4 tersimpan dan isi ulasan belum tampil saat pending. | Lulus |
| BB-16 | Admin memoderasi ulasan | Ulasan yang disetujui tampil dan rating agregat berubah. Peran lain ditolak. | Mitra menerima 403. Ulasan tampil setelah admin menyetujui, dengan nilai 4 tetap utuh. Regresi memeriksa agregat dan penolakan moderasi ulang. | Lulus |
| BB-17 | Unggah foto wisata/UMKM, tambah foto saat edit, dan hapus foto | Berkas valid tersimpan privat. Foto dari entri terbit bisa tampil. Pelepasan menghapus file terkelola. | HTTP memeriksa SHA-256 PNG, akses publik 404 pada draf, 200 untuk preview admin, dan 404 serta blob hilang setelah foto dilepas. | Lulus |
| BB-18 | Ganti foto produk dan arsipkan produknya | Foto baru menggantikan foto lama. Media produk arsip tersembunyi. | SHA-256 berubah sesuai PNG pengganti, blob lama hilang dan media arsip mengembalikan 404. | Lulus |
| BB-19 | Foto, payload, koordinat dan jadwal tidak valid | Input ditolak. Field yang dimiliki server dan file yang tidak sesuai tidak tersimpan. | Regresi memeriksa SVG, kegagalan write, duplikat slug, jadwal tujuh hari, validasi produk dan field sensitif. | Lulus |
| BB-20 | Bino mencari destinasi terbit | Jawaban lokal mengacu pada katalog terbit dan menampilkan informasi yang tersedia. | Formulir Chrome menampilkan kartu `Curug Gorobog`. Regresi membuktikan scope, batas input, reset, dan pemisahan sesi. | Lulus |
| BB-21 | Bino menghadapi masalah provider | Timeout atau respons provider yang salah memicu fallback katalog. | Regresi dengan provider tiruan membuktikan fallback, batas percobaan, dan penolakan ID buatan. | Lulus |
| BB-22 | API Gemini sungguhan pada akun Free Tier | Model yang disetujui menjawab dari proyek dengan kuota gratis terverifikasi. | Runtime demo melaporkan Gemini nonaktif. Sesi ini mengamati status dan hasil mock. | Belum terverifikasi |
| BB-23 | Navigasi utama, aset dan formulir di ngrok | Halaman, aset dan tautan internal merespons sesuai akses. | 113 pemeriksaan HTTPS lulus, termasuk 63 aset. Formulir utama memberi token CSRF, paginasi UMKM menampilkan 9 kartu di halaman pertama. | Lulus |
| BB-24 | Penginapan, Jasa Lokal dan kategori terisi | Kategori kosong menampilkan status yang jelas. Kategori terisi tetap bisa dibuka dan difilter. | Kedua kategori kosong merespons 200 dengan pesan keadaan kosong. Wisata Alam, Rekreasi, Kuliner, Oleh-Oleh dan Kerajinan merespons 200. | Lulus |
| BB-25 | Responsivitas Chrome, tombol menu, dan formulir pencarian | Kontrol dan kartu muat pada viewport 1.440 px dan 390 px. Menu buka-tutup dan pencarian bernavigasi ke hasil. | Kedua ukuran lulus pemeriksaan lebar dan overflow. Buka-tutup menu serta pencarian Curug Gorobog berhasil. Halaman yang diambil tidak mencatat error aset lokal. | Lulus |
| BB-26 | Basic Auth, session dan CSRF | Endpoint publik demo memerlukan Basic Auth. Cookie HTTPS aman. Mutasi tanpa CSRF ditolak. | HTTPS mengembalikan 401 tanpa Basic Auth. Cookie sesi memakai `Secure`, `HttpOnly`, dan `SameSite=Lax`. HTTP terisolasi membuktikan CSRF 419 dan rotasi sesi. | Lulus |
| BB-27 | Batas percobaan login, OTP, Bino dan ulasan | Permintaan dibatasi sesuai flow. | HTTP menerima lima kegagalan login 422, lalu 429 pada percobaan keenam. Regresi mencakup throttling OTP, Bino dan ulasan. | Lulus |
| BB-28 | Akses `.env`, database, berkas sumber, mailbox dan foto privat | Berkas privat tetap tak terjangkau dari ngrok. | Semua jalur privat yang diperiksa mengembalikan 404. Mailpit loopback meminta Basic Auth. Preview foto draf memerlukan hak admin. | Lulus |
| BB-29 | Halaman error dan kegagalan layanan | 404/405/419/429 sesuai kontrak. Respons 500/503 aman saat kegagalan disimulasikan. | HTTPS dan HTTP salinan mencatat hasil sesuai. Regresi fault injection memeriksa 500/503 tanpa detail internal. | Lulus |
| BB-30 | Pemeriksaan dependency | Lockfile dan dependensi yang dipasang bebas advisori yang dilaporkan saat pemeriksaan. | Composer melaporkan 0 advisori dan 0 paket abandoned. npm melaporkan 0 kerentanan. | Lulus |
| BB-31 | Pemeriksaan data uji setelah QA | Data sintetis dari QA tidak muncul di beranda, katalog, produk atau ulasan publik. | Ngrok dan query baca-saja mengonfirmasi tepat 5 destinasi, 11 UMKM, 0 produk publik, 0 ulasan disetujui, dan 0 entri sintetis terbit. | Lulus |
| BB-32 | SMTP eksternal dan uji mutasi alwaysdata | OTP terkirim ke mailbox eksternal dan alur end-to-end lulus pada hosting production. | Pengiriman terbukti di kotak masuk SMTP Mailpit. Operasi yang mengubah data dijalankan pada salinan QA. | Belum terverifikasi |

CSV black box (`storage/app/deploy/uas-final/final-qa/black-box-UAS.csv`) · Bukti HTTP mutasi (`storage/app/deploy/uas-final/final-qa/http-mutations.json`) · Bukti HTTPS ngrok (`storage/app/deploy/uas-final/final-qa/ngrok-readonly.json`) · Audit Composer (`storage/app/deploy/uas-final/final-qa/composer-audit.json`) · Audit npm (`storage/app/deploy/uas-final/final-qa/npm-audit.json`) · Pembersihan lingkungan QA (`storage/app/deploy/uas-final/final-qa/cleanup.json`) · [Pedoman CSRF Laravel 13](https://laravel.com/php/docs/13.x/csrf)

### Tangkapan layar untuk laporan

Tangkapan layar diambil di Chrome menggunakan data katalog terbit. Panel privat memakai akun demonstrasi pada salinan QA. Dasbor admin menghitung status produk dari usaha yang masih tersimpan, termasuk produk dengan induk yang diarsipkan. Pada katalog pengunjung, jumlah produk publik tetap nol. Pemeriksaan teks dan tinjauan gambar memastikan bukti tidak memperlihatkan kredensial. Unduh tujuh tangkapan layar (`storage/app/deploy/uas-final/final-qa/Screenshot-UAS.zip`) · Bukti pengujian browser (`storage/app/deploy/uas-final/final-qa/browser-qa.json`)

1. Beranda desktop (`storage/app/deploy/uas-final/final-qa/screenshots/01-beranda-desktop.png`)
2. Detail Curug Gorobog (`storage/app/deploy/uas-final/final-qa/screenshots/02-detail-wisata.png`)
3. Bino menjawab dari katalog lokal (`storage/app/deploy/uas-final/final-qa/screenshots/03-bino-katalog-lokal.png`)
4. Katalog kuliner seluler (`storage/app/deploy/uas-final/final-qa/screenshots/04-kuliner-mobile.png`)
5. Keadaan kosong penginapan seluler (`storage/app/deploy/uas-final/final-qa/screenshots/05-empty-penginapan-mobile.png`)
6. Dashboard admin (`storage/app/deploy/uas-final/final-qa/screenshots/06-dashboard-admin.png`)
7. Dashboard mitra (`storage/app/deploy/uas-final/final-qa/screenshots/07-dashboard-mitra.png`)
