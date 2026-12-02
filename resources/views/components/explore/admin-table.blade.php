@props(['label', 'columns', 'paginator', 'empty' => 'Belum ada data yang cocok dengan filter.'])
<div {{ $attributes->class('es-admin-table-panel') }}>
    @if($paginator->isNotEmpty())
        <div class="es-admin-table-scroll" tabindex="0" role="region" aria-label="{{ $label }}">
            <table class="es-admin-table">
                <caption class="sr-only">{{ $label }}</caption>
                <thead><tr>
                    @foreach($columns as $column)<th scope="col">{{ $column }}</th>@endforeach
                </tr></thead>
                <tbody>{{ $slot }}</tbody>
            </table>
        </div>
        <x-explore.admin-pagination :paginator="$paginator" />
    @else
        <x-explore.admin-empty :label="$empty">
            @if($paginator->currentPage() > 1)<a href="{{ $paginator->url(1) }}">Kembali ke halaman pertama</a>@endif
        </x-explore.admin-empty>
    @endif
</div>
