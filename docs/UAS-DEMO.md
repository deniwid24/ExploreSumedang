# Demonstrasi ExploreSumedang V3.0.8A

Mulai dengan situs production. Gunakan akun demo lokal untuk bagian privat dan perubahan data. Durasi sekitar 6 menit. [Website production](https://exploresumedang.alwaysdata.net/) · [Dokumentasi teknis](UAS-FINAL.md) · [Black-box final](UAS-BLACK-BOX.csv)

| Waktu | Skenario | Hal yang ditunjukkan |
| --- | --- | --- |
| 0:00–0:45 | Buka beranda dan kategori | Jelaskan masalah yang diselesaikan, cakupan Sumedang, dan navigasi responsif. |
| 0:45–1:45 | Buka Wisata dan UMKM, cari Curug Gorobog, lalu buka detail | Tunjukkan pencarian, data publik, galeri, dan keterangan ilustrasi kategori. Bandingkan dengan detail NOMA SPACE. |
| 1:45–2:45 | Tunjukkan Bino AI | Pakai `Ceritakan tentang Curug Gorobog` atau `NOMA SPACE`. Jika Gemini sedang tidak tersedia, tunjukkan penanda sumber fallback katalog. Untuk demo luring, aktifkan skenario lokal yang sudah disiapkan. |
| 2:45–4:20 | Tunjukkan dashboard admin dan mitra pada akun demo | Perlihatkan batas peran, moderasi, review foto, dan pengelolaan usaha milik mitra. Jelaskan verifikasi OTP lewat kotak masuk uji bila diperlukan. |
| 4:20–5:20 | Jelaskan keputusan publikasi | Tunjukkan 19 produk draf, 2 menu tanpa satuan pada daftar sumber, serta cara dry run, checksum, dan rollback membatasi perubahan batch. |
| 5:20–6:00 | Tunjukkan source dan bukti | Buka README, diagram arsitektur, hasil pengujian, dan tag rilis UAS. |

## Daftar screenshot

| Nama berkas | Layar | Lingkungan |
| --- | --- | --- |
| `01-beranda-desktop.png` | Beranda dengan judul dan navigasi | Production publik |
| `02-katalog-umkm-mobile.png` | Katalog UMKM pada viewport seluler | Production publik |
| `03-detail-curug-gorobog.png` | Detail destinasi dengan gambar dan label ilustrasi terlihat | Production publik |
| `04-detail-noma-space.png` | Profil UMKM dan label ilustrasi | Production publik |
| `05-bino-rekomendasi.png` | Pertanyaan, kartu kandidat, dan sumber jawaban aktual | Production atau demo lokal sesuai hasil |
| `06-dashboard-admin.png` | Dasbor dan menu pengelolaan katalog | Akun demo lokal |
| `07-dashboard-mitra.png` | Dasbor dan menu usaha milik mitra | Akun demo lokal |
| `08-bukti-pengujian.png` | Matriks black-box atau keluaran PHPUnit ringkas | Lokal |

Daftar ini adalah daftar pengambilan untuk presentasi. Screenshot QA lama tersimpan dalam arsip operator. Saat mengambil screenshot panel privat, gunakan data sintetis dan pastikan password, OTP, alamat email pribadi, token, serta isi backup berada di luar tangkapan.
