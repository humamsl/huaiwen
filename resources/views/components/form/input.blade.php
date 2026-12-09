@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'help' => null, 'required' => false, 'errorKey' => null])
@php
    $key = $errorKey ?? str($name)->replace(['[', ']'], ['.', ''])->toString();
    $hasError = $errors->has($key);
    $id = $attributes->get('id', 'f_'.str($key)->replace('.', '_'));
@endphp
<div {{ $attributes->only('class') }}>
    @if ($label)
        <label for="{{ $id }}" class="form-label">{{ $label }} @if ($required)<span class="text-rose-500">*</span>@endif</label>
    @endif
    <input type="{{ $type }}" name="{{ $name }}" id="{{ $id }}"
           @if ($type !== 'password') value="{{ old($key, $value) }}" @endif
           @if ($required) required @endif
           @if ($hasError) aria-invalid="true" aria-describedby="{{ $id }}_error" @endif
           {{ $attributes->except(['class', 'id'])->merge(['class' => 'form-input'.($hasError ? ' form-input-error' : '')]) }}>
    @if ($help && ! $hasError)
        <p class="form-help">{{ $help }}</p>
    @endif
    @error($key)
        <p class="form-error" id="{{ $id }}_error">{{ $message }}</p>
    @enderror
</div>
