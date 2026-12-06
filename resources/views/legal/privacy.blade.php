@extends('layouts.public-v2')

@section('title', 'Kebijakan Privasi')

@section('content')
    <div class="es-container es-service-page es-service-stack">
        <x-explore.heading title="Kebijakan Privasi" :level="1"
            description="Cara ExploreSumedang menggunakan data akun, pengajuan, katalog, ulasan, dan Bino AI." />
        <x-explore.alert tone="info">Versi 1.0 · Berlaku <time datetime="2026-12-06">6 Desember 2026</time> untuk penggunaan lokal dan demonstrasi proyek akademik.</x-explore.alert>

        <article class="es-card es-legal__article" aria-label="Pengelolaan data pribadi">
            <section>
                <h2>Penanggung jawab data</h2>
                <p>Tim Pengelola ExploreSumedang bertanggung jawab atas pengelolaan data pribadi untuk website ExploreSumedang. Hubungi tim melalui <a href="mailto:sumedangxplore@gmail.com">sumedangxplore@gmail.com</a>.</p>
            </section>
            <section>
                <h2>Data akun dan pengajuan mitra</h2>
                <p>Aplikasi menyimpan nama dan email akun, status verifikasi, serta hash kata sandi. Pengajuan menyimpan nama dan alamat usaha, kategori, nomor WhatsApp pemilik, persetujuan ketentuan, dan hasil peninjauan. Data digunakan untuk autentikasi, verifikasi email, peninjauan pengajuan, penetapan akses usaha, dan pencatatan keputusan.</p>
                <p>Pemilik akun dapat melihat identitas dan riwayat status pengajuannya. Administrator berwenang mengakses detail pengajuan untuk peninjauan. Data kontak dan alamat dari pengajuan diproses secara privat. Informasi yang disiapkan untuk etalase, seperti alamat dan kontak usaha, dapat tampil setelah dipublikasikan.</p>
            </section>
            <section>
                <h2>Verifikasi email dan keamanan sesi</h2>
                <p>Selama demonstrasi UAS, ExploreSumedang menggunakan Gmail SMTP sementara. Google memproses alamat tujuan dan isi email untuk mengirim kode verifikasi. Kode berlaku 10 menit. Aplikasi menyimpan nilai pemeriksa kode dan membatasi percobaan. Cookie sesi membantu menjaga status masuk dan melindungi pengiriman formulir. Pilihan Ingat Saya dapat menggunakan cookie tambahan untuk mempertahankan akses masuk.</p>
            </section>
            <section>
                <h2>Rating dan ulasan pengunjung</h2>
                <p>Ulasan mencatat rating serta nama tampilan dan komentar jika diisi. Nama tampilan dan komentar dapat muncul pada etalase setelah moderasi. Administrator meninjau ulasan. Mitra dapat melihat ulasan pada usaha yang dikelola dan melaporkan masalah melalui email bantuan. Aplikasi menerapkan pembatasan pengiriman untuk mengurangi spam.</p>
            </section>
            <section>
                <h2>Bino AI dan layanan pihak ketiga</h2>
                <p>Bino menelusuri katalog secara lokal pada rilis ini. Integrasi Google Gemini dalam keadaan nonaktif. Jika penggunaannya disetujui untuk rilis mendatang, tim akan meninjau data yang dikirim dan memperbarui kebijakan sebelum mengaktifkannya. Hindari memasukkan informasi pribadi dalam percakapan.</p>
                <p>Aplikasi menyimpan konteks pencarian terbatas untuk sesi Bino hingga 20 menit. Anda dapat menghapus konteks sesi melalui aksi Reset percakapan pada Bino.</p>
            </section>
            <section>
                <h2>Retensi dan permintaan terkait data</h2>
                <p>Kirim permintaan akses, koreksi, penghapusan, atau pengaduan ke <a href="mailto:sumedangxplore@gmail.com">sumedangxplore@gmail.com</a>. Tim mengonfirmasi identitas secara proporsional dan memberi tahu hasil penanganan melalui email. Jangan kirim kata sandi atau kode verifikasi.</p>
                <p>Tim menangani retensi melalui prosedur operasional. Data akun atau pengajuan yang ditutup dijadwalkan untuk dihapus atau dianonimkan dalam 90 hari sejak penutupan. Catatan verifikasi yang kedaluwarsa dijadwalkan untuk dibersihkan dalam 24 jam. Log operasional dan salinan cadangan rilis lokal disimpan paling lama 30 hari. Tim mencatat alasan jika sebagian data perlu dipertahankan sesuai ketentuan yang berlaku.</p>
            </section>
        </article>

        <nav class="es-service-links" aria-label="Tautan terkait privasi">
            <a href="{{ route('legal.partner-terms') }}">Syarat dan Ketentuan Mitra</a>
            <a href="{{ route('bino-ai.index') }}">Bino AI</a>
        </nav>
    </div>
@endsection
