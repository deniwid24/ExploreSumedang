# ExploreSumedang V2 — Master PRD

## 1. Identitas dan versi dokumen

**Versi 2.2 · Finalisasi spesifikasi · 28 November 2026**
**Target internal 14 Desember 2026 · Cadangan 15 Desember 2026**

PRD menetapkan cakupan, kontrak perilaku, dan kriteria penerimaan. [DESIGN.md](DESIGN.md) menetapkan tampilan, interaksi, dan perilaku responsive. Acuan visual adalah 30 PDF di folder Figma ExploreSumedang V2 yang diaudit pada V2.1A–V2.1E.2. Pada implementasi, periksa kontrak kode aktual, patuhi otorisasi server dan aturan produk, lalu selesaikan selisih terhadap desain secara eksplisit.

## 2. Ringkasan produk

ExploreSumedang adalah platform informasi pariwisata dan promosi usaha lokal berbasis website yang dikembangkan secara independen oleh kelompok mahasiswa. Identitas, logo, dan konten harus mencerminkan proyek independen. Klaim portal pemerintah, dukungan Disparbudpora atau lembaga lain, legalitas, halal, NIB, sertifikasi, dan status kemitraan memerlukan dasar yang sah. Kontak, alamat, foto, jam, harga, rating dan statistik harus bersumber dari data yang dapat dipertanggungjawabkan.

## 3. Latar belakang

Informasi destinasi dan usaha lokal perlu disajikan dalam format yang mudah dicari dan dibandingkan. Pelaku usaha memerlukan etalase promosi serta cara memperbarui informasi melalui pengelola yang sah. Tim operasional perlu membedakan data yang siap tayang, data dalam kurasi, dan fitur yang masih berupa pratinjau.

## 4. Tujuan dan masalah pengguna

- Pengunjung dapat menemukan destinasi dan usaha, menilai relevansi informasi, dan membuka detail tanpa hambatan akun.
- Calon mitra memahami syarat, dapat memverifikasi email, dan dapat mengetahui hasil pengajuan miliknya.
- Mitra dapat mengelola informasi dan katalog usaha yang ditetapkan kepadanya. Admin dapat mengoreksi data, menentukan publikasi, dan menelusuri keputusan.
- Keberhasilan demo dinilai dari alur yang bekerja, kualitas dan kejujuran data, serta penolakan akses yang tidak sah.

## 5. Cakupan produk V2

Empat kategori utama publik adalah **Wisata, Kuliner, Oleh-Oleh, dan Kerajinan**. Katalog Wisata menampilkan destinasi. Tiga katalog lainnya menampilkan usaha atau toko. UMKM adalah entitas pengelolaan usaha. Setiap usaha memakai satu kategori primer pada skema awal. Data Kuliner dan Kerajinan admin memakai varian atau filter dari CRUD UMKM bersama. Oleh-Oleh dikelola melalui Data UMKM.

Ruang lingkup mencakup situs publik, autentikasi dan pengajuan, workspace mitra dan admin, katalog produk/menu promosi, rating anonim, serta Bino AI fungsional. Cakupan fitur tiap rilis mengikuti prioritas dan dependensi pada bagian 23–24.

## 6. Fitur di luar cakupan

Penginapan berada di luar V2. Setelah kebijakan cakupan diterapkan, keluarkan Penginapan dari navigasi, hasil pencarian, rekomendasi, dan jawaban Bino. Tangani route/filter legacy serta entri existing secara terkontrol, termasuk pengalihan atau penghentian akses publik bila diperlukan. Pertahankan data legacy. **Jasa Lokal berstatus DECISION REQUIRED.**

Produk dan menu berfungsi sebagai katalog promosi. Checkout, pembayaran online, keranjang, pengiriman barang, booking, marketplace transaksional, dan laporan finansial berada di luar cakupan.

## 7. Target pengguna

Wisatawan dan warga mencari tempat serta usaha lokal. Pemilik usaha dan pengelola destinasi yang memenuhi syarat menjadi calon mitra. Mitra yang telah disetujui mengelola objek yang ditetapkan. Admin operasional memelihara master data, meninjau pengajuan, dan menjaga kualitas data publik.

## 8. Role dan permission

| Aktor | Hak akses target | Batas akses |
|---|---|---|
| Pengunjung | Jelajah, cari dan buka detail publik. Akses Bino dan rating anonim setelah modul aktif. | Akses publik tanpa daftar, login, atau OTP. |
| Calon mitra (`user`) | Ajukan kemitraan, verifikasi email, lihat status pengajuan sendiri. | Akses mitra memerlukan approval sah dan penetapan usaha. |
| Mitra (`mitra`) | Dashboard, profil/jadwal, dan produk/menu untuk usaha yang diotorisasi. Lihat/laporkan review terkait. | Role, approval, ownership, nilai rating, dan publikasi katalog dikendalikan server. Tolak akses lintas usaha. |
| Admin (`admin`) | Portal admin. Kelola wisata, UMKM dan kategori, putus pengajuan, atur publikasi, moderasi, data Bino, laporan, dan akun sendiri sesuai kewenangan. | Gunakan role `admin` existing. Promosi admin melalui prosedur berwenang. Form profil dan workflow mitra tidak dapat mengubah role admin. |

