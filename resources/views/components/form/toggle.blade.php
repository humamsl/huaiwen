@props(['name', 'label', 'checked' => false, 'help' => null])
@php($isOn = (bool) old($name, $checked))
<label {{ $attributes->merge(['class' => 'flex cursor-pointer items-start gap-3 rounded-xl p-1']) }} x-data="{ on: @js($isOn) }">
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" name="{{ $name }}" value="1" class="peer sr-only" x-model="on" @checked($isOn)>
    <span class="relative mt-0.5 inline-flex h-6 w-11 shrink-0 rounded-full transition peer-focus-visible:ring-4 peer-focus-visible:ring-electric-500/20"
          :class="on ? 'bg-electric-500' : 'bg-slate-300'">
        <span class="absolute left-0.5 top-0.5 size-5 rounded-full bg-white shadow transition" :class="on ? 'translate-x-5' : ''"></span>
    </span>
    <span>
        <span class="block text-sm font-medium text-slate-700">{{ $label }}</span>
        @if ($help)
            <span class="block text-xs text-slate-500">{{ $help }}</span>
        @endif
    </span>
</label>
