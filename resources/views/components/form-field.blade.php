@props([
    'name',
    'label',
    'type' => 'text',
    'value' => null,
    'required' => false,
    'help' => null,
    'id' => null,
])

@php
    $fieldId = $id ?? $name;
    $invalid = $errors->has($name);
    $describedBy = trim(
        ($help ? $fieldId.'-help ' : '').
        ($invalid ? $fieldId.'-error' : '')
    );
@endphp

<div class="mb-3">
    <label for="{{ $fieldId }}" class="form-label fw-medium">
        {{ $label }}

        @if($required)
            <span class="text-danger" aria-hidden="true">*</span>
        @endif
    </label>

    <input id="{{ $fieldId }}"
           name="{{ $name }}"
           type="{{ $type }}"
           @if(!in_array($type, ['password', 'file'], true))
               value="{{ old($name, $value) }}"
           @endif
           @required($required)
           @if($invalid) aria-invalid="true" @endif
           @if($describedBy !== '')
               aria-describedby="{{ $describedBy }}"
           @endif
           {{ $attributes->class([
               'form-control',
               'is-invalid' => $invalid,
           ]) }}>

    @if($help)
        <div id="{{ $fieldId }}-help" class="form-text">
            {{ $help }}
        </div>
    @endif

    <x-validation-error :name="$name" :id="$fieldId.'-error'" />
</div>