Role gate dan policy objek berlaku pada server untuk baca dan mutasi. Status akses, status kemitraan, role, ownership, dan publikasi adalah atribut yang berbeda.

## 9. Information architecture

- **Publik** berisi Beranda, Kategori & Rekomendasi, empat katalog, detail wisata, Bino, dan Tentang. Detail usaha, detail produk bila diperlukan, dan hasil pencarian gabungan adalah layar turunan.
- **Autentikasi** mencakup Login Mitra dan Login Admin, registrasi calon mitra, serta Cek Email dan OTP sebagai dua tampilan satu alur. `/akun` menampung status pengajuan milik calon mitra.
- **Mitra** berisi Dashboard, Profil Usaha, Produk dan Menu, Review Masuk, dan Pengaturan Akun.
- **Admin** berisi Dashboard, Data Tempat & Usaha, Kategori, Akun Mitra, Rating & Ulasan, Data Bino AI, Laporan, dan Pengaturan. Tampilkan aksi sesuai otorisasi dan kesiapan backend.

## 10. Peta kanonis 30 halaman

**E** menandai route existing dan **U** menandai usulan. Status menilai kontrak backend terhadap cakupan layar. **IMPLEMENTED** berarti fungsi dasar tersedia, **PARTIAL** berarti hanya sebagian tersedia, dan **NOT IMPLEMENTED** berarti perilaku utama belum tersedia. **PLANNED**, **BACKLOG**, dan **DECISION REQUIRED** menunjukkan arah pekerjaan. Desain dan baseline source bersifat statis, sehingga status ini tidak menyatakan kelulusan QA runtime.

