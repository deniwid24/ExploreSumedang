@props(['id', 'action', 'label', 'message', 'icon' => null])
<div class="es-admin-confirm" data-admin-confirm>
    <x-explore.button variant="secondary" type="button" data-admin-confirm-open aria-haspopup="dialog" aria-controls="{{ $id }}" hidden>
        @if($icon)<x-explore.admin-icon :name="$icon" />@endif
        {{ $label }}
    </x-explore.button>
    <dialog id="{{ $id }}" aria-labelledby="{{ $id }}-title" aria-describedby="{{ $id }}-description">
        <h2 id="{{ $id }}-title">{{ $label }}</h2>
        <p id="{{ $id }}-description">{{ $message }}</p>
        <div class="es-admin-dialog-actions">
            <form method="dialog"><x-explore.button variant="secondary" type="submit" autofocus>Batal</x-explore.button></form>
            <form method="POST" action="{{ $action }}">@csrf @method('DELETE')
                <x-explore.button variant="danger" type="submit">{{ $label }}</x-explore.button>
            </form>
        </div>
    </dialog>
    <noscript>
        <details>
            <summary>{{ $label }}</summary>
            <p>{{ $message }}</p>
            <form method="POST" action="{{ $action }}">@csrf @method('DELETE')
                <x-explore.button variant="danger" type="submit">{{ $label }}</x-explore.button>
            </form>
        </details>
    </noscript>
</div>
