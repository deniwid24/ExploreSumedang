@php
    $item = fn (string $route, string $label, string $icon, bool $active) => compact('route', 'label', 'icon', 'active');
    $dashboard = $item('admin.dashboard', 'Dashboard', 'dashboard', request()->routeIs('admin.dashboard'));
    $categories = $item('admin.categories.index', 'Kelola Kategori', 'category', request()->routeIs('admin.categories.*'));
    $catalog = \App\Http\AdminCatalog::forRequest(request());
    $businessPage = request()->routeIs('admin.umkms.*');
    $data = [['Wisata', route('admin.destinations.index'), $catalog->destination]];
    foreach (\App\Http\PublicCatalog::BUSINESSES as $slug => $label) {
        $data[] = [$label, route('admin.umkms.index', ['category' => $slug]), $businessPage && $catalog->variant === $slug];
    }
    $operations = [
        ['admin.catalog-photo-reviews', 'index', 'Review Foto Katalog', 'catalog'],
        ['admin.partners', 'index', 'Kelola Akun Mitra', 'partners'],
        ['admin.reviews', 'index', 'Rating & Ulasan', 'reviews'],
        ['admin.bino', 'index', 'Data Bino AI', 'bino'],
        ['admin.reports', 'index', 'Laporan', 'reports'],
        ['admin.complaints', 'index', 'Pengaduan', 'reviews'],
        ['admin.settings', 'edit', 'Pengaturan', 'settings'],
    ];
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
    <a href="{{ route('admin.umkms.index') }}" @if($businessPage && $catalog->variant === null) aria-current="page" @endif>
        <x-explore.admin-icon name="stat-business" />Semua UMKM
    </a>
    <a href="{{ route($categories['route']) }}" @if($categories['active']) aria-current="page" @endif>
        <x-explore.admin-icon :name="$categories['icon']" />{{ $categories['label'] }}
    </a>
    @foreach($operations as [$prefix, $page, $label, $icon])
        <a href="{{ route($prefix.'.'.$page) }}" @if(request()->routeIs($prefix.'.*')) aria-current="page" @endif>
            <x-explore.admin-icon :name="$icon" />{{ $label }}
        </a>
    @endforeach
</div>