| ID | Nama file PDF aktual | Route dan nama route | Aktor | Status backend | Ketergantungan | Prioritas | Acceptance criteria |
|---|---|---|---|---|---|---|---|
| PUB-01 | Beranda ExploreSumedang - Mobile Resmi.pdf | E `/` — `home` | Publik | PARTIAL | Katalog tayang, flag daftar | P0, pencarian gabungan P1 | CTA valid, empat kategori, kurasi nyata, status daftar sesuai server. |
| PUB-02 | Kategori & Rekomendasi - ExploreSumedang.pdf | E `/kategori` — `kategori.index` | Publik | PARTIAL | Kategori aktif dan slug | P0 | Empat kategori utama, tautan filter benar, hitungan dari entri tayang. |
| PUB-03 | Detail Kategori Wisata - Explore Sumedang (Mobile).pdf | E `/wisata` — `wisata.index` | Publik | IMPLEMENTED | Destinasi tayang | P0 | Filter dan pagination dapat dipakai, kartu menuju detail sah, hasil kosong jelas. |
| PUB-04 | Detail Kategori Kuliner - Explore Sumedang (Mobile).pdf | E `/umkm?category=kuliner` — `umkm.index` | Publik | IMPLEMENTED | Kategori kuliner, usaha tayang | P0 | Kartu usaha hanya dari scope publik, filter terjaga, contoh berada pada preview. |
| PUB-05 | Detail Kategori Kerajinan - Explore Sumedang (Mobile).pdf | E `/umkm?category=kerajinan` — `umkm.index` | Publik | IMPLEMENTED | Kategori kerajinan, usaha tayang | P0 | Kartu usaha/pengrajin memakai data sah dan gambar fallback bila diperlukan. |
| PUB-06 | Detail Kategori Oleh-Oleh - Explore Sumedang (Mobile).pdf | E `/umkm?category=oleh-oleh` — `umkm.index` | Publik | IMPLEMENTED | Kategori oleh-oleh, usaha tayang | P0 | Kartu toko dan pagination berfungsi dengan filter yang sama. |
| PUB-07 | Detail Wisata - Nabawadatala Citengah.pdf | E `/wisata/{slug}` — `wisata.show` | Publik | IMPLEMENTED | Destinasi, galeri, jadwal | P0 | Slug tayang memuat detail. Draf/arsip ditolak, data opsional ditampilkan jika sah. |
| PUB-08 | Bino AI - Panduan Cerdas ExploreSumedang.pdf | E `/bino-ai` — `bino-ai.index` | Publik | PARTIAL · preview | Katalog publik, retrieval, provider | P1 | Tamu dapat bertanya, jawaban berlandaskan katalog dan tautan sah, error dapat dipulihkan. |
| PUB-09 | Tentang Kami - Explore Sumedang (Mobile).pdf | E `/tentang` — `about.index` | Publik | IMPLEMENTED | Identitas dan kontak sah | P0 | Profil independen, CTA bekerja, informasi kontak atau dukungan memiliki dasar. |
| AUTH-01 | Login Mitra - Explore Sumedang.pdf | E `/login` — `login`, `login.store` | Tamu | IMPLEMENTED · auth bersama | Guard `web`, role | P0 | Error generik, rate limit, sesi diperbarui, redirect berdasarkan role. |
| AUTH-02 | Registrasi Mitra Usaha - Explore Sumedang.pdf | E `/daftar-mitra` — `partner-applications.create`, `partner-applications.store` | Tamu/akun calon mitra yang memenuhi syarat | IMPLEMENTED · default OFF | Syarat HTTPS, flag, allowlist kategori | P0 | Consent eksplisit, pengajuan pending, akun baru role user, kegagalan validasi ditangani. |
| AUTH-03 | Login Admin - Explore Sumedang.pdf | U `/admin/login` | Tamu calon admin | PARTIAL · auth bersama | Guard `web`, role admin | P0 | Role diperiksa server, kegagalan kembali ke portal asal, akses lintas role ditolak. |
| AUTH-04 | Cek Email - Explore Sumedang.pdf | E `/verifikasi-email` — `partner-email-verification.show`, state UI usulan | Calon mitra | PARTIAL | State pengiriman OTP | P0 | Alamat tersamarkan, status transport jujur, GET tidak mengirim, jalur ke input kode. |
| AUTH-05 | Html → Body.pdf | E `/verifikasi-email`, `/verifikasi-email/kirim-ulang` — `partner-email-verification.show`, `partner-email-verification.store`, `partner-email-verification.resend` | Calon mitra | IMPLEMENTED · backend OTP | Sesi dan pengajuan pending | P0 | Enam digit termasuk nol awal, resend dikendalikan server, kode valid hanya memverifikasi email. |
| MIT-01 | Dashboard Kuliner - Mitra ExploreSumedang.pdf | E `/mitra/dashboard` — `mitra.dashboard` | Mitra | PARTIAL · role gate/Blade dasar | Approval dan ownership | P0 | Ringkasan hanya dari usaha yang boleh diakses, keadaan tanpa usaha jelas. |
| MIT-02 | Kelola Profil Usaha - Mitra ExploreSumedang.pdf | U `/mitra/profil-usaha` | Mitra | NOT IMPLEMENTED | Ownership, katalog, upload | P0 | Profil, jadwal, dan foto tervalidasi. Akses lintas owner ditolak. |
| MIT-03 | Produk dan Menu - Mitra ExploreSumedang.pdf | U `/mitra/produk` | Mitra | NOT IMPLEMENTED | Produk dan ownership | P1 | Kelola produk sendiri dengan harga/satuan, ketersediaan dan arsip aman. |
| MIT-04 | Review Masuk - Mitra ExploreSumedang.pdf | U `/mitra/ulasan` | Mitra | NOT IMPLEMENTED | Rating, scope per usaha | P1 | Daftar/ringkasan milik sendiri, lapor tanpa mengubah nilai. |
| MIT-05 | Pengaturan Akun - Mitra ExploreSumedang.pdf | U `/mitra/pengaturan` | Mitra | PARTIAL · logout tersedia | Update akun bersama | P1 | Profil sendiri, sandi saat ini diperiksa, logout POST. |
| ADM-01 | ADM-01 Dashboard - Explore Sumedang.pdf | E `/admin/dashboard` — `admin.dashboard` | Admin | PARTIAL · role gate/Blade dasar | Agregat katalog dan pengajuan | P0 | Statistik aktual, periode jelas, antrean dan shortcut berfungsi. |
| ADM-02 | ADM-02 Kelola Data Wisata - Explore Sumedang.pdf | U `/admin/wisata` | Admin | NOT IMPLEMENTED · CRUD admin | Destination, Category, galeri | P0 | Validasi, pencarian dan CRUD, publikasi serta arsip terotorisasi. |
| ADM-03 | ADM-03 Kelola Data Kuliner - Explore Sumedang.pdf | U `/admin/umkm?category=kuliner` | Admin | NOT IMPLEMENTED · CRUD admin | Modul UMKM | P0 | Varian kuliner memakai query, form, dan aksi UMKM yang sama. |
| ADM-04 | ADM-04 Kelola Data UMKM - Explore Sumedang.pdf | U `/admin/umkm` | Admin | NOT IMPLEMENTED · CRUD admin | Umkm, kategori primer, galeri | P0 | Kelola usaha dan filter Oleh-Oleh, ownership/publikasi ditetapkan server. |
| ADM-05 | ADM-05 Kelola Data Kerajinan - Explore Sumedang.pdf | U `/admin/umkm?category=kerajinan` | Admin | NOT IMPLEMENTED · CRUD admin | Modul UMKM, produk P1 | P0 | Varian kerajinan mengelola usaha, produk ditangani melalui relasi katalog. |
| ADM-06 | ADM-06 Kelola Kategori - Explore Sumedang.pdf | U `/admin/kategori` | Admin | NOT IMPLEMENTED · CRUD admin | FK, slug, tipe, pemakaian | P0 | Slug unik, aksi tampilkan dampak, kategori terpakai tidak terhapus. |
| ADM-07 | ADM-07 Kelola Akun Mitra - Explore Sumedang.pdf | U `/admin/mitra` | Admin | PARTIAL · registrasi/OTP tersedia | Approval, ownership, audit | P0 | Tinjau data privat. Keputusan valid dan atomik. Konflik dan approval ganda ditolak. |
| ADM-08 | ADM-08 Moderasi Rating & Ulasan - Explore Sumedang.pdf | U `/admin/ulasan` | Admin | NOT IMPLEMENTED | Rating dan policy moderasi | P1 | Filter/antrean, approve/reject/hide beralasan, jejak keputusan dan agregat konsisten. |
| ADM-09 | ADM-09 Data Bino AI - Explore Sumedang.pdf | U `/admin/bino-ai` | Admin | NOT IMPLEMENTED · panel admin | Katalog, rujukan/prompt, integrasi | P1 | Kelola data rujukan dan prompt minimum dengan status aktual. |
| ADM-10 | ADM-10 Laporan - Explore Sumedang.pdf | U `/admin/laporan` | Admin | NOT IMPLEMENTED · laporan | Agregat dan definisi periode | P1 | Rekap katalog/pengajuan terotorisasi. CSV opsional aman dan minim data. |
| ADM-11 | ADM-11 Pengaturan - Explore Sumedang.pdf | U `/admin/pengaturan` | Admin | PARTIAL · identitas/logout tersedia | Policy akun sendiri | P1 | Nama dapat diperbarui, perubahan sandi memvalidasi sandi saat ini, role baca saja. |

