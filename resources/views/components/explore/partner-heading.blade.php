@props(['title', 'description' => null])
<header {{ $attributes->class('es-partner-heading') }}>
    {{ $slot }}
    <h1>{{ $title }}</h1>
    @if($description)<p>{{ $description }}</p>@endif
</header>
