@props(['label', 'value', 'icon', 'tone' => 'green', 'hint' => null])
<article {{ $attributes->class(['es-admin-stat', 'es-admin-stat--'.$tone]) }}>
    <div><p>{{ $label }}</p><strong>{{ is_numeric($value) ? number_format((int) $value, 0, ',', '.') : $value }}</strong></div>
    <span class="es-admin-stat__icon"><x-explore.admin-icon :name="$icon" /></span>
    @if($hint)<small>{{ $hint }}</small>@endif
</article>
