@php($editing = $attribute->exists)
<x-layouts.admin :title="$editing ? 'Edit Attribute' : 'Add Attribute'">
    <x-admin.page-header :title="$editing ? 'Edit: '.$attribute->name : 'Add Specification Attribute'" :back="route('admin.specifications.index')" />
    <form method="POST" action="{{ $editing ? route('admin.specifications.update', $attribute) : route('admin.specifications.store') }}" class="max-w-2xl" x-data="{ busy: false }" @submit="busy = true">
        @csrf
        @if ($editing) @method('PUT') @endif
        <x-admin.card>
            <div class="grid gap-5 sm:grid-cols-2">
                <x-form.input name="name" label="Attribute name" :value="$attribute->name" required maxlength="100" placeholder="e.g. Processor" />
                <x-form.input name="group" label="Group" :value="$attribute->group" maxlength="60" placeholder="e.g. Performance" />
                <x-form.input name="placeholder" label="Example / placeholder" :value="$attribute->placeholder" maxlength="255" class="sm:col-span-2" placeholder="e.g. Intel Core i5-13400" />
                <x-form.input type="number" name="sort_order" label="Sort order" :value="$attribute->sort_order ?? 0" min="0" />
                <x-form.toggle name="is_default" label="Pre-fill on new products" :checked="$attribute->is_default" class="sm:mt-7" />
            </div>
            <div class="mt-6 flex gap-2 border-t border-slate-100 pt-6">
                <button type="submit" class="btn btn-primary" :disabled="busy"><x-lucide-save class="size-4" /> Save</button>
                <a href="{{ route('admin.specifications.index') }}" class="btn btn-secondary">Cancel</a>
            </div>
        </x-admin.card>
    </form>
</x-layouts.admin>
