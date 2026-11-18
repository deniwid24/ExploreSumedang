@props(['name'])

<svg {{ $attributes->class('kuliner-icon') }} aria-hidden="true" focusable="false"><use href="#kuliner-{{ $name }}"></use></svg>
