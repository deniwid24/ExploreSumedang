@extends('layouts.public-v2')

@section('title', 'Syarat dan Ketentuan Mitra')

@section('content')
    <div class="es-container es-service-page es-service-stack">
        <x-explore.heading title="Syarat dan Ketentuan Mitra" :level="1"
            description="Ketentuan pengajuan, pengelolaan etalase, dan akses kemitraan ExploreSumedang." />
        <x-explore.alert tone="info">Draf untuk peninjauan pemilik proyek sebelum pendaftaran dibuka.</x-explore.alert>

        <article class="es-card es-legal__article" aria-label="Ketentuan kemitraan">
            <section>
                <h2>Persyaratan pengajuan</h2>
                <p>Ajukan kemitraan jika Anda adalah pemilik atau berwenang mengelola usaha yang didaftarkan. Siapkan nama, email yang dapat diakses, nomor WhatsApp, nama dan alamat usaha, serta pilih kategori yang tersedia pada formulir. Akun baru memerlukan kata sandi minimal 12 karakter. Aplikasi mencatat versi ketentuan dan waktu persetujuan ketika pengajuan disimpan.</p>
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
                <p>Administrator menentukan publikasi etalase dan dapat mengoreksi atau mengarsipkan informasi katalog. Rating dan ulasan pengunjung ditinjau sebelum tampil. Mitra dapat melihat dan melaporkan ulasan pada usaha yang dikelola. Keputusan moderasi berada pada administrator.</p>
            </section>
            <section>
                <h2>Penangguhan akun mitra</h2>
                <p>Administrator dapat menangguhkan akun mitra aktif dan mencatat alasan penangguhan. Penangguhan mencabut sesi dan menghentikan akses masuk mitra. Status publikasi usaha dikelola melalui tindakan administrator tersendiri.</p>
            </section>
        </article>

        <nav class="es-service-links" aria-label="Tautan terkait kemitraan">
            <a href="{{ route('partner-applications.create') }}">Halaman pendaftaran mitra</a>
            <a href="{{ route('legal.privacy') }}">Kebijakan Privasi</a>
        </nav>
    </div>
@endsection
