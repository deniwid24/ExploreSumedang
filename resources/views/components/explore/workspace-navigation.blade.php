@props(['links', 'groups' => []])

@php
    $availableLinks = fn (array $routes) => collect($routes)
        ->filter(fn (string $label, string $name) => Route::has($name))
        ->map(fn (string $label, string $name) => [
            'label' => $label,
            'href' => route($name),
            'current' => request()->routeIs($name),
        ]);
@endphp

<x-explore.nav-links :items="$availableLinks($links)" />
@foreach($groups as $label => $routes)
    @php($items = $availableLinks($routes))
    @if($items->isNotEmpty())
        <details class="es-submenu" @if($items->contains('current', true)) open @endif>
            <summary>{{ $label }}</summary>
            <x-explore.nav-links :items="$items" />
        </details>
    @endif
@endforeach
