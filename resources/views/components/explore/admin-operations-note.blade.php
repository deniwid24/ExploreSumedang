@props(['heading', 'icon' => 'info'])

<aside {{ $attributes->class('es-ops-note') }}>
    <span class="es-ops-note__icon"><x-explore.admin-icon :name="$icon" /></span>
    <div><h2>{{ $heading }}</h2><p>{{ $slot }}</p></div>
</aside>
