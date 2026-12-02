@props(['links', 'groups' => [], 'icons' => []])

@php
    $availableLinks = fn (array $routes) => collect($routes)
        ->filter(fn (string $label, string $name) => Route::has($name))
        ->map(fn (string $label, string $name) => [
            'label' => $label,
            'href' => route($name),
            'current' => request()->routeIs($name),
        ]);
@endphp

@if($icons)
    <ul class="es-nav-links">
        @foreach($availableLinks($links) as $name => $item)
            @php($current = $item['current'] || ($name !== 'mitra.dashboard' && request()->routeIs(\Illuminate\Support\Str::beforeLast($name, '.').'.*')))
            <li><a href="{{ $item['href'] }}" @if($current) aria-current="page" @endif>
                <x-explore.partner-icon :name="$icons[$name]" />{{ $item['label'] }}
            </a></li>
        @endforeach
    </ul>
@else
    <x-explore.nav-links :items="$availableLinks($links)" />
@endif
@foreach($groups as $label => $routes)
    @php($items = $availableLinks($routes))
    @if($items->isNotEmpty())
        <details class="es-submenu" @if($items->contains('current', true)) open @endif>
            <summary>{{ $label }}</summary>
            <x-explore.nav-links :items="$items" />
        </details>
    @endif
@endforeach
