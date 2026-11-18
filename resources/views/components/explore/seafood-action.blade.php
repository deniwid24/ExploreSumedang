@props(['href', 'label', 'icon' => null])

@if($href)
    <a {{ $attributes->class('seafood-action') }} href="{{ $href }}" target="_blank" rel="noopener noreferrer">
        @if($icon)<i class="seafood-icon seafood-icon--{{ $icon }}" aria-hidden="true"></i>@endif
        {{ $label }}
    </a>
@else
    <button {{ $attributes->class('seafood-action') }} type="button" disabled aria-label="{{ $label }} belum tersedia">
        @if($icon)<i class="seafood-icon seafood-icon--{{ $icon }}" aria-hidden="true"></i>@endif
        {{ $label }}
    </button>
@endif
