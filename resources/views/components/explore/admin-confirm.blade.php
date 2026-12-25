@props(['id', 'action', 'label', 'message', 'icon' => null, 'method' => 'DELETE', 'submitVariant' => 'danger'])

<div class="es-admin-confirm" data-admin-confirm>
    <x-explore.button variant="secondary" type="button" :icon="isset($trigger)" data-admin-confirm-open aria-label="{{ $label }}" title="{{ $label }}" aria-haspopup="dialog" aria-controls="{{ $id }}" hidden>
        @if($icon)<x-explore.admin-icon :name="$icon" />@endif
        {{ $trigger ?? $label }}
    </x-explore.button>
    <dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title" aria-describedby="{{ $id }}-description">
        <h2 id="{{ $id }}-title">{{ $label }}</h2>
        <p id="{{ $id }}-description">{{ $message }}</p>
        <div class="es-admin-confirm__actions">
            <form method="dialog" class="es-admin-confirm__cancel"><x-explore.button variant="secondary" type="submit" autofocus>Batal</x-explore.button></form>
        </div>
    </dialog>
    <details data-admin-confirm-fallback>
        <summary>{{ $label }}</summary>
        <p>{{ $message }}</p>
        <form method="POST" action="{{ $action }}" class="es-admin-confirm__form" data-admin-confirm-form>
            @csrf
            @if($method !== 'POST') @method($method) @endif
            {{ $fields ?? '' }}
            <x-explore.button :variant="$submitVariant" type="submit">{{ $label }}</x-explore.button>
        </form>
    </details>
</div>
