@props([
    'name' => null,
    'label',
    'id' => null,
    'type' => 'text',
    'control' => 'input',
    'options' => [],
    'hint' => null,
    'value' => null,
    'errorKey' => null,
    'checked' => false,
    'reveal' => false,
    'revealIcon' => null,
    'leadingIcon' => null,
    'trailingIcon' => null,
    'prefix' => null,
    'placeholderOption' => null,
])

@php
    $fieldId = $id ?? $name ?? 'auth-field';
    $value = is_scalar($value) ? $value : null;
    $message = $errors->first($errorKey ?? $name);
    $description = trim(implode(' ', array_filter([
        $attributes->get('aria-describedby'),
        $hint ? $fieldId.'-hint' : null,
        $message ? $fieldId.'-error' : null,
    ])));
    $checkbox = $control === 'input' && $type === 'checkbox';
    $passwordToggle = $control === 'input' && $type === 'password' && $reveal;
    $fieldAttributes = $attributes
        ->except(['aria-describedby', 'aria-invalid'])
        ->class([
            'es-control w-full rounded-xl border bg-background px-4 py-3 text-base' => ! $checkbox,
            'border-red-700' => ! $checkbox && $message,
            'border-primary/25' => ! $checkbox && ! $message,
            'es-checkbox' => $checkbox,
        ])
        ->merge(array_filter([
            'aria-invalid' => $message ? 'true' : $attributes->get('aria-invalid'),
            'aria-describedby' => $description ?: null,
        ]));
@endphp

<div class="es-field">
    @if($checkbox)
        <label for="{{ $fieldId }}" class="es-field__check">
            <input id="{{ $fieldId }}" name="{{ $name }}" type="checkbox" value="{{ $value ?? '1' }}" @checked($checked) {{ $fieldAttributes }}>
            <span>{{ $label }}</span>
        </label>
    @else
        <label for="{{ $fieldId }}" class="es-field__label mb-2 block text-sm font-semibold">{{ $label }}</label>
        @if($control === 'select')
            @if($trailingIcon)<div class="es-field__control es-field__control--select">@endif
            <select id="{{ $fieldId }}" name="{{ $name }}" {{ $fieldAttributes }}>
                @if($placeholderOption)<option value="">{{ $placeholderOption }}</option>@endif
                @foreach($options as $optionValue => $optionLabel)
                    <option value="{{ $optionValue }}" @selected($value !== null && (string) $value === (string) $optionValue)>{{ $optionLabel }}</option>
                @endforeach
                {{ $slot }}
            </select>
            @if($trailingIcon)
                <img class="es-field__trailing" src="{{ $trailingIcon }}" alt="">
            </div>
            @endif
        @elseif($control === 'textarea')
            <textarea id="{{ $fieldId }}" name="{{ $name }}" {{ $fieldAttributes }}>{{ $value }}</textarea>
        @elseif($passwordToggle)
            <div @class(['es-field__password', 'es-field__control', 'es-field__control--leading' => $leadingIcon])>
                <input id="{{ $fieldId }}" name="{{ $name }}" type="password" {{ $fieldAttributes }}>
                @if($leadingIcon)<img class="es-field__leading" src="{{ $leadingIcon }}" alt="">@endif
                <x-explore.button type="button" variant="secondary" :icon="true" hidden data-es-password-toggle data-password-label="{{ $label }}" aria-controls="{{ $fieldId }}" aria-pressed="false" aria-label="Tampilkan {{ $label }}" title="Tampilkan {{ $label }}">
                    <span class="es-password-toggle__icons" aria-hidden="true">
                    <svg class="es-password-toggle__eye" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <path d="M2 12s3.5-6 10-6 10 6 10 6-3.5 6-10 6S2 12 2 12Z"/>
                        <circle cx="12" cy="12" r="2.5"/>
                    </svg>
                    <svg class="es-password-toggle__eye-off" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.75">
                        <path d="M3 3l18 18"/>
                        <path d="M10.6 10.7a2 2 0 002.7 2.7"/>
                        <path d="M9.9 4.2A11 11 0 0112 4c6.5 0 10 8 10 8a17 17 0 01-2.1 3"/>
                        <path d="M6.6 6.1C3.8 7.8 2 12 2 12s3.5 8 10 8a10 10 0 003.4-.6"/>
                    </svg>
                    </span>
                </x-explore.button>
            </div>
        @else
            @if($leadingIcon || $trailingIcon || $prefix)
                <div @class(['es-field__control', 'es-field__control--leading' => $leadingIcon, 'es-field__control--trailing' => $trailingIcon, 'es-field__control--prefix' => $prefix])>
                @if($prefix)<div class="es-field__prefix" aria-hidden="true"><span class="es-auth-register__flag"></span>{{ $prefix }}</div>@endif
            @endif
            <input id="{{ $fieldId }}" @if($name) name="{{ $name }}" @endif type="{{ $type }}"
                @if($value !== null && $type !== 'password') value="{{ $value }}" @endif
                {{ $fieldAttributes }}>
            @if($leadingIcon || $trailingIcon || $prefix)
                @if($leadingIcon)<img class="es-field__leading" src="{{ $leadingIcon }}" alt="">@endif
                @if($trailingIcon)<img class="es-field__trailing" src="{{ $trailingIcon }}" alt="">@endif
                </div>
            @endif
        @endif
    @endif
    @if($hint)
        <p id="{{ $fieldId }}-hint" class="es-field__hint mt-2 text-sm text-ink/70">{{ $hint }}</p>
    @endif
    @if($message)
        <x-explore.validation-error id="{{ $fieldId }}-error">{{ $message }}</x-explore.validation-error>
    @endif
</div>
