@props(['action', 'reset', 'search' => '', 'placeholder', 'summary' => null, 'compact' => false])
<form method="GET" action="{{ $action }}" {{ $attributes->class('es-admin-filter') }}>
    <div class="es-admin-filter__fields">
        <label class="es-admin-search">
            <span class="sr-only">Cari data</span>
            <x-explore.admin-icon name="search" />
            <input name="q" type="search" value="{{ $search }}" maxlength="150" placeholder="{{ $placeholder }}">
        </label>
        {{ $slot }}
        <x-explore.button type="submit" variant="secondary">Cari</x-explore.button>
        @if($compact)<a class="es-admin-filter__reset" href="{{ $reset }}">Reset</a>@endif
    </div>
    @unless($compact)
        <div class="es-admin-filter__summary">
            @if($summary)<p>{{ $summary }}</p>@endif
            <a href="{{ $reset }}">Reset filter</a>
        </div>
    @endunless
</form>
