@props(['variant' => 'primary', 'icon' => false, 'type' => 'button'])

<button type="{{ $type }}" {{ $attributes->class(['es-button', 'es-button--'.$variant, 'es-button--icon' => $icon]) }}>
    {{ $slot }}
</button>
