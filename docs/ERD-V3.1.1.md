# ERD ExploreSumedang V3.1.1

[Catatan rilis](RELEASE-V3.1.1.md) · [README](../README.md)

Inventaris disusun dari 23 migration pada source V3.1.1 dan jumlah tabel yang dilaporkan saat aktivasi MariaDB. Diagram dibagi menurut domain agar hubungan lebih mudah dibaca. Panah merepresentasikan foreign key fisik yang dideklarasikan migration; bukan sekadar hubungan antartampilan.

## Katalog, produk dan ulasan

```mermaid
erDiagram
    CATEGORIES ||--o{ DESTINATIONS : category_id
    CATEGORIES ||--o{ UMKMS : category_id
    USERS o|--o{ DESTINATIONS : created_by
    USERS o|--o{ UMKMS : owner_id
    DESTINATIONS ||--o{ DESTINATION_IMAGES : destination_id
    UMKMS ||--o{ UMKM_IMAGES : umkm_id
    UMKMS ||--o{ UMKM_PRODUCTS : umkm_id
    DESTINATIONS o|--o{ VISITOR_REVIEWS : destination_id
    UMKMS o|--o{ VISITOR_REVIEWS : umkm_id
    USERS o|--o{ VISITOR_REVIEWS : reviewed_by
    USERS o|--o{ CATALOG_PHOTO_REVIEWS : approved_by
    UMKM_PRODUCTS {
        bigint id PK
        bigint umkm_id FK
        string name
        uint price_rupiah
        string unit
        enum kind
        enum status
        boolean is_available
        string photo_path
        string photo_caption
        timestamp deleted_at
    }
```

Ulasan memiliki tepat satu target destinasi atau UMKM. Review foto katalog memakai target logis yang divalidasi aplikasi, bukan foreign key ke setiap jenis objek. Produk terhubung ke satu UMKM; status arsip tidak sama dengan soft delete, dan `deleted_at` ditambahkan pada V3.1.1.

## Identitas dan pengajuan mitra

```mermaid
erDiagram
    USERS ||--o{ PARTNER_APPLICATIONS : user_id
    CATEGORIES ||--o{ PARTNER_APPLICATIONS : category_id
    USERS o|--o{ PARTNER_APPLICATIONS : reviewed_by
    UMKMS o|--o| PARTNER_APPLICATIONS : approved_umkm_id
    USERS ||--o| PARTNER_EMAIL_CHALLENGES : user_id
    USERS o|--o{ USERS : partner_suspended_by
    USERS {
        bigint id PK
        string name
        string email UK
        enum role
        string profile_photo_path
        bigint partner_suspended_by FK
        bigint session_revision
    }
    PARTNER_APPLICATIONS {
        bigint id PK
        bigint user_id FK
        bigint category_id FK
        string status
        bigint reviewed_by FK
        bigint approved_umkm_id FK, UK
    }
    PARTNER_EMAIL_CHALLENGES {
        bigint user_id PK, FK
    }
```

Kolom `approved_umkm_id` nullable dan unik, sehingga satu UMKM hanya menjadi hasil satu pengajuan. `sessions.user_id` hanya indeks/referensi logis tanpa foreign key pada migration Laravel yang ada.

## Entitas konfigurasi dan pengaduan independen

```mermaid
erDiagram
    SITE_CONTACTS {
        tinyint id PK
        varchar email
        varchar instagram
        varchar whatsapp
        varchar address
    }
    VISITOR_COMPLAINTS {
        bigint id PK
        text full_name
        text contact
        varchar category
        text subject
        longtext message
        varchar source
        varchar status
        timestamp created_at
        timestamp updated_at
    }
    BINO_QUICK_PROMPTS {
        bigint id PK
        varchar label
        varchar prompt
        varchar icon
        int sort_order
        boolean is_active
        timestamp created_at
        timestamp updated_at
    }
```

Tiga entitas di atas tidak mempunyai foreign key ke pengguna atau katalog. Admin mengelola konfigurasi dan melihat pengaduan melalui route dengan pembatasan role, bukan relasi penyimpan admin pada tabel tersebut. Kontak pengaduan dan isi sensitif terenkripsi oleh model; kontak publik adalah konfigurasi yang memang ditampilkan di halaman Tentang.

## Inventaris lengkap 23 tabel

| No. | Tabel | Fungsi |
| ---: | --- | --- |
| 1 | `users` | Akun, role, sesi dan foto profil |
| 2 | `categories` | Taksonomi katalog |
| 3 | `destinations` | Destinasi wisata |
| 4 | `destination_images` | Foto destinasi |
| 5 | `umkms` | Profil usaha |
| 6 | `umkm_images` | Galeri usaha |
| 7 | `umkm_products` | Produk/menu, arsip dan Sampah |
| 8 | `partner_applications` | Pengajuan dan keputusan mitra |
| 9 | `partner_email_challenges` | Status dan tantangan OTP |
| 10 | `visitor_reviews` | Rating, ulasan dan moderasi |
| 11 | `catalog_photo_reviews` | Peninjauan hak penggunaan foto |
| 12 | `visitor_complaints` | Pengaduan pengunjung/mitra |
| 13 | `bino_quick_prompts` | Pintasan pertanyaan AI |
| 14 | `site_contacts` | Konfigurasi kontak publik |
| 15 | `mahasiswa` | Modul data mahasiswa |
| 16 | `sessions` | Data sesi |
| 17 | `password_reset_tokens` | Token reset Laravel |
| 18 | `cache` | Cache database |
| 19 | `cache_locks` | Kunci cache |
| 20 | `jobs` | Antrean pekerjaan database |
| 21 | `job_batches` | Batch pekerjaan |
| 22 | `failed_jobs` | Riwayat kegagalan antrean |
| 23 | `migrations` | Riwayat migration |

Diagram menampilkan kolom utama tertentu, bukan seluruh kolom setiap tabel. Untuk tipe, indeks, nullability dan constraint lengkap, gunakan migration sumber pada [database/migrations](../database/migrations). Tabel infrastruktur dan modul akademik berdiri sendiri pada diagram aplikasi inti.
