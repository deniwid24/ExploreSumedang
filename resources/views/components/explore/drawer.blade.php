@props(['id', 'public' => false])

<dialog id="{{ $id }}" @class(['es-drawer', 'es-public-drawer' => $public]) aria-labelledby="{{ $id }}-title">
    <div class="es-drawer__content">
        <header class="es-drawer__heading">
            @if($public)
                <x-explore.brand />
            @endif
            <h2 id="{{ $id }}-title">{{ $public ? 'Menu Navigasi' : 'Navigasi' }}</h2>
            <x-explore.button variant="secondary" :icon="true" data-es-drawer-close aria-label="Tutup menu" autofocus>
                <svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                    <path d="m6 6 12 12M18 6 6 18"/>
                </svg>
            </x-explore.button>
        </header>
        <div data-es-drawer-body></div>
    </div>
</dialog>
