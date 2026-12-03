@props(['items', 'originalIcons' => false, 'mobileIcons' => false])

<ul class="es-nav-links">
    @foreach($items as $item)
        <li>
            <a href="{{ $item['href'] }}" @if($item['current'] ?? false) aria-current="page" @endif>
                @isset($item['icon'])
                    <x-explore.figma-icon :name="$item['icon']" :original="$originalIcons" :mobile-navigation="$mobileIcons" />
                @endisset
                {{ $item['label'] }}
            </a>
        </li>
    @endforeach
    {{ $slot }}
</ul>
