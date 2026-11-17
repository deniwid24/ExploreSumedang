<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="description" content="Aplikasi pengelolaan data mahasiswa, program studi, dan status akademik.">
    <title>@yield('title', 'Data Mahasiswa') · KampusData</title>
    @vite(['resources/css/mahasiswa.css', 'resources/js/mahasiswa.js'])
</head>
<body>
    <aside class="sidebar">
        <a href="{{ route('mahasiswa.index') }}" class="brand"><span class="brand-icon">K</span> Kampus<span>Data.</span></a>
        <p class="nav-label">RUANG AKADEMIK</p>
        <a href="{{ route('mahasiswa.index') }}" class="side-link {{ request()->routeIs('home', 'mahasiswa.index') ? 'active' : '' }}"><span aria-hidden="true">▦</span> Data mahasiswa</a>
        <a href="{{ route('mahasiswa.create') }}" class="side-link {{ request()->routeIs('mahasiswa.create') ? 'active' : '' }}"><span aria-hidden="true">＋</span> Tambah mahasiswa</a>
        <div class="sidebar-note"><span class="note-icon">✦</span><strong>Data rapi, kerja lebih mudah.</strong><p>Kelola informasi akademik dalam satu tempat.</p></div>
        <div class="sidebar-footer">Sistem Informasi Mahasiswa<br><span>Laravel · {{ date('Y') }}</span></div>
    </aside>
    <div class="workspace">
        <header class="topbar"><span>Akademik <span class="divider">/</span> <strong>@yield('title', 'Data Mahasiswa')</strong></span><span class="workspace-badge"><i></i> Ruang kerja lokal</span></header>
        <main id="main-content">
            @if(session('success'))<div class="flash" role="status"><span aria-hidden="true">✓</span> {{ session('success') }}</div>@endif
            @yield('content')
        </main>
        <footer class="page-footer">KampusData <span>Manajemen data mahasiswa</span></footer>
    </div>
    <dialog id="deleteDialog">
        <div class="dialog-icon">!</div><h2>Hapus data mahasiswa?</h2>
        <p>Data <strong id="deleteName"></strong> akan dihapus permanen dari database.</p>
        <div class="dialog-actions"><button type="button" class="button secondary" id="cancelDelete">Batal</button><button type="button" class="button danger" id="confirmDelete">Ya, hapus data</button></div>
    </dialog>
</body>
</html>