**Turunan design system V2.** Detail UMKM existing `/umkm/{slug}` (`umkm.show`), detail produk, hasil pencarian gabungan, status pengajuan di `/akun` (`account`), form CRUD dan detail pengajuan, dialog konfirmasi, serta layar error/akses ditolak adalah turunan. Gunakan pola [DESIGN.md](DESIGN.md). Layar turunan tidak menambah jumlah 30 referensi PDF.

## 11. Functional requirements

### Katalog dan produk

- Kontrak tampilan menggunakan identitas `objectType` dan `objectId` dengan tipe `destination`, `umkm`, atau `product`. Kartu membawa nama, URL detail, kategori, lokasi dan gambar/fallback, dengan badge, harga dan rating opsional yang berasal dari data sah.
- Pencarian gabungan Beranda P1 mencakup wisata dan usaha lokal. Pencarian katalog mengikuti kategori. Terapkan kebijakan cakupan pada pencarian, detail dan rekomendasi. Pertahankan `publiclyVisible()`, validasi query/parameter, pagination, pembatasan aset publik dan tautan detail yang valid. Rekomendasi awal dapat berasal dari kurasi data publik.
- Detail usaha memuat profil dan produk/menu jika tersedia. Tampilkan harga, jadwal, kontak WhatsApp, email publik, peta atau rute hanya bila data dan izin publikasinya sah. Gunakan fallback yang jujur bila tidak ada data.

### Autentikasi dan pengajuan

- Satu guard `web`. Login Mitra memakai `/login`. Login Admin diusulkan di `/admin/login` dengan validasi, limiter dan autentikasi yang dipakai bersama, konteks portal ditentukan server dan role admin diperiksa. Gunakan pesan login generik, session regeneration setelah login, dan redirect berdasarkan role. Logout memakai POST, CSRF, invalidasi sesi, dan regenerasi token.
- Registrasi calon mitra meminta nama, WhatsApp, email, nama usaha, kategori, alamat, sandi/konfirmasi serta persetujuan syarat. Backend memvalidasi consent dan versi syarat, mencatat waktu dari server, menormalkan kontak/email dan menolak konflik email. Akun existing memakai sesinya sendiri tanpa mengisi ulang field akun. Pembuatan akun baru dan pengajuan dijalankan dalam transaksi. Role baru `user`. Status awal `pending`.
- Feature flag registrasi default **OFF**. Aktivasi memerlukan versi syarat yang disetujui, URL HTTPS, data kategori aktif yang diizinkan, dan kesiapan deployment. Wisata bisa diajukan jika kategori bertipe `destination` masuk allowlist. Cek Email dan OTP memakai alur yang sama. Tampilkan notice pengiriman saat transport menerima pesan. Challenge yang aktif saja tidak membuktikan bahwa pengiriman berhasil. Tampilkan pemulihan saat pengiriman gagal. Penerimaan di inbox tidak dapat dipastikan dari respons transport.

### Mitra, admin dan laporan

- Workspace mitra menampilkan usaha yang sah, status publikasi dan tindakan terkait. Profil mencakup identitas usaha, kategori, lokasi/kontak publik, deskripsi, foto, dan jam/hari tutup. Periksa cakupan sebelum perubahan kategori dan izin setiap upload. Produk mengikuti ownership induk. Pengaturan akun mengizinkan nama sendiri, ganti sandi dengan verifikasi sandi saat ini, serta logout. Perubahan email memerlukan verifikasi ulang dan kebijakan sesi.
- Admin mengelola wisata, satu CRUD UMKM dengan varian kategori, kategori, approval, dan publikasi. Data tabel perlu pencarian, filter, aksi terotorisasi, pagination dan konfirmasi sesuai dampak. Lindungi slug yang dipakai tautan, varian katalog dan allowlist. Tunjukkan dampak deaktivasi pada katalog dan registrasi. Gunakan FK untuk mencegah penghapusan kategori yang masih dirujuk, termasuk data arsip.
- Statistik dashboard dan laporan berasal dari agregat, eager loading dan pagination yang efisien. Labeli periode dan sumber tanggal. Laporan minimum mencakup jumlah wisata/usaha, distribusi kategori, status publikasi, jumlah/status pengajuan dan rating/ulasan setelah tersedia. Hitungan role `mitra` perlu label yang tepat hingga status akses aktif tersedia. Email verified tidak membuktikan legalitas. CSV sederhana opsional dengan otorisasi, daftar kolom, minimasi data, serta sanitasi formula spreadsheet.

