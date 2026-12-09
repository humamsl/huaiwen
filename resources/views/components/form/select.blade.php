@props(['name', 'label' => null, 'options' => [], 'value' => null, 'placeholder' => null, 'help' => null, 'required' => false])
@php
    $key = str($name)->replace(['[', ']'], ['.', ''])->toString();
    $hasError = $errors->has($key);
    $id = $attributes->get('id', 'f_'.str($key)->replace('.', '_'));
    $selected = (string) old($key, $value);
@endphp
<div {{ $attributes->only('class') }}>
    @if ($label)
        <label for="{{ $id }}" class="form-label">{{ $label }} @if ($required)<span class="text-rose-500">*</span>@endif</label>
    @endif
    <select name="{{ $name }}" id="{{ $id }}" @if ($required) required @endif
            {{ $attributes->except(['class', 'id'])->merge(['class' => 'form-input pr-10'.($hasError ? ' form-input-error' : '')]) }}>
        @if ($placeholder !== null)
            <option value="">{{ $placeholder }}</option>
        @endif
        @foreach ($options as $optValue => $optLabel)
            <option value="{{ $optValue }}" @selected($selected === (string) $optValue)>{{ $optLabel }}</option>
        @endforeach
        {{ $slot }}
    </select>
    @if ($help && ! $hasError)
        <p class="form-help">{{ $help }}</p>
    @endif
    @error($key)
        <p class="form-error">{{ $message }}</p>
    @enderror
</div>
