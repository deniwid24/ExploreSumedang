# Evaluasi pengujian fungsional ExploreSumedang V3.1.1

[Issue #2](https://github.com/deniwid24/ExploreSumedang/issues/2) · [Validasi database](../database/VALIDASI-DATABASE-V3.1.1.md) · [Matriks rilis](../UAS-BLACK-BOX-V3.1.1.csv)

## Kesimpulan

Dari 13 skenario, **8 memiliki bukti otomatis untuk perilaku inti, 4 memiliki bukti sebagian dan 1 memerlukan uji antarmuka**. Prioritas pertama adalah memastikan tombol Batal menutup dialog tanpa menghapus produk. Tidak ada hasil uji browser langsung dalam laporan ini.

| Aspek | Dasar penilaian |
| --- | --- |
| Tanggal telaah | 28 Desember 2026 |
| Versi | V3.1.1, commit CI `b2bf6e8` |
| Lingkungan | GitHub Actions, PHP 8.5.14, PHPUnit 12.5.36, SQLite terisolasi |
| Pelaksana tes otomatis | GitHub Actions, [job 161524352503](https://github.com/deniwid24/ExploreSumedang/actions/runs/52232835623/job/161524352503) |
| Hasil keseluruhan | 524 tes dan 6.532 assertion lulus. Angka ini mencakup seluruh suite. |
| Metode | Pemetaan assertion pada source ke hasil suite dan catatan staging MariaDB 27 Desember. Tidak ada pengujian manual yang diatribusikan kepada anggota kelompok. |

## Hasil berdasarkan bukti

**Inti teruji** berarti tes memeriksa keluaran utama di tingkat aplikasi. **Sebagian** berarti ada kondisi penting yang berbeda dari skenario manual. **Perlu uji UI** berarti interaksi spesifik belum dibuktikan. Data formulir pada prosedur manual adalah contoh untuk pengujian ulang.

| ID | Bukti yang tersedia dan batasnya | Cakupan | Acuan |
| --- | --- | --- | --- |
| QA-01 | Kontak tersimpan pada baris id 1. Halaman Tentang memuat tautan email, Instagram, WhatsApp dan alamat uji. | Inti teruji | A, 311-02 |
| QA-02 | Input tidak valid menghasilkan HTTP 422 dan tabel kosong tetap kosong. Mempertahankan kontak lama ketika hanya email yang salah perlu diperiksa. | Sebagian | A |
| QA-03 | Keempat nilai kontak menjadi NULL. Tautan email lama hilang dan teks Informasi sedang disiapkan muncul. | Inti teruji | A |
| QA-04 | Pengaduan tamu menghasilkan HTTP 201, sumber visitor dan status new. Subjek terbaca admin dan data pelapor tidak muncul di Tentang. | Inti teruji | B, C |
| QA-05 | Pesan pendek bersama input lain yang salah ditolak dengan HTTP 422 dan jumlah laporan tetap nol. Aturan required ada, tetapi kasus hanya pesan kosong belum terisolasi. | Sebagian | C, D |
| QA-06 | Pengaduan mitra tersimpan sebagai partner, kategori akun_mitra dan status new. Admin melihat kedua subjek. | Inti teruji | B, 311-04 |
| QA-07 | Daftar tanpa filter menampilkan kedua subjek. Filter partner hanya menampilkan subjek mitra. Urutan melepas filter lewat kontrol halaman belum diuji. | Sebagian | B |
| QA-08 | Perubahan laporan pengunjung ke done tersimpan. Laporan mitra tetap new dan tidak muncul saat filter done aktif. | Inti teruji | B |
| QA-09 | Tamu dialihkan ke login admin. Akun mitra dan pengguna biasa menerima HTTP 403 saat membuka kotak masuk. | Inti teruji | B |
| QA-10 | Produk berstatus archived hilang dari halaman publik, muncul di Arsip dan tidak masuk Sampah. | Inti teruji | E, 311-06 |
| QA-11 | Permintaan tanpa konfirmasi ditolak dan produk tetap ada. Komponen Batal memakai form dialog. Klik Batal dan keadaan produk setelah muat ulang belum dibuktikan. | Perlu uji UI | E, F |
| QA-12 | Produk yang sebelumnya diarsipkan berpindah ke Sampah dan tidak muncul di katalog. Skenario dua produk berbeda secara bersamaan masih perlu diperiksa. | Sebagian | E, 311-06 |
| QA-13 | Pemilik memulihkan produk sebagai draft. Penanda penghapusan hilang dan produk tetap tidak muncul di halaman publik. | Inti teruji | E, 311-06 |

## Indeks bukti

- A. [Pengaturan, validasi dan pengosongan kontak](../../tests/Feature/V311SupportTest.php), metode test_only_an_admin_can_change_public_contact_details_and_clear_them.
- B. [Kotak masuk dan hak akses](../../tests/Feature/V311SupportTest.php), metode test_complaints_are_private_and_an_admin_can_filter_and_update_their_status.
- C. [Penerimaan, privasi dan validasi pengaduan](../../tests/Feature/AboutComplaintTest.php).
- D. [Aturan input pengunjung](../../app/Http/Requests/StoreVisitorComplaintRequest.php).
- E. [Arsip, Sampah dan pemulihan](../../tests/Feature/PartnerWorkspaceTest.php), khususnya test_partner_trash_is_separate_from_archive_and_restores_only_as_draft.
- F. [Komponen konfirmasi](../../resources/views/components/explore/admin-confirm.blade.php) dan [halaman produk](../../resources/views/mitra/products.blade.php).
- Kode 311-xx mengacu pada [matriks pengujian rilis](../UAS-BLACK-BOX-V3.1.1.csv).

## Prosedur pengujian ulang

Gunakan lokal atau staging terisolasi dengan data fiktif, dua produk berbeda dan sesi terpisah untuk tamu, mitra dan admin. Catat nilai awal kontak dan pulihkan sesudah pengujian. Jangan mengubah production.

## Langkah dan kriteria kelulusan

| ID | Skenario | Kondisi awal dan langkah | Hasil yang diharapkan |
| --- | --- | --- | --- |
| QA-01 | Kontak admin | Admin masuk. Buka Pengaturan Kontak. Simpan qa@example.test dan alamat Kantor Uji 311. Buka Tentang di jendela privat. | Email dan alamat baru tampil di Tentang setelah dimuat ulang. |
| QA-02 | Validasi email | Dari QA-01, ubah email menjadi abc lalu coba simpan. Muat ulang Tentang. | Form menolak format salah. Email yang tersimpan sebelumnya tidak berubah. |
| QA-03 | Kontak kosong | Admin kosongkan kontak uji, simpan dan muat ulang Tentang. | Tautan email lama hilang dan informasi yang belum diisi memiliki teks pengganti. |
| QA-04 | Pengaduan pengunjung | Tanpa login, buka Tentang. Kirim satu pengaduan valid dengan subjek QA311-PUB dan kontak fiktif. Periksa kotak masuk admin. | Ada konfirmasi penerimaan. Admin melihat satu pengaduan baru dari pengunjung. Isi pesan tidak dipublikasikan. |
| QA-05 | Pengaduan tidak lengkap | Kosongkan pesan di formulir pengaduan lalu coba kirim. Periksa daftar admin. | Formulir menolak pengiriman dan tidak menambahkan laporan kosong. |
| QA-06 | Bantuan mitra | Masuk sebagai mitra uji. Kirim bantuan dengan subjek QA311-MITRA. Admin membuka laporan pengaduan. | Laporan baru terlihat dengan sumber mitra. Pengaduan QA311-PUB tetap terpisah. |
| QA-07 | Filter sumber | Setelah QA-04 dan QA-06, admin pilih filter mitra. Lalu hapus filter. | Filter mitra menampilkan QA311-MITRA dan menyembunyikan QA311-PUB. Setelah filter dihapus, keduanya tampil. |
| QA-08 | Status pengaduan | Admin tandai QA311-PUB selesai. Muat ulang dan pilih filter selesai. | QA311-PUB berstatus selesai. QA311-MITRA tetap baru dan tidak muncul pada filter selesai. |
| QA-09 | Akses kotak masuk | Keluar dari akun. Buka /admin/laporan/pengaduan sebagai tamu. | Tamu diarahkan ke login admin dan tidak melihat data pelapor. |
| QA-10 | Arsip produk | Mitra menyiapkan produk uji yang sudah tampil di katalog. Pilih Arsipkan dan konfirmasi. Periksa katalog publik dan Sampah. | Produk tidak tampil di katalog publik dan tidak masuk Sampah. |
| QA-11 | Batalkan penghapusan | Pilih produk uji kedua. Buka konfirmasi hapus, pilih Batal, lalu muat ulang. | Produk kedua tetap berada dalam daftar semula dan tidak masuk Sampah. |
| QA-12 | Sampah produk | Hapus produk uji kedua, konfirmasi, buka Sampah lalu periksa katalog. | Produk kedua tampil di Sampah dan hilang dari katalog. Produk arsip QA-10 tidak ikut masuk Sampah. |
| QA-13 | Pulihkan produk | Dari QA-12 pilih Pulihkan. Muat ulang daftar produk dan katalog publik. | Produk keluar dari Sampah, kembali sebagai draf dan belum tampil di katalog publik. |

## Prioritas pengujian lanjutan

Mulai dengan QA-11, lalu QA-02, QA-05, QA-07 dan QA-12. Untuk QA-11, catat nama serta status produk sebelum membuka dialog, pilih Batal, muat ulang dan periksa daftar asal serta Sampah. Bila produk berpindah, catat sebagai kegagalan beserta langkah reproduksi.

Saat pengujian langsung dilakukan, catat tanggal, penguji, browser, perangkat, versi aplikasi, hasil aktual dan bukti yang telah disamarkan. Pisahkan catatan tersebut dari hasil CI agar setiap kesimpulan dapat ditelusuri.