### Rating anonim

Tamu dapat memberi nilai integer 1–5 pada target yang tayang. Nama tampilan dan komentar opsional. Rekomendasi awal adalah moderasi sebelum publikasi. Simpan rating dan komentar asli. Admin dapat approve, reject atau hide dengan alasan dan jejak audit. Mitra hanya melihat atau melaporkan ulasan untuk target yang dikelolanya. Ulasan negatif yang sah tetap dapat tayang. Agregat desimal dihitung dari rating yang layak tampil per jenis dan ID objek. Tampilkan `Belum ada rating` jika kosong. Perlindungan spam dan pembatasan pengulangan perangkat/sesi membantu mengurangi manipulasi. Identitas anonim tidak dapat membuktikan satu manusia hanya memberi satu rating.

### Bino AI fungsional dan data minimum · P1

Pengunjung tanpa login dapat bertanya. Server memvalidasi, membatasi permintaan, mencari data katalog publik yang relevan, lalu meminta model menyusun jawaban berdasarkan hasil tersebut. Server membangun tautan detail dari ID target sah. Retrieval sederhana menjadi kandidat awal. Pemilihan provider masih terbuka. Data Bino minimum mengelola rujukan atau prompt yang sah dan status yang dapat dibuktikan.

Keluarkan Penginapan dari retrieval dan jawaban. Gunakan hanya data katalog publik yang diperlukan. Perlakukan pesan pengguna dan deskripsi katalog sebagai data tidak tepercaya. Batasi panjang, laju permintaan, waktu respons, keluaran dan biaya. Tampilkan error/fallback jika provider gagal, dan nyatakan informasi yang belum tersedia. Harga, rating, lokasi dan jadwal harus dapat ditelusuri ke sumber. API key hanya di server. Riwayat, gambar, mikrofon, vector database, realtime sync dan log kompleks masuk backlog.

## 12. User flow

1. **Publik** membuka beranda/kategori → mencari atau memilih katalog → membuka detail tayang → melihat kontak/rute atau promosi terkait bila tersedia. Bino dan rating dapat digunakan sebagai tamu saat modul aktif.
2. **Calon mitra** mengisi pendaftaran → pengajuan pending → Cek Email/OTP → email verified → melihat status di `/akun` → menerima keputusan admin.
3. **Admin** login → tinjau pengajuan, kategori dan target usaha → approve/reject → keputusan tercatat. Approve menetapkan ownership secara sah dan memberi atau mempertahankan role mitra sesuai kebijakan. Publikasi dilakukan melalui aksi terpisah.
4. **Mitra** login → buka usaha yang diotorisasi → edit profil/jadwal atau kelola produk → lihat/lapor ulasan terkait bila fitur tersedia.

## 13. Business rules

- Approval wajib memeriksa role admin, status masih pending, email verified, kelayakan kategori, pengajuan ganda, transisi dan konflik ownership. Jalankan transaksi dengan row lock yang konsisten, revalidasi setelah lock, dan beri guard/constraint terhadap approval bersamaan. Simpan admin pelaksana, keputusan, waktu, alasan penolakan, serta referensi usaha jika disetujui.
- `Umkm.owner_id` adalah ownership existing. `Destination.created_by` mencatat pembuat record. Penugasan pengelola destinasi harus eksplisit. Penetapan atau pengalihan ownership mengikuti proses sah untuk target yang sudah memiliki pengelola. Jangan mengambil alih otomatis atau mengubah role admin.
- Role, status akses akun, status pengajuan, penugasan usaha dan status publikasi memiliki transisi sendiri. Untuk suspensi atau pergantian pengelola, tetapkan dampak pada sesi aktif/remember me, usaha lain dan histori. Pertahankan data lama dan histori keputusan.
- OTP hanya untuk akun dengan pengajuan pending yang sah. Verifikasi tidak memindahkan role, menyetujui pengajuan atau memublikasikan usaha. Pemohon pending dapat melanjutkan OTP ketika daftar baru OFF. Akun sudah verified untuk email yang sama tidak perlu mengulang secara otomatis.
- Kontrol aktif mengikuti kapabilitas server. Status mitra, legalitas, kunjungan, ulasan, engine online dan realtime sync hanya ditampilkan bila didukung sumber yang sah.

## 14. Arsitektur teknis

