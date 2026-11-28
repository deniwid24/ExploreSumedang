@props(['items'])

<nav aria-label="Breadcrumb" {{ $attributes->class(['es-breadcrumb']) }}>
    <ol>
        @foreach($items as $item)
            <li>
                @if(! $loop->first)
                    <span class="es-breadcrumb__separator" aria-hidden="true">/</span>
                @endif
                @if($loop->last)
                    <span aria-current="page">{{ $item['label'] }}</span>
                @elseif(isset($item['href']))
                    <a href="{{ $item['href'] }}">{{ $item['label'] }}</a>
                @else
                    <span>{{ $item['label'] }}</span>
                @endif
            </li>
        @endforeach
    </ol>
</nav>
