@props(['name', 'label', 'type' => 'text', 'hint' => null, 'value' => null])

<div>
    <label for="{{ $name }}" class="mb-2 block text-sm font-semibold">{{ $label }}</label>
    <input id="{{ $name }}" name="{{ $name }}" type="{{ $type }}"
        @if($value !== null) value="{{ $value }}" @endif
        @error($name) aria-invalid="true" @enderror
        @if($hint || $errors->has($name)) aria-describedby="{{ trim(($hint ? $name.'-hint ' : '').($errors->has($name) ? $name.'-error' : '')) }}" @endif
        {{ $attributes->class(['w-full rounded-xl border bg-background px-4 py-3 text-base', 'border-red-700' => $errors->has($name), 'border-primary/25' => ! $errors->has($name)]) }}>
    @if($hint)<p id="{{ $name }}-hint" class="mt-2 text-sm text-ink/70">{{ $hint }}</p>@endif
    @error($name)<p id="{{ $name }}-error" class="mt-2 text-sm text-red-700">{{ $message }}</p>@enderror
</div>
