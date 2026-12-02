@props(['name'])
<img src="{{ asset('images/partner-v2/'.$name.'.svg') }}" alt="" {{ $attributes->class('es-partner-icon') }}>
