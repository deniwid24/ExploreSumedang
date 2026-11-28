@props(['label'])

<div role="region" tabindex="0" aria-label="{{ $label }}" {{ $attributes->class(['es-table-region']) }}>
    {{ $slot }}
</div>