Pertahankan Laravel 13 pada PHP 8.5, Blade, Vite, CSS/JS, Eloquent, MySQL dan guard `web`. Gunakan controller untuk orkestrasi request, Form Request untuk validasi, middleware untuk sesi/role, policy untuk resource dan aksi, serta service untuk operasi transaksional atau integrasi. Reuse scope publik, query dan komponen existing. Gunakan satu shared layout per konteks publik, auth, mitra dan admin. Tema atau varian kategori memakai modul yang sama. Definisikan batas layanan AI hanya di server. Migration terencana harus menjaga kompatibilitas data legacy, integritas referensi, backup, dan rencana pemulihan.

## 15. Data model existing dan rencana

| Entitas | Status | Kontrak minimum |
|---|---|---|
| `users` dan sesi | IMPLEMENTED | Role `user`/`mitra`/`admin`, nama, email, `email_verified_at` dan sandi ter-hash. |
| `categories`, `destinations`, `umkms` dan tabel gambar | IMPLEMENTED | Slug kategori unik, tipe `destination`/`umkm`, aktif/stabil. Katalog memakai kategori primer, status draf/terbit/arsip, timestamps, soft delete, relasi foto. |
| `partner_applications` | IMPLEMENTED · pending | Pemohon, kategori, data usaha/kontak privat, versi/waktu consent. |
| `partner_email_challenges` | IMPLEMENTED | Satu challenge per akun dengan nonce, verifier, expiry, cooldown dan hitungan percobaan. |
| Keputusan approval dan penugasan destinasi | PLANNED | Keputusan, admin, waktu, alasan dan FK target hasil. Relasi pengelola eksplisit dengan cardinality yang disepakati. |
| Produk/menu | PLANNED | ID, FK usaha, nama, deskripsi, harga Rupiah nonnegatif, satuan, foto, ketersediaan, status publikasi dan timestamps. Slug jika perlu URL. Arsip/soft delete serta pembersihan aset terkendali. |
| Rating, laporan ulasan, keputusan moderator | PLANNED | ID, target/jenis, integer 1–5, nama/komentar opsional, status dan timestamps. Validasi target, alasan/aktor keputusan dan FK eksplisit atau relasi polymorphic dengan daftar tipe dan aturan integritas. |
| Data Bino minimum | PLANNED | Rujukan publik, prompt kurasi, status/urutan jika perlu. Tanpa penyimpanan percakapan default. |
| Akses/suspensi, legalitas, analitik historis | DECISION REQUIRED | Tentukan kewenangan, dependensi dan retensi sebelum menambah penyimpanan. Analitik lanjutan di backlog. |

## 16. API dan route

Gunakan named route dan metode HTTP berdasarkan operasi. Baseline ada pada matriks dan `routes/web.php`. `/dashboard` mengarahkan sesuai role, `/akun` untuk `user`, dan `POST /logout` untuk sesi valid. `GET /umkm/{slug}` dan `GET /wisata/{slug}` hanya membaca data publik.

- OTP existing memakai `GET /verifikasi-email`, `POST /verifikasi-email` dan `POST /verifikasi-email/kirim-ulang` dengan nama `partner-email-verification.show`, `partner-email-verification.store` dan `partner-email-verification.resend`. GET membaca state dan tidak memicu email.
- Gunakan POST/PATCH/DELETE sesuai aksi untuk mutasi yang direncanakan, termasuk approval, moderasi, publikasi, upload dan profil. Pertahankan CSRF pada alur web. Jangan gunakan GET untuk aksi yang mengubah state. Route publik untuk rating dan Bino dapat memakai endpoint submit khusus yang dibatasi. API eksternal atau versi API baru memerlukan kebutuhan tersendiri.
- `GET/POST /register` (`register`, `register.store`) masih existing. **DECISION REQUIRED.** Rekomendasinya menutup registrasi umum secara aman setelah audit CTA, tes, dan dependensi serta memastikan akses akun existing.

## 17. Security requirements

- Otorisasi server pada semua objek dan record anak. Cegah IDOR/BOLA, lintas role/owner, akses draf atau privat, dan eskalasi role. Gunakan allowlist atribut untuk mass assignment, binding parameter query, serta allowlist sort dan filter. Escape konten, validasi isi/ukuran/dimensi upload, buat nama/path di server, dan cegah traversal. Simpan aset privat secara privat dan hapus aset lama hanya setelah pengganti terkonfirmasi.
- Login membatasi lima percobaan per 60 detik berdasarkan pasangan email ternormalisasi dan IP. Terapkan HTTPS dan secure cookie pada deployment. Pembuatan/perubahan sandi memakai minimum **12 karakter**, maksimum existing **72 byte** dan menolak byte NUL. Nilai sandi, konfirmasi dan OTP tidak dikembalikan sebagai old input.
- OTP memakai `random_int`, string enam digit termasuk nol awal, HMAC-SHA-256 dengan kunci aplikasi (`APP_KEY`) yang hanya tersedia di server, nonce dan ikatan akun/email/konteks. Verifikasi memakai `hash_equals`. Masa berlaku **10 menit**, maksimal **lima tebakan** per challenge, cooldown resend **60 detik**. Kirim awal/resend berbagi limit **5/akun dan 20/IP per 15 menit**. Verifikasi **10/akun dan 40/IP per menit**. Pertahankan atomic cache lock, transaksi dan row lock. Challenge sekali pakai, kode lama diinvalidasi saat resend dan challenge dikonsumsi atomik ketika berhasil.
- OTP berasal dari body tervalidasi, query dibuang, gunakan `Referrer-Policy: no-referrer` dan respons privat. Larang kode plaintext di penyimpanan aplikasi, URL, session/flash, log, queue persisten, telemetri dan error. Pengiriman sinkron setelah commit pendaftaran. Transport `log`, null dan gabungan ditolak, `array` hanya testing. Kegagalan kirim mempertahankan pengajuan. Countdown memakai state server. Tangani HTTP 429 dan `Retry-After` untuk waktu tunggu yang diberikan server.
- Moderasi, approval dan perubahan keamanan menyimpan aktor, objek, aksi, waktu dan alasan sesuai kebutuhan. Jika CSV diterapkan, netralkan cell yang dapat dieksekusi sebagai formula termasuk karakter kontrol yang mendahuluinya. Kelola secret di server dan batasi paparan pesan error.

