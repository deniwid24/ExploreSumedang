@props(['title', 'description' => null, 'level' => 2, 'id' => null])

<div {{ $attributes->class(['es-heading']) }}>
    @if((int) $level === 1)
        <h1 @if($id) id="{{ $id }}" @endif>{{ $title }}</h1>
    @else
        <h2 @if($id) id="{{ $id }}" @endif>{{ $title }}</h2>
    @endif
    @if($description)
        <p>{{ $description }}</p>
    @endif
    {{ $slot }}
</div>
