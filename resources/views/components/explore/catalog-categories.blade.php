@props(['items', 'current' => null, 'compact' => false])

<nav class="es-catalog-switch" aria-label="Kategori utama" data-es-category-carousel>
    <ul>
        @foreach($items as $category)
            <li>
                <x-explore.catalog-category :category="$category" :current="$current === $category['key']" :compact="$compact" />
            </li>
        @endforeach
    </ul>
</nav>
