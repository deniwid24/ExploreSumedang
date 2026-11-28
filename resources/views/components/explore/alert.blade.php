@props(['tone' => 'info'])

<div role="{{ $tone === 'danger' ? 'alert' : 'status' }}" {{ $attributes->class(['es-alert', 'es-tone--'.$tone]) }}>
    {{ $slot }}
</div>
