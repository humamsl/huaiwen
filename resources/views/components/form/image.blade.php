@props(['name', 'label', 'current' => null, 'help' => null, 'removeName' => null, 'accept' => 'image/jpeg,image/png,image/webp', 'square' => false])
@php($hasError = $errors->has($name))
<div {{ $attributes }} x-data="{ preview: @js($current), remove: false, fileName: '' }">
    <span class="form-label">{{ $label }}</span>
    <div class="flex flex-col gap-3">
        <div class="flex {{ $square ? 'size-24' : 'h-40 w-full' }} shrink-0 items-center justify-center overflow-hidden rounded-xl bg-slate-50 ring-1 ring-slate-200">
            <template x-if="preview && !remove">
                <img :src="preview" alt="Preview" class="size-full object-contain p-2">
            </template>
            <template x-if="!preview || remove">
                <x-lucide-image class="size-8 text-slate-300" />
            </template>
        </div>
        <div class="flex-1">
            <label class="flex cursor-pointer flex-col items-center justify-center rounded-xl border-2 border-dashed {{ $hasError ? 'border-rose-300' : 'border-slate-200' }} bg-white px-4 py-5 text-center transition hover:border-electric-300 hover:bg-electric-50/40">
                <x-lucide-upload-cloud class="size-6 text-electric-500" />
                <span class="mt-2 text-sm font-medium text-navy-900" x-text="fileName || 'Click to upload an image'"></span>
                <span class="mt-0.5 text-xs text-slate-500">{{ $help ?? 'JPG, PNG or WebP. Max 4 MB.' }}</span>
                <input type="file" name="{{ $name }}" accept="{{ $accept }}" class="sr-only"
                       @change="const f = $event.target.files[0]; if (f) { fileName = f.name; preview = URL.createObjectURL(f); remove = false; }">
            </label>
            @if ($removeName && $current)
                <label class="mt-2 inline-flex items-center gap-2 text-xs text-slate-600">
                    <input type="checkbox" name="{{ $removeName }}" value="1" class="form-checkbox-ui" x-model="remove"> Remove current image
                </label>
            @endif
            @error($name)
                <p class="form-error">{{ $message }}</p>
            @enderror
        </div>
    </div>
</div>
