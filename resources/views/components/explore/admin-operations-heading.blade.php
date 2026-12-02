@props(['title', 'description'])

<div {{ $attributes->class('es-ops-heading') }}>
    <div class="es-ops-heading__copy">
        <x-explore.breadcrumb :admin="true" :items="[
            ['label' => 'Dashboard', 'href' => route('admin.dashboard')],
            ['label' => $title],
        ]" />
        <h1>{{ $title }}</h1>
        <p>{{ $description }}</p>
    </div>
    @if($slot->isNotEmpty())
        <div class="es-ops-heading__actions">{{ $slot }}</div>
    @endif
</div>
