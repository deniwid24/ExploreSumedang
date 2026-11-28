@props(['items', 'current' => null])

<nav class="es-catalog-switch" aria-label="Kategori utama">
    <ul>
        @foreach($items as $category)
            <li>
                <x-explore.catalog-category :category="$category" :current="$current === $category['key']" />
            </li>
        @endforeach
    </ul>
</nav>
