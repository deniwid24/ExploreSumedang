@extends('layouts.admin')
@section('title', 'Kontak publik')
@section('admin-main-class', 'es-admin-operations')
@push('page-styles')
    <link rel="stylesheet" href="{{ asset('css/es-311.css') }}">
@endpush
@section('content')
    <x-explore.admin-operations-heading title="Kontak publik" description="Kontak ini terlihat oleh semua pengunjung di halaman Tentang.">
        <a class="es-button es-button--secondary" href="{{ route('about.index') }}#about-contact">Lihat halaman Tentang</a>
    </x-explore.admin-operations-heading>
    <div class="es311">
        @if(session('contact_saved'))<p role="status">{{ session('contact_saved') }}</p>@endif
        <form method="POST" action="{{ route('admin.settings.contacts.update') }}" class="es-admin-panel es311-panel es311-editor">
            @csrf
            @method('PATCH')
            <h2>Hubungi &amp; Pengaduan Kami</h2>
            <p>Gunakan kontak resmi. Kosongkan kolom untuk menyembunyikan nilainya.</p>
            @foreach(['email' => ['Email', 'email', 254], 'instagram' => ['Instagram (nama pengguna)', 'text', 31], 'whatsapp' => ['WhatsApp (08… atau +62…)', 'tel', 24], 'address' => ['Alamat pengelola', 'text', 300]] as $field => $info)
                <label>{{ $info[0] }}
                    <input name="{{ $field }}" type="{{ $info[1] }}" maxlength="{{ $info[2] }}" value="{{ is_string($input = old($field, $contact[$field] ?? '')) ? $input : '' }}">
                    @error($field)<span role="alert">{{ $message }}</span>@enderror
                </label>
            @endforeach
            <button class="es-button es-button--primary" type="submit">Simpan kontak</button>
        </form>
    </div>
@endsection
