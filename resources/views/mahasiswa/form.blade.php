@extends('mahasiswa.layout')
@section('title', $mahasiswa->exists ? 'Edit Mahasiswa' : 'Tambah Mahasiswa')
@section('content')
    <a class="back-link" href="{{ route('mahasiswa.index') }}">← Kembali ke direktori</a>
    <div class="page-heading"><div><p class="eyebrow">INFORMASI AKADEMIK</p><h1>{{ $mahasiswa->exists ? 'Edit mahasiswa' : 'Tambah mahasiswa' }}<span>.</span></h1><p>Lengkapi identitas dan informasi akademik mahasiswa.</p></div></div>
    <div class="form-layout"><section class="panel form-panel">
        <div class="panel-heading"><div><h2>Identitas mahasiswa</h2><p>Kolom bertanda <span class="required">*</span> wajib diisi.</p></div></div>
        @if($errors->any())<div class="error-summary" role="alert">Data belum disimpan. Periksa kembali kolom yang ditandai.</div>@endif
        <form method="POST" action="{{ $mahasiswa->exists ? route('mahasiswa.update', $mahasiswa) : route('mahasiswa.store') }}">
            @csrf
            @if($mahasiswa->exists) @method('PUT') @endif
            <div class="form-grid">
                @foreach(['nim' => ['NIM', 'text', 'Contoh: 20260001', 20], 'nama' => ['Nama lengkap', 'text', 'Nama sesuai identitas', 100], 'email' => ['Alamat email', 'email', 'Alamat email mahasiswa', 255], 'program_studi' => ['Program studi', 'text', 'Contoh: Informatika', 100], 'angkatan' => ['Angkatan', 'number', 'Tahun masuk', 4], 'telepon' => ['Nomor telepon', 'tel', 'Nomor telepon mahasiswa', 25]] as $name => [$label, $type, $placeholder, $max])
                    <div class="field"><label for="{{ $name }}">{{ $label }} @if($name !== 'telepon')<span class="required">*</span>@else<small>(opsional)</small>@endif</label><input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}" value="{{ old($name, $mahasiswa->$name) }}" placeholder="{{ $placeholder }}" maxlength="{{ $max }}" @required($name !== 'telepon') @if($name === 'angkatan') min="1990" max="{{ date('Y') }}" @endif @if($name === 'nim') inputmode="numeric" pattern="[0-9]{5,20}" @endif @error($name) aria-invalid="true" aria-describedby="{{ $name }}-error" @enderror>@error($name)<span class="field-error" id="{{ $name }}-error">{{ $message }}</span>@enderror</div>
                @endforeach
                <div class="field"><label for="student-status">Status akademik <span class="required">*</span></label><select name="status" id="student-status" required @error('status') aria-invalid="true" aria-describedby="status-error" @enderror>@foreach(['Aktif', 'Cuti', 'Lulus', 'Nonaktif'] as $status)<option value="{{ $status }}" @selected(old('status', $mahasiswa->status) === $status)>{{ $status }}</option>@endforeach</select>@error('status')<span class="field-error" id="status-error">{{ $message }}</span>@enderror</div>
                <div class="field full"><label for="alamat">Alamat <small>(opsional)</small></label><textarea name="alamat" id="alamat" rows="3" maxlength="1000" placeholder="Alamat tempat tinggal mahasiswa" @error('alamat') aria-invalid="true" aria-describedby="alamat-error" @enderror>{{ old('alamat', $mahasiswa->alamat) }}</textarea>@error('alamat')<span class="field-error" id="alamat-error">{{ $message }}</span>@enderror</div>
            </div>
            <div class="form-actions"><a class="button secondary" href="{{ route('mahasiswa.index') }}">Batal</a><button class="button" type="submit">{{ $mahasiswa->exists ? 'Simpan perubahan' : 'Simpan mahasiswa' }} <span aria-hidden="true">→</span></button></div>
        </form>
    </section><aside class="form-note"><span class="note-icon">✦</span><h3>Pastikan data sudah sesuai</h3><p>Gunakan NIM dan email yang unik untuk setiap mahasiswa. NIM terdiri dari 5–20 angka.</p><hr><p>Data akan tersimpan di database dan dapat diperbarui melalui tombol Edit di direktori mahasiswa.</p></aside></div>
@endsection
