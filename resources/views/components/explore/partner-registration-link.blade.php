@props(['available', 'statusId', 'showChevron' => false, 'original' => false, 'mobileNavigation' => false, 'message' => 'Pendaftaran mitra belum dibuka.'])

@php($label = $showChevron ? 'Daftar' : 'Daftar Mitra')

@if($available)
    <a href="{{ route('partner-applications.create') }}" {{ $attributes->class('es-partner-registration__trigger') }}>
        @unless($showChevron)<x-explore.figma-icon name="partner" :original="$original" :mobile-navigation="$mobileNavigation" />@endunless
        <span @if($showChevron) aria-hidden="true" @endif>{{ $label }}</span>
        @if($showChevron)<span class="sr-only">Daftar Mitra</span><x-explore.figma-icon name="chevron-white" original />@endif
    </a>
@else
    <details class="es-partner-registration">
        <summary aria-describedby="{{ $statusId }}" {{ $attributes->class('es-partner-registration__trigger') }}>
            @unless($showChevron)<x-explore.figma-icon name="partner" :original="$original" :mobile-navigation="$mobileNavigation" />@endunless
            <span @if($showChevron) aria-hidden="true" @endif>{{ $label }}</span>
            @if($showChevron)<span class="sr-only">Daftar Mitra</span><x-explore.figma-icon name="chevron-white" original />@endif
        </summary>
        <p id="{{ $statusId }}" class="es-partner-registration__status">{{ $message }}</p>
    </details>
@endif
