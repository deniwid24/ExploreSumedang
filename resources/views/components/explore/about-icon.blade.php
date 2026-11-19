@props(['name'])

<svg {{ $attributes->class('about-icon') }} aria-hidden="true" focusable="false"><use href="#about-{{ $name }}"></use></svg>
