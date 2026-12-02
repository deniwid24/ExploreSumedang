@php
    $item = fn (string $route, string $label, string $icon, bool $active) => compact('route', 'label', 'icon', 'active');
    $dashboard = $item('admin.dashboard', 'Dashboard', 'dashboard', request()->routeIs('admin.dashboard'));
    $categories = $item('admin.categories.index', 'Kelola Kategori', 'category', request()->routeIs('admin.categories.*'));
    $catalog = \App\Http\AdminCatalog::forRequest(request());
    $businessPage = request()->routeIs('admin.umkms.*');
    $data = [
        ['Wisata', route('admin.destinations.index'), $catalog->destination],
        ['Kuliner', route('admin.umkms.index', ['category' => 'kuliner']), $businessPage && $catalog->variant === 'kuliner'],
        ['UMKM', route('admin.umkms.index'), $businessPage && $catalog->variant === null],
        ['Kerajinan', route('admin.umkms.index', ['category' => 'kerajinan']), $businessPage && $catalog->variant === 'kerajinan'],
    ];
    $unavailable = ['partners' => 'Kelola Akun Mitra', 'reviews' => 'Rating & Ulasan', 'bino' => 'Data Bino AI', 'reports' => 'Laporan', 'settings' => 'Pengaturan'];
@endphp

<div class="es-admin-nav">
    <a href="{{ route($dashboard['route']) }}" @if($dashboard['active']) aria-current="page" @endif>
        <x-explore.admin-icon :name="$dashboard['icon']" />{{ $dashboard['label'] }}
    </a>
    <details open>
        <summary><x-explore.admin-icon name="catalog" />Data Tempat &amp; Usaha <x-explore.admin-icon name="expand" class="es-admin-nav__expand" /></summary>
        <ul>
            @foreach($data as [$label, $href, $active])
                <li><a href="{{ $href }}" @if($active) aria-current="page" @endif>{{ $label }}</a></li>
            @endforeach
        </ul>
    </details>
    <a href="{{ route($categories['route']) }}" @if($categories['active']) aria-current="page" @endif>
        <x-explore.admin-icon :name="$categories['icon']" />{{ $categories['label'] }}
    </a>
    @foreach($unavailable as $icon => $label)
        <span class="es-admin-nav__unavailable" aria-disabled="true" title="Modul belum tersedia">
            <x-explore.admin-icon :name="$icon" />{{ $label }}<span class="sr-only">, belum tersedia</span>
        </span>
    @endforeach
</div>
