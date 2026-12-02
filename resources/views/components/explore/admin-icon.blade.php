@props(['name'])
<img src="{{ asset('images/admin-v2/'.$name.'.svg') }}" alt="" {{ $attributes->class('es-admin-icon') }}>
