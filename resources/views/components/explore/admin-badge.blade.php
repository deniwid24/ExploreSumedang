@props(['status', 'label' => null])
<span {{ $attributes->class(['es-admin-badge', 'es-admin-badge--'.$status]) }}>
    {{ $label ?? (\App\Http\AdminCatalog::STATUSES[$status] ?? match($status) {
        'active' => 'Aktif',
        'inactive' => 'Nonaktif',
        default => $status,
    }) }}
</span>
