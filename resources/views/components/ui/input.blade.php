@props([
    'name',
    'label' => null,
    'type' => 'text',
])

@php
    $id = $attributes->get('id', $name);
    $inputValue = old($name, $attributes->get('value'));
@endphp

<div {{ $attributes->only('class')->merge(['class' => 'mb-3']) }}>
    @if ($label)
        <label for="{{ $id }}" class="form-label">{{ $label }}</label>
    @endif

    <input
        type="{{ $type }}"
        name="{{ $name }}"
        id="{{ $id }}"
        value="{{ $inputValue }}"
        {{ $attributes->except(['id', 'name', 'type', 'value', 'class'])->merge([
            'class' => 'form-control'.($errors->has($name) ? ' is-invalid' : ''),
        ]) }}
    >

    @error($name)
        <div class="invalid-feedback">{{ $message }}</div>
    @enderror
</div>
