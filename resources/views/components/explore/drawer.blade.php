@props(['id', 'public' => false, 'catalogDirectory' => false, 'partner' => false])

<dialog id="{{ $id }}" @class(['es-drawer', 'es-public-drawer' => $public]) aria-labelledby="{{ $id }}-title">
    <div class="es-drawer__content">
        <header class="es-drawer__heading">
            @if($public)
                <x-explore.brand original :catalog-drawer="$catalogDirectory" />
            @endif
            <h2 id="{{ $id }}-title">{{ $public || $partner ? 'Menu Navigasi' : 'Navigasi' }}</h2>
            <x-explore.button variant="secondary" :icon="true" data-es-drawer-close aria-label="Tutup menu" autofocus>
                @if($public)
                    <x-explore.figma-icon name="close" original />
                @elseif($partner)
                    <x-explore.partner-icon name="close-menu" />
                @else
                    <svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
                        <path d="m6 6 12 12M18 6 6 18"/>
                    </svg>
                @endif
            </x-explore.button>
        </header>
        <div data-es-drawer-body></div>
    </div>
</dialog>
