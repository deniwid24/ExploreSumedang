@props(['tone' => 'info'])

<span {{ $attributes->class(['es-badge', 'es-tone--'.$tone]) }}>{{ $slot }}</span>
