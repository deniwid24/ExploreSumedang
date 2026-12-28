@extends('layouts.mitra')
@section('title', 'Pusat Bantuan Mitra')
@section('partner-header', 'settings')
@section('partner-main-class', 'es-partner-help')

@section('content')
    <x-explore.partner-heading title="Pusat Bantuan Mitra" description="Panduan dan bantuan untuk mengelola usaha ExploreSumedang." class="es-partner-help__header">
        <span class="es-partner-help__header-icon" aria-hidden="true"><x-explore.partner-icon name="account-help" /></span>
    </x-explore.partner-heading>

    @if(session('complaint_status'))
        <x-explore.alert tone="success">{{ session('complaint_status') }}</x-explore.alert>
    @endif

    <section class="es-partner-card es-partner-help__faq">
        <h2>Pertanyaan yang Sering Diajukan</h2>
        <details open>
            <summary>Bagaimana cara mengelola profil usaha?</summary>
            <p>Buka Kelola Profil Usaha dari sidebar, lalu perbarui informasi, lokasi, jam operasional, dan kontak publik sebelum menyimpan.</p>
        </details>
        <details>
            <summary>Bagaimana cara mengunggah dan memilih foto sampul?</summary>
            <p>Pilih Tambah Foto pada halaman profil, unggah JPG, JPEG, PNG, atau WebP maksimal 4 MB, lalu gunakan tombol Jadikan Sampul Utama.</p>
        </details>
        <details>
            <summary>Bagaimana cara menambahkan produk atau menu?</summary>
            <p>Buka Produk dan Menu, pilih Tambah Produk, isi nama, harga, satuan, status, dan foto jika tersedia.</p>
        </details>
        <details>
            <summary>Bagaimana mengelola ulasan?</summary>
            <p>Buka Review Masuk untuk melihat ulasan yang sudah disetujui dan informasi ringkas rating usaha.</p>
        </details>
        <details>
            <summary>Bagaimana mengubah informasi akun dan kata sandi?</summary>
            <p>Buka Pengaturan Akun. Gunakan bagian Informasi Akun untuk nama, atau Ubah Kata Sandi untuk keamanan akun.</p>
        </details>
    </section>

    <section class="es-partner-card es-partner-help__guides">
        <h2>Panduan Mitra</h2>
        <div>
            <article class="es-partner-help__guide es-partner-help__guide--green">
                <span class="es-partner-help__guide-icon" aria-hidden="true"><x-explore.partner-icon name="edit-dashboard" /></span>
                <h3>Profil usaha</h3><p>Pastikan nama, kategori, deskripsi, lokasi, dan kontak sesuai dengan keadaan usaha.</p>
            </article>
            <article class="es-partner-help__guide es-partner-help__guide--yellow">
                <span class="es-partner-help__guide-icon" aria-hidden="true"><x-explore.partner-icon name="camera-profile" /></span>
                <h3>Foto sampul</h3><p>Gunakan foto yang jelas dan relevan. Foto utama dapat diganti kapan saja.</p>
            </article>
            <article class="es-partner-help__guide es-partner-help__guide--orange">
                <span class="es-partner-help__guide-icon" aria-hidden="true"><x-explore.partner-icon name="nav-products" /></span>
                <h3>Produk atau menu</h3><p>Perbarui harga, ketersediaan, dan status produk agar katalog tetap akurat.</p>
            </article>
        </div>
    </section>

    <section class="es-partner-card es-partner-help__contact">
        <h2>Hubungi Admin</h2>
        <p>Sampaikan kendala akun, profil usaha, foto, produk, atau ulasan melalui formulir berikut. Admin dapat membalas lewat email atau WhatsApp yang Anda berikan.</p>
        <form action="{{ route('mitra.help.complaints.store') }}" method="POST" class="es-partner-form">
            @csrf
            <x-explore.auth-field name="full_name" label="Nama Lengkap" :value="old('full_name', $partner->name)" maxlength="120" required />
            <x-explore.auth-field name="contact" label="Email atau WhatsApp" :value="old('contact', $partner->email)" maxlength="254" required />
            <input type="hidden" name="category" value="akun_mitra">
            <x-explore.auth-field name="subject" label="Subjek" :value="old('subject')" maxlength="160" required />
            <x-explore.auth-field name="message" label="Pesan" control="textarea" :value="old('message')" rows="5" maxlength="3000" required />
            <button class="es-partner-help__submit es-button" type="submit">Kirim Bantuan</button>
        </form>
    </section>
@endsection
