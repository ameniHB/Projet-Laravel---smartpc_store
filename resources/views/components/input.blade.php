@props([
    'name',
    'label' => null,
    'type' => 'text',
    'bag' => 'default',
    'help' => null,
    'value' => null,
])
@php
    $id = $attributes->get('id', $name.'-'.($bag === 'default' ? 'field' : $bag));
    $error = $errors->getBag($bag)->first($name);
    $keepsValue = ! in_array($type, ['password', 'file'], true);
@endphp
<div class="mb-3">
    @if ($label)
        <label for="{{ $id }}" class="form-label fw-semibold">{{ $label }}</label>
    @endif
    <input
        type="{{ $type }}"
        id="{{ $id }}"
        name="{{ $name }}"
        @if ($keepsValue) value="{{ old($name, $value) }}" @endif
        {{ $attributes->except('id')->class(['form-control', 'is-invalid' => $error]) }}
        @if ($error) aria-describedby="{{ $id }}-error" @endif
    >
    @if ($error)
        <div id="{{ $id }}-error" class="invalid-feedback">{{ $error }}</div>
    @elseif ($help)
        <div class="form-text">{{ $help }}</div>
    @endif
</div>
