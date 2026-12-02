@props(['image', 'business', 'placeholder' => 'photo-dashboard'])

@php
    $url = $image?->isManagedUpload()
        ? route('mitra.profile.photo', [$business, $image])
        : $image?->public_url;
@endphp

<div {{ $attributes->class('es-partner-photo') }}>
    @if($url)
        <img src="{{ $url }}" class="es-partner-photo__image" alt="{{ $image->alt_text ?? 'Foto '.$business->name }}">
    @else
        <x-explore.partner-icon :name="$placeholder" />
    @endif
    {{ $slot }}
</div>
