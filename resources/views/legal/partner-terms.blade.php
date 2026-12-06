@extends('layouts.public-v2')

@section('title', 'Syarat dan Ketentuan Mitra')

@section('content')
    <div class="es-container es-service-page es-service-stack">
        <x-explore.heading title="Syarat dan Ketentuan Mitra" :level="1"
            description="Ketentuan pengajuan, pengelolaan etalase, dan akses kemitraan ExploreSumedang." />
        <x-explore.alert tone="info">Versi 1.0 · Berlaku <time datetime="2026-12-06">6 Desember 2026</time> untuk penggunaan lokal dan demonstrasi proyek akademik.</x-explore.alert>

        <article class="es-card es-legal__article" aria-label="Ketentuan kemitraan">
            <section>
                <h2>Persyaratan pengajuan</h2>
                <p>ExploreSumedang adalah proyek akademik. Pemilik atau pengelola yang berwenang dapat mengajukan usaha yang berlokasi di Sumedang pada kategori Kuliner, Oleh-oleh, atau Kerajinan. Siapkan nama, email yang dapat diakses, nomor WhatsApp, nama dan alamat usaha. Akun baru memerlukan kata sandi minimal 12 karakter. Aplikasi mencatat versi ketentuan dan waktu persetujuan ketika pengajuan disimpan.</p>
            </section>
            <section>
                <h2>Verifikasi email dan keputusan administrator</h2>
                <p>Jika email akun belum terverifikasi, masukkan kode yang dikirim ke alamat tersebut. Kode berlaku 10 menit dan dapat digunakan satu kali. Verifikasi email mengonfirmasi akses ke alamat email. Administrator memeriksa pengajuan dan menentukan apakah kemitraan dapat disetujui. Lihat status pengajuan pada halaman akun setelah masuk.</p>
                <p>Persetujuan pengajuan usaha menetapkan akses mitra pada usaha yang ditugaskan. Etalase baru dimulai sebagai draf. Penugasan pengelola destinasi wisata belum tersedia.</p>
            </section>
            <section>
                <h2>Tanggung jawab mitra</h2>
                <p>Pastikan nama, lokasi, jam operasional, informasi produk, harga, foto, dan kontak yang ditampilkan akurat. Perbarui informasi saat berubah. Unggah materi yang boleh Anda gunakan dan pastikan kontak usaha layak ditampilkan secara publik.</p>
            </section>
            <section>
                <h2>Moderasi dan publikasi</h2>
                <p>Administrator menentukan publikasi etalase dan dapat mengoreksi atau mengarsipkan informasi katalog. Rating dan ulasan pengunjung ditinjau sebelum tampil. Administrator dapat menolak spam, pelecehan, informasi menyesatkan, dan pelanggaran privasi. Ulasan dengan rating rendah tetap dapat diterbitkan jika memenuhi kriteria moderasi. Mitra dapat melihat ulasan pada usaha yang dikelola dan melaporkan masalah melalui email bantuan.</p>
            </section>
            <section>
                <h2>Penangguhan akun mitra</h2>
                <p>Administrator dapat menangguhkan akun mitra aktif karena penyalahgunaan akun, informasi kelayakan yang menyesatkan, atau konten yang membahayakan pengguna atau melanggar hak pihak lain. Administrator mencatat alasan penangguhan. Penangguhan mencabut sesi dan menghentikan akses masuk mitra. Status publikasi usaha dikelola melalui tindakan administrator tersendiri.</p>
            </section>
            <section>
                <h2>Bantuan dan peninjauan ulang</h2>
                <p>Hubungi Tim Pengelola ExploreSumedang melalui <a href="mailto:sumedangxplore@gmail.com">sumedangxplore@gmail.com</a> untuk meminta bantuan, menyampaikan pengaduan, atau meminta peninjauan ulang keputusan administrator. Tim meninjau permintaan melalui email.</p>
            </section>
        </article>

        <nav class="es-service-links" aria-label="Tautan terkait kemitraan">
            <a href="{{ route('partner-applications.create') }}">Halaman pendaftaran mitra</a>
            <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a>
        </nav>
    </div>
@endsection
