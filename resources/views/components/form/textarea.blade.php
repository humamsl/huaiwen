@props(['name', 'label' => null, 'value' => null, 'help' => null, 'required' => false, 'rows' => 4])
@php
    $key = str($name)->replace(['[', ']'], ['.', ''])->toString();
    $hasError = $errors->has($key);
    $id = $attributes->get('id', 'f_'.str($key)->replace('.', '_'));
@endphp
<div {{ $attributes->only('class') }}>
    @if ($label)
        <label for="{{ $id }}" class="form-label">{{ $label }} @if ($required)<span class="text-rose-500">*</span>@endif</label>
    @endif
    <textarea name="{{ $name }}" id="{{ $id }}" rows="{{ $rows }}" @if ($required) required @endif
              {{ $attributes->except(['class', 'id'])->merge(['class' => 'form-input'.($hasError ? ' form-input-error' : '')]) }}>{{ old($key, $value) }}</textarea>
    @if ($help && ! $hasError)
        <p class="form-help">{{ $help }}</p>
    @endif
    @error($key)
        <p class="form-error">{{ $message }}</p>
    @enderror
</div>
