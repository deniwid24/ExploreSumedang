# ExploreSumedang V3.1.1 · Catatan rilis
[README](../README.md) · [ERD dan inventaris database](ERD-V3.1.1.md) · [Matriks QA](UAS-BLACK-BOX-V3.1.1.csv)

## Identitas dan ruang lingkup

ExploreSumedang merupakan proyek UAS Pemrograman Berbasis Web, Kelompok 3, Universitas Sebelas April. Aplikasi mempertemukan informasi wisata dan UMKM dengan pengunjung, mitra, dan administrator. V3.1.1 diaktifkan di hosting pada 27 Desember 2026; source kemudian disinkronkan ke branch `release/v3.1.1` pada 28 Desember. Rilis ini melanjutkan V3.1.0 tanpa mengubah lockfile atau mengganti riwayat Git.

| Komponen | Lingkungan |
| --- | --- |
| Backend | Laravel 13.46.0 dan PHP 8.5.14 pada hosting |
| Frontend | Blade, CSS, JavaScript, Tailwind CSS 4, Vite 8 |
| Database | MariaDB 11.8.10 pada hosting; SQLite dalam memori untuk suite standar |
| Deploy | [ExploreSumedang](https://exploresumedang.alwaysdata.net/) |
| Source sinkronisasi | Commit [2e74532](https://github.com/deniwid24/ExploreSumedang/commit/2e74532ef00faa890cc99872144e889e6dec274a) |

## Perubahan V3.1.0 dan V3.1.1

| Fitur | Perilaku |
| --- | --- |
| Kontak pengelola | Admin membuka Pengaturan → Kontak publik. Email, nama pengguna Instagram, WhatsApp, dan alamat dapat disimpan atau dikosongkan. Halaman Tentang menampilkan nilai yang tersimpan. |
| Pengaduan publik | Formulir Tentang menyimpan kontak dan isi pesan secara privat. Tidak ada pengiriman email otomatis. |
| Bantuan mitra | Formulir Pusat Bantuan Mitra masuk ke kotak pengaduan yang sama dengan sumber mitra. |
| Kotak masuk admin | Admin membuka Pengaduan melalui sidebar atau Laporan. Pesan dapat difilter menurut sumber dan status Baru, Diproses, Selesai. Tautan email/WhatsApp membuka aplikasi eksternal untuk balasan manual. Tidak ada riwayat balasan yang disimpan di database. |
| Produk mitra | Arsip mempertahankan data tanpa publikasi. Hapus Produk memindahkan data ke Sampah; pemulihan menjadikan produk draf, bukan langsung menerbitkannya. Tidak ada hapus permanen pada antarmuka ini. |
| Profil dan Bino | Foto profil admin/mitra, quick prompt admin Bino, perbaikan bentuk avatar, dan pintasan Bino publik yang mengikuti viewport. |
| Detail mobile | Tombol rute dan kontak tetap terlihat saat halaman detail wisata dan UMKM digulir pada layar mobile. |

## Perubahan skema

V3.0.8A memiliki 17 migration dan 20 tabel. V3.1.0 menambah tiga migration (dua tabel baru dan kolom foto profil), sehingga menjadi 20 migration dan 22 tabel. V3.1.1 menambah tiga migration (satu tabel baru, dua kolom pengaduan, dan satu kolom soft delete), sehingga menjadi **23 migration dan 23 tabel** pada MariaDB production.

| Migration V3.1.1 | Perubahan |
| --- | --- |
| `2026_12_27_000001_create_site_contacts` | Tabel kontak publik, baris aplikasi menggunakan ID 1. |
| `2026_12_27_000002_add_inbox_fields_to_visitor_complaints` | `source` default `legacy`, `status` default `new`. |
| `2026_12_27_000003_add_trash_to_umkm_products` | `deleted_at` nullable; model memakai soft deletes. |

Pengaduan lama tanpa sumber tercatat tetap dapat dibaca dengan kunci aplikasi asli. Kolom `full_name`, `contact`, `subject`, dan `message` menggunakan cast terenkripsi; kategori, sumber, dan status bukan kolom terenkripsi. Tidak ada foreign key pengguna pada `visitor_complaints` karena sumber publik juga dapat mengirim pengaduan sebagai tamu.

## Skenario demonstrasi dan penerimaan

Gunakan akun/demo serta data uji yang berizin pada lingkungan terisolasi untuk aksi tulis. Jangan menggunakan data pribadi pengunjung sebagai fixture.

1. Buka beranda, halaman kategori, detail wisata dan detail UMKM. Pada layar mobile, gulir halaman detail dan periksa tombol rute/kontak. Buka pintasan Bino dan pilih quick prompt.
2. Login sebagai admin; buka Pengaturan → Kontak publik. Masukkan kontak demo, simpan, dan periksa halaman Tentang. Kosongkan kembali nilai demo bila diperlukan.
3. Sebagai tamu, kirim pengaduan contoh; sebagai mitra, kirim bantuan contoh. Pastikan keduanya muncul di Pengaduan admin dengan sumber berbeda.
4. Filter sumber/status di kotak masuk admin, perbarui status contoh, dan pastikan balasan email/WhatsApp membuka tujuan yang sesuai. Jangan mengirim pesan nyata tanpa izin.
5. Sebagai mitra, buat produk draf contoh. Uji arsip, Hapus Produk, filter Sampah, dan Pulihkan sebagai draf. Pastikan produk Sampah/draf tidak terlihat di katalog publik. Uji penolakan akses pengguna yang tidak memiliki usaha tersebut.

## Bukti pengujian dan batasannya

Hasil historis berasal dari catatan terminal operator saat persiapan dan aktivasi. Hasil regresi GitHub Actions pada 28 Desember diverifikasi langsung dari job log.

| Checkpoint | Hasil yang dilaporkan |
| --- | --- |
| Paket V3.1.0 | 520 tes SQLite, 6.374 assertion, build Vite lulus. |
| V3.1.1 terisolasi SQLite | 23 migration, kompilasi Blade, alur kontak, pengaduan, hak akses admin, arsip, Sampah dan pemulihan lulus. |
| V3.1.1 staging MariaDB | 23 migration dan 23 tabel; snapshot 5 tabel lama cocok; contoh kontak, pengaduan terenkripsi, perubahan status, dan alur produk lulus. Perubahan data contoh dibatalkan. |
| Aktivasi production 27 Desember | Backup tervalidasi; 3 migration tambahan berhasil; isi 5 tabel lama cocok, 3 pengaduan lama tetap terbaca. Pemeriksaan 7 endpoint/aset publik HTTP 200 dan 3 endpoint privat HTTP 302 untuk tamu lulus. |
| Sinkronisasi source 28 Desember | 33 checksum ekspor valid; 23 file patch V3.1.1 cocok, 8 file hotfix aktif ditambahkan. 2 aset percobaan drag tidak dimasukkan. Riwayat branch sebelumnya dipertahankan. |
| Suite PHPUnit sesudah sinkronisasi | [GitHub Actions · 28 Desember 2026](https://github.com/deniwid24/ExploreSumedang/actions/runs/52232835623), commit `b2bf6e8`: **524 tes, 6.532 assertion lulus** dengan PHP 8.5.14, SQLite dalam memori, mailer array dan Gemini nonaktif. Instalasi Composer dari lockfile, npm ci, dan build Vite lulus. |

Build dan pengujian otomatis tidak menggantikan uji visual perangkat atau uji akhir mandiri. Regresi terbaru menjalankan suite standar SQLite, bukan seluruh suite integrasi MariaDB. Log build melaporkan optimasi fontaine opsional yang belum tersedia dan peringatan runtime Node pada Actions, tanpa kegagalan. Pemeriksaan HTTPS menyatakan respons halaman, bukan bukti seluruh transaksi production. Dokumentasi ini tidak menyalin kredensial, database production, pengaduan nyata, foto unggahan pengguna, atau kunci aplikasi. Untuk detail historis V3.0.8A, lihat [laporan final lama](UAS-FINAL.md).
