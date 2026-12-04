@extends('layouts.public-v2')

@section('title', 'Kebijakan Privasi')

@section('content')
    <div class="es-container es-service-page es-service-stack">
        <x-explore.heading title="Kebijakan Privasi" :level="1"
            description="Cara ExploreSumedang menggunakan data akun, pengajuan, katalog, ulasan, dan Bino AI." />
        <x-explore.alert tone="info">Draf untuk peninjauan pemilik proyek sebelum pendaftaran dibuka.</x-explore.alert>

        <article class="es-card es-legal__article" aria-label="Pengelolaan data pribadi">
            <section>
                <h2>Data akun dan pengajuan mitra</h2>
                <p>Aplikasi menyimpan nama dan email akun, status verifikasi, serta hash kata sandi. Pengajuan menyimpan nama dan alamat usaha, kategori, nomor WhatsApp pemilik, persetujuan ketentuan, dan hasil peninjauan. Data digunakan untuk autentikasi, verifikasi email, peninjauan pengajuan, penetapan akses usaha, dan pencatatan keputusan.</p>
                <p>Pemilik akun dapat melihat identitas dan riwayat status pengajuannya. Administrator berwenang mengakses detail pengajuan untuk peninjauan. Data kontak dan alamat dari pengajuan diproses secara privat. Informasi yang disiapkan untuk etalase, seperti alamat dan kontak usaha, dapat tampil setelah dipublikasikan.</p>
            </section>
            <section>
                <h2>Verifikasi email dan keamanan sesi</h2>
                <p>Layanan pengiriman email yang dikonfigurasi memproses alamat tujuan dan isi email verifikasi. Aplikasi menyimpan nilai pemeriksa kode dengan masa berlaku dan batas percobaan. Cookie sesi membantu menjaga status masuk dan melindungi pengiriman formulir. Pilihan Ingat Saya dapat menggunakan cookie tambahan untuk mempertahankan akses masuk.</p>
            </section>
            <section>
                <h2>Rating dan ulasan pengunjung</h2>
                <p>Ulasan mencatat rating serta nama tampilan dan komentar jika diisi. Nama tampilan dan komentar dapat muncul pada etalase setelah moderasi. Administrator meninjau ulasan dan mitra dapat melihat serta melaporkan ulasan pada usaha yang dikelola. Aplikasi menerapkan pembatasan pengiriman untuk mengurangi spam.</p>
            </section>
            <section>
                <h2>Bino AI dan layanan pihak ketiga</h2>
                <p>Bino dapat menelusuri katalog secara lokal. Jika integrasi Google Gemini diaktifkan, aplikasi dapat mengirim konteks yang sudah diolah, seperti kategori, anggaran, rating minimum, dan kandidat dari katalog publik. Hindari memasukkan informasi pribadi dalam percakapan. Data akun, pengajuan privat, kata sandi, dan OTP berada di luar data yang dikirim melalui integrasi Bino.</p>
                <p>Aplikasi menyimpan konteks pencarian terbatas untuk sesi Bino hingga 20 menit. Anda dapat menghapus konteks sesi melalui aksi Reset percakapan pada Bino.</p>
            </section>
            <section>
                <h2>Retensi dan permintaan terkait data</h2>
                <p>Jangka simpan data akun, pengajuan, ulasan, log, dan cadangan, beserta prosedur koreksi atau penghapusan data, masih menunggu keputusan pemilik proyek.</p>
            </section>
        </article>

        <nav class="es-service-links" aria-label="Tautan terkait privasi">
            <a href="{{ route('legal.partner-terms') }}">Syarat dan Ketentuan Mitra</a>
            <a href="{{ route('bino-ai.index') }}">Bino AI</a>
        </nav>
    </div>
@endsection
