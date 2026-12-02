@props(['businesses', 'business', 'destination'])

@if($businesses->count() > 1)
    <form class="es-partner-select" method="GET" action="{{ $destination }}">
        <x-explore.auth-field name="usaha" label="Pilih usaha" control="select" :options="$businesses->pluck('name', 'id')" :value="$business?->getKey()" />
        <x-explore.button type="submit" variant="secondary">Buka usaha</x-explore.button>
    </form>
@endif
