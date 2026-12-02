@props(['name', 'label', 'options', 'value' => '', 'prompt' => 'Semua'])
<label class="es-admin-select">
    <span class="sr-only">{{ $label }}</span>
    <select name="{{ $name }}">
        <option value="">{{ $prompt }}</option>
        @foreach($options as $key => $option)
            <option value="{{ $key }}" @selected((string) $key === (string) $value)>{{ $option }}</option>
        @endforeach
    </select>
    <x-explore.admin-icon name="select" />
</label>
