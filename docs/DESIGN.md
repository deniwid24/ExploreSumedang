---
name: ExploreSumedang V2 Master Design System
version: "2.2"
colors:
  primary: "#246B4A"
  deep-green: "#005234"
  sidebar: "#123D2B"
  sidebar-deep: "#0E3122"
  primary-hover: "#1B543A"
  secondary: "#D9A441"
  accent: "#E87545"
  background: "#F7F8F5"
  surface: "#FFFFFF"
  border: "#E5E7E3"
  text: "#1F2933"
  secondary-text: "#4B5563"
  placeholder: "#6B7280"
  control-border: "#737D77"
  focus: "#246B4A"
  auth-background: "#F9F9FF"
  auth-text: "#141B2B"
  auth-secondary-text: "#404942"
  input-tint: "#F1F3FF"
  input-tint-subtle: "#F8F9FF"
  table-header: "#F1F3FF"
  supporting-tint: "#E9EDFF"
  success-text: "#166534"
  success-background: "#EAF5EE"
  warning-text: "#755100"
  warning-background: "#FBE4BF"
  error-text: "#B42318"
  error-background: "#FEF3F2"
  info-text: "#174A6E"
  info-background: "#EEF5FB"
typography:
  heading: Poppins
  body: Inter
spacing:
  base: 4px
  compact: 8px
  card-gap: 12px
  gutter-mobile: 16px
  gutter-desktop: 24px
  section: 32px
  section-large: 48px
radius:
  small: 8px
  control: 12px
  card: 16px
  pill: 999px
---

# ExploreSumedang V2 — Master Design System

## 1. Versi dan referensi desain

**Versi 2.2 · 28 November 2026 · Acuan implementasi V2**

