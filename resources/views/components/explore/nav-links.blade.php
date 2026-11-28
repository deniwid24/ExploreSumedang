@props(['items'])

<ul class="es-nav-links">
    @foreach($items as $item)
        <li>
            <a href="{{ $item['href'] }}" @if($item['current'] ?? false) aria-current="page" @endif>{{ $item['label'] }}</a>
        </li>
    @endforeach
</ul>
