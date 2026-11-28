@props(['available', 'statusId', 'showChevron' => false])

@if($available)
    <a href="{{ route('partner-applications.create') }}" {{ $attributes->class('es-partner-registration__trigger') }}>
        <x-explore.figma-icon name="partner" />
        <span>Daftar Mitra</span>
        @if($showChevron)<span aria-hidden="true">›</span>@endif
    </a>
@else
    <details class="es-partner-registration">
        <summary aria-describedby="{{ $statusId }}" {{ $attributes->class('es-partner-registration__trigger') }}>
            <x-explore.figma-icon name="partner" />
            <span>Daftar Mitra</span>
            @if($showChevron)<span aria-hidden="true">›</span>@endif
        </summary>
        <p id="{{ $statusId }}" class="es-partner-registration__status">Pendaftaran mitra belum dibuka.</p>
    </details>
@endif