Mengacu pada 30 PDF di folder Figma ExploreSumedang V2 dan hasil audit V2.1A–V2.1E.2. ID dan nama file kanonis, route, prioritas, aturan bisnis, serta status backend ada di [PRD.md](PRD.md#10-peta-kanonis-30-halaman). Ukuran hasil audit memakai unit PDF. Ukuran CSS pada dokumen ini adalah target implementasi yang harus disesuaikan dengan viewport dan hasil QA. Layar turunan mengikuti sistem ini.

## 2. Filosofi visual

Utamakan informasi yang dibutuhkan pengunjung dan tindakan yang benar-benar tersedia. Gunakan hierarki yang jelas, label ringkas berbahasa Indonesia, dan data lokal yang sah. Pertahankan orientasi pengguna di katalog, formulir, dan workspace dengan pola navigasi dan status yang konsisten.

## 3. Identitas merek

Gunakan nama ExploreSumedang dan logo proyek yang disetujui. Jaga proporsi, warna, kejernihan, dan ruang bebas logo. Wordmark teks menjadi fallback. Produk adalah karya independen kelompok mahasiswa. Hindari lambang pemerintah, klaim dukungan instansi, segel legalitas, dan badge resmi tanpa dasar. Bedakan badge publikasi, verifikasi email, status pengajuan serta status kemitraan.

## 4. Design tokens

Front matter mencatat palet V2. Gunakan token sesuai konteks berikut.

| Konteks | Penggunaan |
|---|---|
| Publik dan workspace | Primary `#246B4A`, deep green `#005234`, hover kandidat `#1B543A`. Background `#F7F8F5`, surface `#FFFFFF`, border dekoratif `#E5E7E3`, teks `#1F2933`/`#4B5563`. Gold `#D9A441` dan terakota `#E87545` menjadi aksen dengan teks yang tetap terbaca. |
| Auth | Background PDF `#F9F9FF`, teks `#141B2B`/`#404942`. Surface putih untuk kartu dan field registrasi. Fill input terukur `#F1F3FF` dan `#F8F9FF` pada varian login. Pertahankan batas kontrol yang terlihat meskipun fill pucat. |
| Admin | Sidebar `#123D2B`, sidebar deep `#0E3122`, state aktif hijau dengan teks/indikator. Tabel atau panel pendukung memakai `#F1F3FF`/`#E9EDFF` sesuai fungsi. |
| Status dan fokus | Token semantik pada front matter adalah keputusan implementasi. Padukan warna dengan label dan/atau ikon. Warning auth mengambil acuan panel PDF `#FBE4BF`/`#755100`. Gunakan `#737D77` sebagai kandidat border kontrol, `#246B4A` untuk focus ring pada surface terang dan warna fokus terang pada sidebar. |

`#6B7280` adalah kandidat placeholder yang tetap memerlukan uji pada surface aktual. Border dekoratif tidak cukup sebagai satu-satunya batas field. Border slot OTP terukur `#BFC9C0` berada pada rasio sekitar 1,62:1 terhadap latarnya. Naikkan kontras batas dan pastikan fokus terlihat. Gunakan kontras sesuai bagian 19.

## 5. Typography

Poppins untuk heading dan Inter untuk isi, label, navigasi, tombol dan kontrol adalah kandidat implementasi. Nama font asli ekspor PDF belum terverifikasi. Sediakan fallback system sans-serif dan jangan mengubah tipografi logo.

| Peran | Ukuran/line height CSS | Bobot |
|---|---|---|
| H1 publik dan workspace | 28–32/36–40 px, naik jika ruang cukup | 600–700 |
| Judul auth | 24–28/32–36 px | 600–700 |
| H2, H3 dan judul kartu | 22/28 px dan 18/24 px | 600 |
| Isi utama dan field | 16/24–26 px | 400 |
| Label, navigasi, deskripsi ringkas | 14/20 px | 400–600 |
| Caption dan metadata pelengkap | 12/18 px | 400–500 |
| Tombol | 14–16/20–24 px | 600 |

Pakai angka tabular bila tersedia untuk OTP, harga dan KPI. Judul panjang dan label harus dapat wrap. Satu H1 per layar dan hierarki heading tetap teratur.

## 6. Spacing

Gunakan skala **4, 8, 12, 16, 24, 32 dan 48 CSS px**. Gutter publik mobile sekitar 16, gap kartu katalog 12–14, label ke field sekitar 8, jarak antar field sekitar 16. Panel workspace memakai padding proporsional dengan gutter 24–32 pada desktop. Gunakan jarak antarbagian 24–32, dengan ruang lebih besar bila konteksnya berubah. Konten teks menentukan tinggi komponen.

## 7. Radius dan shadow

Gunakan radius 8 untuk baris navigasi dan kontrol kompak, 12 untuk input/kartu kecil, 16 untuk panel, dan pill untuk badge atau search yang membutuhkan bentuk itu. Search publik memakai radius sekitar 24. Gunakan shadow ringan untuk elevasi panel dan shadow yang lebih jelas untuk drawer/modal. Border tetap menunjukkan pemisah saat shadow tidak terlihat.

## 8. Iconography

Pakai satu gaya ikon garis dengan ukuran konsisten. Untuk kontrol ikon saja, sediakan nama aksesibel dan target efektif 44 × 44 CSS px. Gunakan teks atau label selain warna untuk status. Ikon dekoratif disembunyikan dari teknologi bantu. Bintang menampilkan nilai dengan teks yang setara.

## 9. Image guidelines

Gunakan foto yang memiliki izin dan sesuai objek. Media kartu katalog acuan 4:3. Pertahankan rasio saat crop dan sediakan dimensi intrinsik agar layout stabil. Fallback netral ditampilkan bila foto belum tersedia. Alt menjelaskan isi bermakna dan kosong untuk dekorasi. Jangan menampilkan foto contoh sebagai lokasi aktual. Gunakan aset responsif dan lazy loading untuk gambar nonkritis. Preview upload menjelaskan perubahan, kegagalan dan cara mengganti/menarik foto.

## 10. Shared components

| Komponen | Spesifikasi |
|---|---|
| Navigasi, topbar, breadcrumb | State aktif berdasarkan route dengan `aria-current`, menu mencapai semua kontrol saat keyboard digunakan, kembali menuju tujuan bernama yang aman. |
| Page heading dan alert | Judul, deskripsi singkat bila dibutuhkan, dan aksi utama. Alert memakai teks yang jelas, ikon serta hubungan ke aksi pemulihan. |
| Kartu katalog dan detail | Foto/fallback, nama, kategori, lokasi, tautan detail. Badge, harga, rating dan kontak hanya dari data sah. |
| Kartu statistik | Label, nilai, periode dan sumber makna angka. Tampilkan 0 hanya untuk hitungan nyata. Jika modul belum ada, gunakan empty/unavailable. Grafik bila tersedia memakai sumbu, unit dan ringkasan teks/tabel. |
| Search, filter dan pagination | Label jelas, tombol reset yang dapat difokuskan, query/filter tetap pada pagination, hasil kosong menjelaskan opsi pencarian ulang. |
| Data table | Heading kolom semantik, status, dan aksi bernama. Sort/filter terlihat. Bungkus pada region scroll lokal jika dibutuhkan. Pada kartu mobile, pertahankan label field. |
| Form field dan upload | Label persisten, hint dan error terhubung, tipe input/autofill sesuai, tombol mata aksesibel. Foto memiliki preview, indikator proses/gagal dan batas file sesuai validasi server. |
| Badge, empty dan error | Label status dengan teks dan warna. State tidak mengarang nilai. Sediakan tindakan lanjut yang didukung. |
| Tombol dan dialog konfirmasi | Nama spesifik per aksi, pending/success/error terlihat. Dialog menyatakan konsekuensi, menawarkan batal, dan mengembalikan fokus. |
| Rating dan chat | Rating memakai satu kelompok kontrol bintang dengan nilai tekstual. Chat memakai composer, prompt opsional, loading, error/retry, dan kartu tautan hasil katalog sah. |

Terapkan komponen admin bersama pada ADM-01–ADM-11. Reuse handler, form, tabel, query serta CSS master data sesuai kontrak. Kuliner dan Kerajinan memakai varian modul UMKM. Oleh-Oleh tersedia melalui filter Data UMKM.

## 11. Public layout

Acuan mobile audit adalah frame **390 unit PDF**, gutter sekitar **16** dan header sekitar **64**. Target CSS memakai container fluid, header sekitar **64 CSS px**, search sekitar **48 CSS px/radius 24**, kartu radius 12–16 dan media 4:3. Gunakan dua kolom katalog jika label tetap terbaca, satu kolom bila ruang sempit, dan perluas grid bertahap.

Gunakan logo, navbar desktop dan drawer mobile sekitar **285 CSS px** dengan batas berdasarkan lebar layar. Jika bottom nav dipakai pada halaman publik sesuai pola existing, beri ruang untuk safe area dan fokus, serta aktifkan route yang benar. Empat kategori utama tampil konsisten pada navigasi katalog, rekomendasi dan pencarian. Tautan detail, kontak, peta dan aksi daftar mengikuti kesiapan data serta flag.

## 12. Authentication layout

Satu shared auth layout dengan logo, judul, deskripsi, panel dan tautan kembali opsional. Field sekitar **52 CSS px** tinggi/radius **12**, gutter **16–24 CSS px**. Kartu login dapat memakai batas lebar **420–500 CSS px** pada desktop. Registrasi satu kolom pada layar kecil. Shell mengizinkan scroll alami dengan keyboard terbuka. Gunakan `autocomplete` yang sesuai untuk email, sandi saat ini dan sandi baru.

Login memiliki label persisten, toggle sandi dan opsi Ingat Saya. Pemilihan role berasal dari server. Form mulai kosong. Google Login dan reset sandi mengikuti prioritas di PRD. Registrasi mengelompokkan Data Pemilik, Data Usaha dan Keamanan Akun, mempertahankan persetujuan yang belum dicentang, dan menampilkan petunjuk sandi minimal 12 karakter.

Cek Email dan OTP memakai container serta alur yang sama. Cek Email menampilkan email tersamarkan dari akun aktif dan status pengiriman yang dapat dibuktikan. OTP menggunakan satu input teks aksesibel, mode numerik, `autocomplete="one-time-code"`, paste kode penuh, nol awal, dan enam slot visual dekoratif. Slot acuan visual sekitar 44 × 52 dengan gap 8–10 bila tersedia. Pada layar kecil, kecilkan gap atau lebar slot hingga muat. Target sentuh berlaku pada input sebenarnya. Resend berbasis state server dengan countdown informasional. Jangan mengumumkan setiap detik ke pembaca layar. Sediakan state salah, expired, batas percobaan, gagal kirim, cooldown, dan verifikasi berhasil dengan status pengajuan yang tetap akurat.

## 13. Mitra workspace

Satu topbar dengan identitas usaha, aksi menu, dan drawer mobile sekitar **280 CSS px**. Sidebar desktop dan susunan kolom adaptif adalah rekomendasi implementasi. Gunakan navigasi Beranda, Produk/Menu, Review dan Pengaturan sesuai izin. Kartu sekitar radius **16 CSS px**. Statistik memakai grid fleksibel. Form profil dikelompokkan berdasarkan informasi, lokasi/kontak, foto dan jam. Produk/ulasan berbentuk daftar yang mudah dipindai pada layar kecil. Pemilihan usaha, bila diperlukan, hanya memuat objek yang diotorisasi. Gunakan fallback ketika mitra belum memiliki usaha yang ditetapkan.

## 14. Admin workspace

Frame desktop referensi **1280 unit PDF**. Target awal **256 CSS px** untuk sidebar, sekitar **64 CSS px** untuk topbar, gutter **24–32 CSS px**, radius kartu **12–16 CSS px**, dan filter sekitar **44 CSS px** tinggi. Empat PDF terakhir mempertahankan ukuran frame yang sama dan sebagian konten terpotong. Implementasi memakai tinggi konten alami.

Latar sidebar desktop mengikuti seluruh tinggi halaman. Navigasi internal sticky setinggi viewport dengan scroll independen. Logout tetap terjangkau. Area utama memiliki `min-width: 0`. Pada mobile, gunakan drawer, topbar yang dapat wrap, grid statistik fleksibel dan scroll tabel lokal. Gunakan breadcrumb yang sesuai route aktif. Tampilkan peran sebagai Admin sesuai kontrak server. Notifikasi, statistik, audit, sinkronisasi dan badge legalitas hanya muncul saat data atau aksi tersedia.

## 15. Spesifikasi 30 halaman

ID merujuk ke file aktual pada [matriks PRD](PRD.md#10-peta-kanonis-30-halaman). Kolom berikut menetapkan komposisi dan state visual tiap layar.

| ID | Layar | Tampilan dan interaksi |
|---|---|---|
| PUB-01 | Beranda | Header, hero, pencarian, empat kategori, rekomendasi dan CTA mitra/Bino sesuai state. |
| PUB-02 | Kategori & Rekomendasi | Grid empat kategori, pencarian serta kartu rekomendasi atau state kosong. |
| PUB-03 | Kategori Wisata | Kartu destinasi dengan foto, lokasi/tiket bila ada, filter serta pagination. |
| PUB-04 | Kategori Kuliner | Kartu usaha kuliner, konteks lokasi, pencarian dan filter kategori. |
| PUB-05 | Kategori Kerajinan | Foto karya/usaha atau fallback, jenis kerajinan, lokasi, dan tautan detail. |
| PUB-06 | Kategori Oleh-Oleh | Kartu toko, label kategori dan informasi/rentang harga bila tersedia. |
| PUB-07 | Detail Wisata | Galeri, identitas, deskripsi, tiket/jam, kontak/peta sah, dan fallback informasi. |
| PUB-08 | Bino AI | Header, prompt, composer, hasil dengan tautan, loading, error/retry dan unavailable yang jelas. |
| PUB-09 | Tentang Kami | Profil independen, visi/misi, kontak dan CTA yang dapat digunakan. |
| AUTH-01 | Login Mitra | Logo, judul mitra, email dan sandi, ingat saya, alert dan CTA daftar bersyarat. |
| AUTH-02 | Registrasi Mitra | Tiga kelompok field, konsen eksplisit, aksi submit, dan state registrasi tutup. |
| AUTH-03 | Login Admin | Varian auth dengan identitas Portal Admin, email/sandi dan pesan generik. |
| AUTH-04 | Cek Email | Ikon email, alamat tersamarkan, status pengiriman dan CTA ke OTP. |
| AUTH-05 | Verifikasi OTP | Input tunggal enam digit, 6 slot visual, status waktu/resend, verifikasi dan pemulihan. |
| MIT-01 | Dashboard Mitra | Kartu ringkasan usaha, aksi edit, KPI nyata dan ulasan terkait jika tersedia. |
| MIT-02 | Kelola Profil Usaha | Form lokasi/kontak/jadwal, foto sampul, kesalahan per field dan konfirmasi hasil. |
| MIT-03 | Produk dan Menu | Daftar foto/nama/harga/ketersediaan, pencarian/filter, tambah/edit/arsip. |
| MIT-04 | Review Masuk | Agregat per objek, filter bintang, isi dan status ulasan, aksi lapor jika tersedia. |
| MIT-05 | Pengaturan Akun | Identitas akun sendiri, perubahan sandi, bantuan jika tersedia, logout. |
| ADM-01 | Dashboard | KPI nyata, antrean pengajuan, shortcut ke modul aktif, dan sumber periode. |
| ADM-02 | Kelola Data Wisata | Tabel foto/nama/kategori/lokasi/tiket/status, search/filter dan aksi publikasi/arsip. |
| ADM-03 | Kelola Data Kuliner | Tabel UMKM dengan filter kuliner, aksi dan pagination bersama. |
| ADM-04 | Kelola Data UMKM | Tabel induk nama/pemilik/kategori/kecamatan/status, termasuk filter Oleh-Oleh. |
| ADM-05 | Kelola Data Kerajinan | Varian UMKM berfilter kerajinan, dengan konteks usaha dan produk bila tersedia. |
| ADM-06 | Kelola Kategori | Daftar slug/tipe/aktif/pemakaian, pencarian, dan feedback dampak deaktivasi. |
| ADM-07 | Kelola Akun Mitra | Antrean dan detail privat, badge email verified terpisah dari approval, approve/reject dengan konfirmasi. |
| ADM-08 | Moderasi Rating & Ulasan | Daftar dan filter status/objek/bintang, komentar, detail dan alasan keputusan. |
| ADM-09 | Data Bino AI | Rujukan publik, pencarian/filter, prompt kurasi dan status integrasi aktual. |
| ADM-10 | Laporan | Agregat dasar, filter tanggal/kategori, periode dan format, CSV bila tersedia. |
| ADM-11 | Pengaturan | Profil admin, update nama/sandi, role baca saja, logout, sesi lain hanya jika didukung. |

## 16. Halaman turunan

Detail UMKM, detail produk, pencarian gabungan, status pengajuan di `/akun`, form tambah/edit dan detail CRUD, dialog konfirmasi serta halaman error adalah **turunan design system V2**. Kelompok ini tidak memiliki PDF khusus dalam set 30. Gunakan komponen induk dan respons error dari backend. Status pengajuan menampilkan pemilik dan langkah berikutnya hanya bagi akun berwenang. Dialog approve/reject, arsip, unggah, atau perubahan keamanan menjelaskan tindakan serta konsekuensinya.

## 17. Interactive behavior

- Gunakan keadaan default, hover, focus, pressed, loading, disabled dan hasil. Aksi utama mempunyai verb yang spesifik. Cegah submit ganda pada UI dan pertahankan perlindungan server.
- Drawer/modal mengelola fokus saat dibuka, dapat ditutup dengan Escape, dan mengembalikan fokus. Gunakan fokus awal yang relevan. Untuk dialog destruktif, tampilkan batal dan konfirmasi secara jelas.
- Filter dan pencarian bisa digunakan dengan keyboard. Sediakan reset dan pertahankan query saat pagination. Gunakan kembali hasil atau posisi scroll bila sesuai konteks.
- Tampilkan hasil submit dan error yang dapat dipulihkan. Alert yang muncul setelah tindakan diumumkan seperlunya. Status berwarna tetap memiliki label. Loading tidak menyiratkan penyelesaian atau keberhasilan.
- Form profil/OTP/password tidak memunculkan nilai sensitif pada pesan sukses, error, telemetri maupun hint. Aksi yang belum memiliki backend ditampilkan sebagai unavailable sesuai kebutuhan pengguna.

## 18. Responsive behavior

Mobile first untuk publik/auth. Admin dan mitra beradaptasi dari desktop ke mobile. Gunakan container fluid, CSS Grid, Flexbox, media query, responsive images, dynamic viewport units dengan fallback, safe-area inset, serta teks dan label yang dapat wrap. Ukuran dari PDF tidak menjadi lebar body atau tinggi halaman. Pada layar lebar, batasi panjang baris dan jaga keterbacaan tabel. Pada layar sempit, susun panel satu kolom dan izinkan scroll horizontal lokal pada tabel atau kontrol yang membutuhkannya.

Uji **320, 360, 375, 390, 414, 430, 768, 1024, 1280, 1440, 1920, dan 2560 CSS px**. Verifikasi Chrome Android, Safari iPhone, Chrome desktop, Edge dan Firefox sejauh lingkungan memungkinkan. Catat pengujian browser simulasi dan perangkat fisik secara terpisah. Uji tinggi viewport pendek, landscape, safe area, keyboard terbuka pada auth dan Bino, serta tidak adanya overflow horizontal halaman.

## 19. Accessibility

Target **WCAG 2.2 AA**. Gunakan fokus terlihat, urutan Tab/Shift+Tab, Enter/Space, Escape dan focus restoration. Label input persisten, hubungkan error/hint ke field, serta tandai invalid secara semantik. Kontras teks normal minimal **4,5:1**, teks besar **3:1** dan komponen nonteks yang relevan **3:1**. Target sentuh proyek **44 × 44 CSS px**. Sediakan alt text, hierarki heading, `aria-current`, landmark, status yang dapat dibaca tanpa warna, dan dukungan reduced motion. Verifikasi reflow pada **320 CSS px** dan pembesaran teks **200%**. Laporan kepatuhan memerlukan pengujian browser, keyboard dan teknologi bantu.

## 20. Loading, empty, error dan state produk

| State | Perilaku visual |
|---|---|
| Default / Loading | tampilkan informasi sah dan kesiapan aksi. Indikator memuat singkat dengan ruang yang stabil. |
| Empty / No search result | jelaskan apakah data kosong atau filter terlalu sempit. Tawarkan hanya aksi yang tersedia. |
| Error / Success | pesan spesifik dan pemulihan. Sukses hanya setelah respons server yang sah. |
| Disabled / Registration closed | kontrol sungguh tidak interaktif. Jika pendaftaran tertutup, arahkan pengguna ke konteks yang relevan. |
| Pending / Email verified | badge berbeda. Verifikasi email dapat tampil bersama status menunggu peninjauan. |
| Approved / Rejected | label keputusan dan tindakan berikutnya. Alasan privat hanya untuk pengguna berwenang. |
| Unauthorized / Archived | tampilkan informasi minimum dan tujuan aman. Aksi publikasi ulang mengikuti izin. |
| No rating / No image | gunakan `Belum ada rating` dan fallback foto netral. |
| AI unavailable | tampilkan gangguan atau batas layanan, retry jika sesuai, dan tautan menuju penelusuran katalog. |

## 21. Implementation guidelines

Gunakan Blade, Vite, CSS dan JS existing dengan komponen yang dapat dipakai ulang. Mulai dari token dan shell bersama, lalu adopsi per kelompok tanpa mengulang logic controller atau query. Gunakan named route pada navigasi. Cocokkan state dengan response server dan pertahankan alur auth, OTP, upload serta scope publik. Terapkan pending/disabled dan error pada level komponen. Kontrol administratif tetap memerlukan policy server. Rujuk prioritas dan acceptance per layar di [PRD.md](PRD.md). Perubahan visual dilakukan terpisah dari perluasan fitur yang memerlukan kontrak backend baru.

## 22. Visual acceptance criteria

- Keempat konteks berbagi token inti dan memakai varian yang sesuai. Judul, breadcrumb, aksi, status, dan navigasi aktif cocok dengan route serta keadaan pengguna.
- Kartu, tabel, form, dan panel dapat digunakan di seluruh target viewport. Tidak ada pemotongan label esensial, overflow halaman, sidebar terpotong, atau aksi yang tertutup keyboard.
- Form dapat diselesaikan dengan keyboard. Focus ring, label/error, dialog, drawer, OTP paste/autofill, dan target sentuh berfungsi sesuai spesifikasi.
- Empty/error/success sesuai data dan kewenangan server. Placeholder, badge, rating, statistik, identitas, dan status Bino menyatakan kemampuan aktual.
- Review dilakukan pada data kosong, nominal, panjang dan gagal, serta kondisi lintas role. Catat browser/perangkat, viewport, dan hasil aksesibilitas yang benar-benar diuji. PDF dan audit statis adalah acuan visual. QA responsive dan WCAG masih tertunda sampai implementasi diuji.