## 18. Privacy requirements

Minimalkan data pribadi dan jelaskan tujuan, akses serta retensi data dalam kebijakan tim sebelum rilis. Kontak pengajuan, data legal dan alamat akun hanya diakses pemilik atau petugas berwenang sesuai fungsi. Kontak bisnis publik harus disetujui untuk publikasi. Batasi data pada log dan ekspor. Gunakan pengenal anonim berprivasi dan retensi terbatas untuk abuse prevention tanpa fingerprint invasif. Jangan meminta kontak wajib untuk rating. Data privat, OTP, hash dan secret tidak dikirim ke Bino. Riwayat chat memerlukan persetujuan kebijakan, akses terbatas dan retensi yang teruji.

## 19. Responsive requirements

Publik dan auth mobile first. Workspace mitra/admin beradaptasi dari desktop ke mobile. Target uji **320, 360, 375, 390, 414, 430, 768, 1024, 1280, 1440, 1920, dan 2560 CSS px**. Gunakan container fluid, area sentuh proyek **44 × 44 CSS px**, kontrol keyboard, label persisten, fokus terlihat dan reflow 320 CSS px. Izinkan scroll horizontal lokal pada kontrol/tabel yang perlu. Tidak boleh ada overflow horizontal halaman. WCAG 2.2 AA adalah target. Lihat [DESIGN.md](DESIGN.md) untuk layout, zoom 200%, pengujian browser dan perangkat.

## 20. Non-functional requirements

Optimalkan gambar, lazy load konten nonkritis, eager load relasi dan paginasi daftar. Hindari N+1 serta kerja mahal pada setiap request. Ukur performa sebelum menyatakan angka. Tangani loading, empty, error, timeout dan retry dengan state yang akurat. Gunakan operasi yang konsisten ketika retry atau saat dua admin bertindak bersamaan. Sajikan data simulasi hanya di preview yang jelas dan terisolasi. Pertahankan penelusuran katalog ketika registrasi ditutup atau layanan opsional gagal.

## 21. Acceptance criteria lintas modul

- Tamu dapat membaca katalog yang sah. Konten draf/arsip, aset privat, Penginapan setelah penerapan cakupan, serta keluaran fiktif tidak muncul pada alur publik.
- Pendaftaran dan OTP memenuhi kontrak server, memulihkan kegagalan transport, serta berakhir dengan pengajuan pending. Admin yang sah dapat memutuskan pengajuan terverifikasi sekali dengan jejak audit. Konflik, izin salah dan operasi ganda tidak mengubah data.
- Mitra dapat mengelola objek yang ditetapkan. Filter/list/detail/moderasi dan statistik membaca data yang benar. Rating, biaya AI, setting akun dan ekspor mengikuti kontrak akses serta privasi masing-masing.
- Setiap modul siap diterima bila state utama dan kegagalan diuji, regresi terfokus lulus, QA visual/keyboard relevan selesai, serta batas dan kesiapan deployment diketahui.

## 22. Testing strategy

| Area | Pengujian wajib sebelum rilis terkait |
|---|---|
| Auth dan akun | Login, validasi, limiter, regen sesi, CSRF, logout, ganti sandi dengan sandi saat ini, perubahan email bila tersedia, penolakan spoofing role. |
| Registrasi dan OTP | Flag OFF, kategori invalid, terms eksplisit, duplikat, rollback, OTP/resend, nol awal, expired, lima tebakan, rate limit akun/IP, race, mail gagal, OTP tanpa kenaikan role atau kebocoran. |
| Approval dan ownership | Cross-role, cross-owner, pemohon belum verified, approval ganda dan bersamaan, target milik orang lain, rollback, jejak keputusan, pemisahan publikasi, kontrol akses/sesi bila suspensi tersedia. |
| Katalog/produk | CRUD, validasi upload/path, mass assignment, publikasi dan draft, dependensi kategori, filter/paginasi, akses produk melalui usaha sah. |
| Rating/Bino/laporan | Rating tamu dan integer, target yang sah, agregat terpisah, moderasi, spam/XSS, pemisahan data privat AI, prompt tidak tepercaya, rate limit/timeout, integritas CSV dan otorisasi ekspor. |
| UI | Responsive, kompatibilitas browser, keyboard, focus, 200% teks, reflow, aksesibilitas, state kosong/error/sukses dan perangkat fisik sesuai ketersediaan. |

