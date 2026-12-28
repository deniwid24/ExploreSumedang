# Validasi database dan ERD ExploreSumedang V3.1.1

[Issue #2](https://github.com/deniwid24/ExploreSumedang/issues/2) · [ERD](../ERD-V3.1.1.md) · [SRS kelompok](../srs/SRS-ExploreSumedang-Kelompok-3.docx)

## Ruang lingkup dan hasil telaah

Telaah statis ini membandingkan migration pada [tag v3.1.1](https://github.com/deniwid24/ExploreSumedang/tree/v3.1.1/database/migrations) dengan inventaris ERD dan deskripsi data pada SRS. Pemeriksaan 28 Desember 2026 menggunakan kode rilis, ERD dan laporan staging 27 Desember. Kueri pada bagian akhir disertakan untuk reproduksi. Tidak ada koneksi baru ke MariaDB dalam pemeriksaan ini.

Inventaris ERD memuat **23 tabel**. Dalam 23 berkas migration, metode `up()` mendefinisikan 22 tabel lewat `Schema::create`. Laravel mengelola tabel riwayat `migrations` secara terpisah. Jumlah berkas dan jumlah tabel kebetulan sama. Satu migration dapat membuat beberapa tabel atau hanya mengubah kolom.

| Versi | Migration kumulatif | Tabel termasuk migrations | Perubahan terhadap versi sebelumnya |
| --- | ---: | ---: | --- |
| 3.0.8A | 17 | 20 | Acuan deskripsi data Bab III SRS |
| 3.1.0 | 20 | 22 | Pengaduan, pintasan Bino dan kolom foto profil |
| 3.1.1 | 23 | 23 | Kontak publik, sumber dan status pengaduan, Sampah produk |

## Pemetaan migration ke tabel

Tautan pada kolom kedua membuka sumber untuk pemeriksaan ulang. Nomor urut di bawah merupakan referensi dokumen, bukan nomor batch MariaDB.

| No. | Migration | Tabel yang disentuh | Operasi utama |
| ---: | --- | --- | --- |
| 1 | [0001_01_01_000000](../../database/migrations/0001_01_01_000000_create_users_table.php) | `users`, `password_reset_tokens`, `sessions` | Buat tabel |
| 2 | [0001_01_01_000001](../../database/migrations/0001_01_01_000001_create_cache_table.php) | `cache`, `cache_locks` | Buat tabel |
| 3 | [0001_01_01_000002](../../database/migrations/0001_01_01_000002_create_jobs_table.php) | `jobs`, `job_batches`, `failed_jobs` | Buat tabel |
| 4 | [2026_11_16_000001](../../database/migrations/2026_11_16_000001_create_mahasiswa_table.php) | `mahasiswa` | Buat tabel |
| 5 | [2026_11_17_150933](../../database/migrations/2026_11_17_150933_add_role_to_users_table.php) | `users` | Ubah struktur |
| 6 | [2026_11_17_150934](../../database/migrations/2026_11_17_150934_create_categories_table.php) | `categories` | Buat tabel |
| 7 | [2026_11_17_150935](../../database/migrations/2026_11_17_150935_create_destinations_table.php) | `destinations` | Buat tabel |
| 8 | [2026_11_17_150936](../../database/migrations/2026_11_17_150936_create_umkms_table.php) | `umkms` | Buat tabel |
| 9 | [2026_11_17_150937](../../database/migrations/2026_11_17_150937_create_destination_images_table.php) | `destination_images` | Buat tabel |
| 10 | [2026_11_17_150938](../../database/migrations/2026_11_17_150938_create_umkm_images_table.php) | `umkm_images` | Buat tabel |
| 11 | [2026_11_19_140329](../../database/migrations/2026_11_19_140329_create_partner_applications_table.php) | `partner_applications` | Buat tabel |
| 12 | [2026_11_26_100343](../../database/migrations/2026_11_26_100343_create_partner_email_challenges_table.php) | `partner_email_challenges` | Buat tabel |
| 13 | [2026_12_02_044114](../../database/migrations/2026_12_02_044114_add_admin_review_and_session_state.php) | `users`, `partner_applications` | Ubah struktur |
| 14 | [2026_12_02_061353](../../database/migrations/2026_12_02_061353_create_umkm_products_table.php) | `umkm_products`, `umkms` | Buat tabel dan ubah struktur terkait |
| 15 | [2026_12_02_152934](../../database/migrations/2026_12_02_152934_create_visitor_reviews_table.php) | `visitor_reviews` | Buat tabel dan ubah struktur terkait |
| 16 | [2026_12_12_125321](../../database/migrations/2026_12_12_125321_create_catalog_photo_reviews_table.php) | `catalog_photo_reviews` | Buat tabel |
| 17 | [2026_12_12_155017](../../database/migrations/2026_12_12_155017_add_photo_caption_to_umkm_products_table.php) | `umkm_products` | Ubah struktur |
| 18 | [2026_12_21_043016](../../database/migrations/2026_12_21_043016_create_visitor_complaints_table.php) | `visitor_complaints` | Buat tabel |
| 19 | [2026_12_24_080439](../../database/migrations/2026_12_24_080439_add_profile_photo_path_to_users_table.php) | `users` | Ubah struktur |
| 20 | [2026_12_25_041105](../../database/migrations/2026_12_25_041105_create_bino_quick_prompts_table.php) | `bino_quick_prompts` | Buat tabel |
| 21 | [2026_12_27_000001](../../database/migrations/2026_12_27_000001_create_site_contacts.php) | `site_contacts` | Buat tabel |
| 22 | [2026_12_27_000002](../../database/migrations/2026_12_27_000002_add_inbox_fields_to_visitor_complaints.php) | `visitor_complaints` | Ubah struktur |
| 23 | [2026_12_27_000003](../../database/migrations/2026_12_27_000003_add_trash_to_umkm_products.php) | `umkm_products` | Ubah struktur |

## Kamus data perubahan sejak SRS

Tipe mengacu pada deklarasi Laravel untuk MariaDB. Kolom waktu dari `timestamps()` adalah `created_at` dan `updated_at`. Ketiganya, yaitu pengaduan, pintasan Bino, dan kontak publik, berdiri sendiri tanpa foreign key ke pengguna.

| Ref. | Tabel dan kolom | Tipe | NULL | Kunci atau nilai awal |
| --- | --- | --- | --- | --- |
| 18 | visitor_complaints.id | BIGINT UNSIGNED | Tidak | PK, auto increment |
| 18 | full_name, contact, subject | TEXT | Tidak | Isi pengaduan privat |
| 18 | category | VARCHAR(32) | Tidak | Kategori |
| 18 | message | LONGTEXT | Tidak | Pesan |
| 18 | created_at, updated_at | TIMESTAMP | Ya | NULL |
| 19 | users.profile_photo_path | VARCHAR(255) | Ya | NULL, setelah password |
| 20 | bino_quick_prompts.id | BIGINT UNSIGNED | Tidak | PK, auto increment |
| 20 | label, prompt | VARCHAR(80), VARCHAR(500) | Tidak | Label dan pertanyaan |
| 20 | icon | VARCHAR(30) | Tidak | nature |
| 20 | sort_order | INT UNSIGNED | Tidak | 0 |
| 20 | is_active | BOOLEAN | Tidak | true |
| 20 | created_at, updated_at | TIMESTAMP | Ya | NULL |
| 21 | site_contacts.id | TINYINT UNSIGNED | Tidak | PK tanpa auto increment |
| 21 | email, instagram | VARCHAR(254), VARCHAR(31) | Ya | NULL |
| 21 | whatsapp, address | VARCHAR(24), VARCHAR(300) | Ya | NULL |
| 22 | visitor_complaints.source | VARCHAR(16) | Tidak | legacy |
| 22 | visitor_complaints.status | VARCHAR(16) | Tidak | new |
| 23 | umkm_products.deleted_at | TIMESTAMP | Ya | NULL saat di luar Sampah |

Nama tanpa prefiks tabel mengikuti tabel pada baris pertama dengan nomor referensi yang sama.

## Temuan untuk pembaruan SRS

1. Deskripsi data Bab III dan Gambar 3.12 masih merujuk V3.0.8A. Sertakan tiga tabel tambahan dan hitung ulang jumlah kolom serta kunci berdasarkan skema uji sebelum memperbarui angka lama.
2. Lengkapi Tabel 3.9 untuk foto profil dan Tabel 3.13 untuk waktu penghapusan produk. Arsip mengubah status produk, sedangkan Sampah memakai `deleted_at`. Pemulihan menghasilkan draf.
3. Bedakan kontak yang dipublikasikan di halaman Tentang dari kontak pengirim pengaduan yang bersifat privat. Sumber `legacy` mempertahankan laporan lama tanpa menebak siapa pengirimnya.
4. Catat bahwa ERD menampilkan kolom terpilih. Akses admin ke kotak masuk tidak menandakan adanya foreign key ke akun admin.

## Hasil pencocokan struktur

| Pemeriksaan | Hasil dan bukti | Kesimpulan |
| --- | --- | --- |
| Inventaris tabel | Seluruh 22 nama tabel dari deklarasi pembuatan ditambah tabel riwayat muncul di inventaris ERD. Tidak ada selisih nama. | Sesuai pada sumber |
| Jumlah di staging | [Catatan 311-01](../UAS-BLACK-BOX-V3.1.1.csv) melaporkan 23 migration dan 23 tabel. Snapshot lima tabel lama tetap cocok. | Sesuai laporan operator |
| Kolom rilis | Ref. 18–23 menambahkan tiga tabel, satu kolom profil, dua kolom kotak masuk dan satu kolom penghapusan. Seluruh nama kolom tambahan ada di ERD. Tipe rinci dan nilai awal mengacu pada kode migration. | Sesuai pada sumber |
| Relasi | 17 pasangan tabel anak, kolom dan tabel induk pada deklarasi constrained cocok dengan 17 relasi ERD. | Sesuai pada sumber |
| Skema aktif | Log yang tersedia tidak memuat keluaran lengkap information_schema. | Tipe, default, indeks dan FK fisik belum dikonfirmasi ulang di server |

### Daftar relasi yang dicocokkan

Nomor mengacu pada daftar migration di atas. Setiap baris merujuk kolom id pada tabel induk.

| Ref. | Kolom anak | Kolom induk |
| ---: | --- | --- |
| 10 | `destinations.category_id` | `categories.id` |
| 10 | `destinations.created_by` | `users.id` |
| 11 | `umkms.category_id` | `categories.id` |
| 11 | `umkms.owner_id` | `users.id` |
| 12 | `destination_images.destination_id` | `destinations.id` |
| 13 | `umkm_images.umkm_id` | `umkms.id` |
| 14 | `partner_applications.user_id` | `users.id` |
| 14 | `partner_applications.category_id` | `categories.id` |
| 15 | `partner_email_challenges.user_id` | `users.id` |
| 16 | `users.partner_suspended_by` | `users.id` |
| 16 | `partner_applications.reviewed_by` | `users.id` |
| 16 | `partner_applications.approved_umkm_id` | `umkms.id` |
| 17 | `umkm_products.umkm_id` | `umkms.id` |
| 18 | `visitor_reviews.destination_id` | `destinations.id` |
| 18 | `visitor_reviews.umkm_id` | `umkms.id` |
| 18 | `visitor_reviews.reviewed_by` | `users.id` |
| 19 | `catalog_photo_reviews.approved_by` | `users.id` |

Kolom `sessions.user_id` hanya memiliki indeks dalam migration. Kolom tersebut tidak dihitung sebagai FK. Relasi `users.partner_suspended_by` mengarah kembali ke `users.id`. Penghitungan ini memeriksa pasangan kolom, tanpa menyimpulkan bahwa semua batasan sudah diterapkan di setiap server.

## Pemeriksaan mandiri pada MariaDB uji

Gunakan koneksi baca pada database lokal atau staging yang sudah disiapkan. Pastikan nama database sesuai sebelum melanjutkan. Bandingkan keluaran dengan tabel di atas. Simpan hanya hasil struktur tanpa nama akun, data pengguna, atau kredensial.

```sql
SELECT DATABASE() AS database_uji, VERSION() AS versi;
```

Setelah memastikan lingkungan uji, jalankan kueri berikut.

```sql
SELECT COUNT(*) AS jumlah_migration FROM migrations;
SELECT COUNT(*) AS jumlah_tabel FROM information_schema.tables
WHERE table_schema = DATABASE() AND table_type = 'BASE TABLE';

SELECT table_name, column_name, column_type, is_nullable, column_default, column_key
FROM information_schema.columns
WHERE table_schema = DATABASE() AND (
  table_name IN ('visitor_complaints','bino_quick_prompts','site_contacts')
  OR (table_name = 'users' AND column_name = 'profile_photo_path')
  OR (table_name = 'umkm_products' AND column_name = 'deleted_at')
) ORDER BY table_name, ordinal_position;

SELECT table_name, column_name, referenced_table_name, referenced_column_name
FROM information_schema.key_column_usage
WHERE table_schema = DATABASE() AND referenced_table_name IS NOT NULL
ORDER BY table_name, column_name;
```
