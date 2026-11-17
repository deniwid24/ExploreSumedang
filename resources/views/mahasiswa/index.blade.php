@extends('mahasiswa.layout')
@section('title', 'Data Mahasiswa')
@section('content')
    <div class="page-heading"><div><p class="eyebrow">DIREKTORI AKADEMIK</p><h1>Data mahasiswa<span>.</span></h1><p>Kelola informasi mahasiswa dengan lebih mudah dan terstruktur.</p></div><a class="button" href="{{ route('mahasiswa.create') }}"><span aria-hidden="true">＋</span> Tambah mahasiswa</a></div>
    <div class="stats">
        <article class="stat"><span class="stat-icon purple">▦</span><p>Total mahasiswa</p><strong>{{ number_format($total) }}</strong><small>Seluruh mahasiswa terdaftar</small></article>
        <article class="stat"><span class="stat-icon green">↗</span><p>Mahasiswa aktif</p><strong>{{ number_format($aktif) }}</strong><small>Status akademik aktif</small></article>
        <article class="stat"><span class="stat-icon blue">▤</span><p>Program studi</p><strong>{{ number_format($prodi) }}</strong><small>Program studi terdaftar</small></article>
        <article class="stat"><span class="stat-icon orange">✧</span><p>Mahasiswa lulus</p><strong>{{ number_format($lulus) }}</strong><small>Telah menyelesaikan studi</small></article>
    </div>
    <section class="panel">
        <div class="panel-heading"><div><h2>Direktori mahasiswa <span class="count">{{ $mahasiswas->total() }}</span></h2><p>Informasi identitas dan status akademik mahasiswa.</p></div><span class="table-label">DATABASE MAHASISWA</span></div>
        <form class="toolbar" method="GET" action="{{ route('mahasiswa.index') }}">
            <div class="search"><label class="sr-only" for="q">Cari mahasiswa</label><span aria-hidden="true">⌕</span><input id="q" name="q" maxlength="100" value="{{ request('q') }}" placeholder="Cari nama, NIM, email, atau program studi…"></div>
            <label class="sr-only" for="status">Filter status</label><select name="status" id="status"><option value="">Semua status</option>@foreach(['Aktif', 'Cuti', 'Lulus', 'Nonaktif'] as $status)<option value="{{ $status }}" @selected(request('status') === $status)>{{ $status }}</option>@endforeach</select>
            <button class="button secondary" type="submit">Cari</button>
            @if(request()->filled('q') || request()->filled('status'))<a class="reset" href="{{ route('mahasiswa.index') }}">Reset</a>@endif
        </form>
        @if($errors->any())<div class="error-summary" role="alert">{{ $errors->first() }}</div>@endif
        <div class="table-scroll"><table><thead><tr><th scope="col">MAHASISWA</th><th scope="col">NIM</th><th scope="col">PROGRAM STUDI</th><th scope="col">ANGKATAN</th><th scope="col">STATUS</th><th scope="col" class="actions-heading">AKSI</th></tr></thead><tbody>
            @forelse($mahasiswas as $mahasiswa)
                <tr><td><div class="student"><span class="avatar">{{ mb_strtoupper(mb_substr($mahasiswa->nama, 0, 1)) }}</span><div><strong>{{ $mahasiswa->nama }}</strong><span>{{ $mahasiswa->email }}</span></div></div></td><td class="nim">{{ $mahasiswa->nim }}</td><td>{{ $mahasiswa->program_studi }}</td><td>{{ $mahasiswa->angkatan }}</td><td><span class="status {{ strtolower($mahasiswa->status) }}"><i></i>{{ $mahasiswa->status }}</span></td><td><div class="row-actions"><a href="{{ route('mahasiswa.edit', $mahasiswa) }}" class="edit-link" aria-label="Edit {{ $mahasiswa->nama }}">Edit</a><form method="POST" action="{{ route('mahasiswa.destroy', $mahasiswa) }}" data-delete-name="{{ $mahasiswa->nama }}">@csrf @method('DELETE')<button class="delete-link" type="submit" aria-label="Hapus {{ $mahasiswa->nama }}">Hapus</button></form></div></td></tr>
            @empty
                <tr><td colspan="6"><div class="empty"><span>▦</span><h3>{{ $total ? 'Mahasiswa tidak ditemukan' : 'Mulai dari mahasiswa pertama' }}</h3><p>{{ $total ? 'Coba kata kunci atau status lain untuk menemukan data.' : 'Tambahkan data mahasiswa untuk mulai mengelola direktori akademik.' }}</p><a class="button secondary" href="{{ $total ? route('mahasiswa.index') : route('mahasiswa.create') }}">{{ $total ? 'Tampilkan semua data' : '＋ Tambah mahasiswa' }}</a></div></td></tr>
            @endforelse
        </tbody></table></div>
        <div class="table-footer"><span>Menampilkan {{ $mahasiswas->firstItem() ?? 0 }}–{{ $mahasiswas->lastItem() ?? 0 }} dari {{ $mahasiswas->total() }} mahasiswa</span><nav class="pagination" aria-label="Halaman mahasiswa">@if($mahasiswas->onFirstPage())<span aria-disabled="true">← Sebelumnya</span>@else<a href="{{ $mahasiswas->previousPageUrl() }}">← Sebelumnya</a>@endif<span class="current">{{ $mahasiswas->currentPage() }} / {{ $mahasiswas->lastPage() }}</span>@if($mahasiswas->hasMorePages())<a href="{{ $mahasiswas->nextPageUrl() }}">Berikutnya →</a>@else<span aria-disabled="true">Berikutnya →</span>@endif</nav></div>
    </section>
@endsection