Gunakan PHPUnit dengan SQLite `:memory:` untuk tes terisolasi. Uji integrasi dan konkurensi MySQL hanya pada database testing yang sudah diverifikasi terpisah, misalnya `exploresumedang_test`. Database utama `exploresumedang` tidak boleh dipakai untuk pengujian destruktif. SMTP nyata, konkurensi MySQL, cache bersama produksi yang mendukung lock, dan QA browser masih tertunda. Baseline historis 80 tes dan 1.113 assertion belum dijalankan ulang pada finalisasi dokumen.

## 23. Prioritas P0/P1/P2

| Prioritas | Cakupan |
|---|---|
| P0 · Wajib | Shared design system, publik responsive, katalog/detail, login mitra/admin, registrasi/OTP, status calon mitra, approval dengan audit minimum, ownership, CRUD destinasi/UMKM/kategori, dashboard admin/mitra, edit profil usaha. |
| P1 · Fitur utama | Pencarian gabungan, produk/menu, rating anonim, moderasi, **Bino AI fungsional dan Data Bino minimum**, Review Masuk, pengaturan akun, laporan dasar. |
| P2 · Penyempurnaan | Google Login, reset sandi, analitik kompleks, grafik historis, ekspor kompleks, riwayat AI, input suara/gambar, realtime sync, animasi tambahan. |

Prioritas menentukan urutan dan dependensi. Fitur yang masih direncanakan tetap dicatat.

## 24. Roadmap menuju 14 Desember 2026

| Tanggal | Target |
|---|---|
| 28–29 November | Finalisasi dokumen dan fondasi UI. |
| 30 November–3 Desember | Publik responsive dan autentikasi. |
| 4–7 Desember | Admin, CRUD, approval dan ownership. |
| 7–10 Desember | Dashboard mitra, profil usaha, produk/menu. |
| 10–12 Desember | Rating, moderasi, Bino AI dan laporan dasar. |
| 13–14 Desember | Final QA, perbaikan regresi, dan deployment setelah prasyarat siap. |
| 15 Desember | Cadangan dan persiapan presentasi. |

Critical path P0 adalah fondasi UI/akses → akun dan pengajuan → OTP verified → approval transaksional → ownership → profil usaha dan publikasi yang sah. Katalog publik yang dapat dipercaya mendahului retrieval Bino. Jadwal merupakan target perencanaan dan perlu dievaluasi dari kesiapan data, integrasi dan QA.

## 25. Risiko dan keputusan tertunda

- **DECISION REQUIRED** untuk Jasa Lokal, penanganan akses/filter legacy Penginapan, penutupan `/register`, versi syarat dan allowlist registrasi.
- **DECISION REQUIRED** untuk cardinality penugasan wisata, klaim usaha existing, suspensi dan perpindahan pengelola, dampak publikasi, serta retensi arsip dan legalitas.
- **DECISION REQUIRED** untuk aturan review/edit/report/banding dan retensi, sinkronisasi status moderator, provider dan anggaran Bino, retensi data, opsi CSV, dan perubahan email/sesi akun.
- Risiko deadline meliputi ketergantungan approval/ownership, SMTP/cache deployment, data katalog yang belum layak tayang, dan QA lintas perangkat. Prioritaskan satu alur demo P0 yang aman dengan state jujur. Legalitas, pengaduan, bulk actions dan alat analitik tambahan berstatus BACKLOG hingga kebutuhan disetujui.

## 26. Status implementasi aktual

| Status | Baseline setelah audit |
|---|---|
| IMPLEMENTED | Pembacaan katalog/halaman publik dasar, guard web, login/logout, dashboard role dasar, registrasi mitra dengan flag, OTP email. |
| PARTIAL | UI publik dengan sebagian preview, layar registrasi existing, Bino GET pratinjau, workspace generik dan status calon mitra yang belum lengkap. |
| NOT IMPLEMENTED | Portal login admin khusus, approval/ownership destinasi, CRUD workspace, produk, rating/moderasi, Bino fungsional dan panelnya, laporan admin, edit profil/ganti sandi. |
| PLANNED | Adopsi design system, kontrak P0/P1, QA responsive dan aksesibilitas. |
| BACKLOG | Penyempurnaan P2 dan fitur opsional yang tercantum di atas. |
| DECISION REQUIRED | Daftar keputusan pada bagian 25. |

Checkpoint kode sebelum finalisasi dokumentasi adalah `33727412b203684bd574ae5a6368830a426d2ec0` pada `redesign/ui-ux-v2` dan `main`, dengan pesan `feat: implement secure partner email OTP verification`. Backend OTP Tahap 4C.1 telah di-commit. Audit 30/30 selesai di V2.1E.2. Status di atas adalah hasil audit source dan desain. Verifikasi runtime, SMTP, cache produksi, dan browser memerlukan tahap QA tersendiri.
