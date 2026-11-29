@props(['items', 'originalIcons' => false])

<ul class="es-nav-links">
    @foreach($items as $item)
        <li>
            <a href="{{ $item['href'] }}" @if($item['current'] ?? false) aria-current="page" @endif>
                @isset($item['icon'])
                    <x-explore.figma-icon :name="$item['icon']" :original="$originalIcons" />
                @endisset
                {{ $item['label'] }}
            </a>
        </li>
    @endforeach
    {{ $slot }}
</ul>
