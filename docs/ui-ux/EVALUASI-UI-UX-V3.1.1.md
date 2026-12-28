# Evaluasi antarmuka dan pengalaman pengguna ExploreSumedang V3.1.1

Kelompok 3 · Informatika, Universitas Sebelas April · 28 Desember 2026

[Daftar tugas pengguna](../user-guide/PANDUAN-PENGGUNA-V3.1.1.md) · [Evaluasi fungsional](../testing/QA-INDEPENDEN-V3.1.1.md) · [Matriks rilis](../UAS-BLACK-BOX-V3.1.1.csv)

## Ringkasan keputusan desain

Dua tindakan perlu dipastikan terlebih dahulu sebelum demonstrasi. Pengunjung harus bisa membaca konten paling bawah meskipun ada tombol tetap di layar. Mitra harus bisa membatalkan penghapusan tanpa mengubah produk. Keduanya melibatkan interaksi yang tidak dapat dipastikan dari keberadaan tombol saja.

Pada sisi admin, antarmuka memisahkan tindakan membalas dan menyimpan status. Panduan pengguna menjelaskan urutan keduanya agar laporan tidak ditandai selesai sebelum pengelola benar-benar menindaklanjutinya.

## Metode dan batas penilaian

Evaluasi ini menelusuri tugas pengguna dalam template Blade, aturan CSS, JavaScript dan tes fitur pada [commit 914502d](https://github.com/deniwid24/ExploreSumedang/tree/914502d51b3628aae63bb59e2beebbe57fde8adc). Pemeriksaan berfokus pada kejelasan tindakan, pencegahan kesalahan, pemulihan, akses keyboard dan tata letak responsif. Ukuran di bawah berasal dari CSS, bukan pengukuran layar fisik.

Tidak ada sesi responden atau pengukuran waktu dalam telaah ini. Risiko yang disebutkan adalah dasar pengujian lanjutan. Tidak ada skor kepuasan, persentase keberhasilan pengguna, atau klaim kelulusan aksesibilitas.

## Alur yang dievaluasi

| Peran | Tujuan | Urutan tindakan | Tanda keberhasilan |
| --- | --- | --- | --- |
| Pengunjung | Memilih lokasi | Cari tempat → buka detail → pilih Rute Maps | Peta tujuan terbuka, atau alasan rute tidak tersedia terlihat |
| Pengunjung | Menyampaikan keluhan | Tentang → Kirim Pengaduan → lengkapi formulir → kirim | Ada konfirmasi penyimpanan tanpa publikasi isi laporan |
| Mitra | Menarik produk dari katalog | Produk dan Menu → pilih produk → Arsipkan | Produk dapat ditemukan kembali melalui filter arsip |
| Mitra | Mengembalikan produk | Lihat Sampah → Pulihkan sebagai draf | Produk kembali sebagai draf dan belum tampil ke publik |
| Admin | Menangani laporan | Filter → buka subjek → tindak lanjuti → simpan status | Laporan ditemukan pada filter status yang baru |

## Temuan dan rekomendasi

### UX-01 · Tombol rute dan kontak pada layar kecil

**Bukti.** [Komponen detail](../../resources/views/components/explore/detail-page.blade.php) menyediakan teks pengganti ketika data kontak atau rute kosong. [CSS aksi mobile](../../public/aksi-detail-mobile-v310-1.css) menetapkan dua kolom tetap di bawah layar hingga lebar 768 px. Tinggi minimum tombol 44 px. Halaman menyediakan ruang bawah 110 px ditambah area aman perangkat.

**Dampak.** Pengunjung dapat mengakses rute tanpa kembali ke awal halaman. Pada pembesaran teks, tinggi bilah dapat bertambah karena label boleh membungkus. Ruang bawah yang tetap berpotensi menutupi tautan terakhir atau fokus keyboard.

**Keputusan.** Prioritaskan pemeriksaan akhir halaman dan kolom ulasan saat keyboard virtual terbuka. Jika terjadi tumpang tindih, sesuaikan ruang bawah dengan tinggi aktual bilah. Pertahankan label yang menjelaskan ketiadaan data.

### UX-02 · Pintasan Bino AI

**Bukti.** [Beranda](../../resources/views/home.blade.php), [kategori](../../resources/views/kategori/index.blade.php) dan [katalog](../../resources/views/catalog/index.blade.php) memberi tautan nama aksesibel “Buka Bino AI”. [CSS pintasan](../../public/es-bino-follow-v310-1.css) menetapkan tombol bulat 56 × 56 px, menjadi 50 × 50 px hingga lebar 768 px, serta garis fokus 3 px. Pada halaman mobile yang juga memiliki bilah aksi, aturan kondisional menaikkan posisi pintasan.

**Dampak.** Posisi tetap memudahkan akses selama menggulir. Tombol dapat berdekatan dengan kontrol di pojok kanan bawah. Aturan ini khusus pintasan publik, sehingga gambar Bino di isi halaman tidak dinilai sebagai tombol mengambang.

**Keputusan.** Periksa kartu terakhir, navigasi halaman dan footer pada ketiga halaman. Pastikan fokus terlihat dan Enter membuka Bino. Jika ada kontrol tertutup, tambah ruang kosong pada area tersebut.

### UX-03 · Arsip, Sampah dan pembatalan

**Bukti.** [Daftar produk](../../resources/views/mitra/products.blade.php) menyediakan ikon arsip dengan nama produk, tombol Hapus Produk dan aksi Pulihkan sebagai draf. [Dialog konfirmasi](../../resources/views/components/explore/admin-confirm.blade.php) memisahkan formulir Batal dari formulir pengiriman. [JavaScript](../../resources/js/explore-v2.js) mengaktifkan dialog pada browser yang mendukungnya.

**Dampak.** Pengguna dapat memulihkan produk. Namun ikon arsip lebih sulit dikenali daripada label Hapus Produk. Pengguna yang ingin menyembunyikan menu sementara berisiko memilih Sampah.

**Keputusan.** Pertimbangkan label terlihat “Arsipkan” di samping ikon. Uji Batal dan Escape secara terpisah. Keduanya harus mempertahankan produk pada daftar asal. Tes penolakan permintaan tanpa konfirmasi tidak membuktikan perilaku klik Batal. Lihat QA-11 pada evaluasi fungsional.

### UX-04 · Foto profil mitra

**Bukti.** [Pengaturan akun](../../resources/views/mitra/settings.blade.php) menyediakan tombol kamera bernama “Ubah foto profil”, pratinjau, Batal dan Simpan Foto. [CSS avatar](../../public/mitra-avatar-v310-1.css) menggunakan bingkai bulat dengan pemotongan tengah dan menempatkan kamera di sudut kanan bawah.

**Dampak.** Proporsi foto dipertahankan, tetapi bagian tepi foto potret atau lanskap dapat terpotong. Perbedaan bentuk pratinjau dan hasil akhir dapat mengejutkan pengguna.

**Keputusan.** Tampilkan pratinjau bulat dengan posisi potong yang sama atau beri petunjuk “Letakkan wajah di tengah foto”. Cek bahwa kamera tetap dapat disentuh ketika nama dan email panjang.

### UX-05 · Kontak resmi dan pengaduan privat

**Bukti.** [Form admin](../../resources/views/admin/contacts.blade.php) menjelaskan siapa yang melihat informasi kontak dan cara menyembunyikan nilai. [Halaman Tentang](../../resources/views/about/index.blade.php) menyediakan formulir pengaduan. [Kotak masuk](../../resources/views/admin/complaints.blade.php) menggunakan filter sumber dan status, tautan balasan serta tombol Simpan status.

**Dampak.** Pengunjung perlu membedakan kontak resmi pengelola dari kontak pribadi pelapor. Admin dapat mengubah status tanpa mengirim balasan karena kedua tindakan berdiri sendiri.

**Keputusan.** Pertahankan pemberitahuan privasi di dekat formulir. Tambahkan petunjuk singkat di kotak masuk bahwa balasan dikirim dari aplikasi eksternal. Saat menyimpan status, tampilkan nomor laporan pada umpan balik agar admin mudah mengenali perubahan.

### UX-06 · Rating dan ulasan

**Bukti.** [Form ulasan](../../resources/views/components/explore/detail-page.blade.php) memakai pilihan radio 1–5 bintang berlabel, nama samaran dan komentar opsional. Tersedia informasi bahwa ulasan diperiksa sebelum tampil.

**Dampak.** Moderasi menjelaskan mengapa komentar tidak langsung terlihat. Pilihan radio yang tersembunyi secara visual perlu memiliki indikator fokus yang tampak pada bintang.

**Keputusan.** Gunakan Tab dan tombol panah untuk memilih rating tanpa mouse. Pastikan posisi fokus dan nilai terpilih dapat dibedakan. Jika sulit, tambahkan indikator teks seperti “4 dari 5 bintang”.

## Prioritas pemeriksaan perangkat

Prioritas A mencakup risiko kehilangan kendali atau terhalangnya tindakan utama. Prioritas B mencakup kejelasan tampilan dan umpan balik. Lebar berikut merupakan kondisi uji yang disarankan.

| ID | Prioritas | Kondisi dan tindakan | Kriteria penerimaan |
| --- | --- | --- | --- |
| U-01 | A | Detail pada 360 px, lalu perbesar teks hingga 200% dan gulir ke akhir | Label terbaca, kontrol terakhir dapat difokuskan dan bilah tidak menghalangi pengiriman ulasan |
| U-02 | A | Di staging, buka Hapus Produk dan pilih Batal. Ulangi dengan Escape | Dialog tertutup, fokus kembali ke pemicu, produk tidak berpindah setelah muat ulang |
| U-03 | A | Beranda, kategori dan katalog pada 390 px dan 1366 px. Gulir lalu aktifkan Bino | Pintasan tetap terlihat, tujuan benar dan halaman terakhir masih dapat diakses |
| U-04 | B | Bandingkan detail pada 768 dan 769 px dengan data kontak kosong | Peralihan tata letak tidak memotong konten. Tombol yang dinonaktifkan menjelaskan alasannya |
| U-05 | B | Unggah foto potret dan lanskap pada akun uji | Avatar tetap bulat tanpa distorsi. Tombol kamera tetap dapat digunakan |
| U-06 | B | Filter dua laporan uji berdasarkan sumber dan status. Pilih Reset | Daftar kembali lengkap. Perubahan status hanya berlaku pada laporan yang dipilih |
| U-07 | B | Gunakan keyboard untuk memilih 4 bintang dan pindah ke komentar | Fokus terlihat, nilai pilihan tetap 4 dan label kolom terbaca |

Untuk mencatat hasil langsung, sertakan ID, tanggal, browser, ukuran layar, hasil aktual dan bukti tersamarkan. Gunakan data simulasi di lingkungan uji untuk semua tindakan yang menyimpan perubahan. Jika kendala muncul, tuliskan langkah reproduksi dan dampaknya pada tugas pengguna.
