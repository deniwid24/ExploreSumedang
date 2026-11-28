@props(['id'])

<x-explore.button variant="secondary" :icon="true" hidden class="es-drawer-trigger" data-es-drawer-trigger
    aria-label="Buka menu" aria-controls="{{ $id }}" aria-expanded="false" aria-haspopup="dialog">
    <svg viewBox="0 0 24 24" aria-hidden="true" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round">
        <path d="M4 6h16M4 12h16M4 18h16"/>
    </svg>
</x-explore.button>
