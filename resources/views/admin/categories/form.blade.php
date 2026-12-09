@php($editing = $category->exists)
<x-layouts.admin :title="$editing ? 'Edit Category' : 'Add Category'">
    <x-admin.page-header :title="$editing ? 'Edit: '.$category->name : 'Add Category'" :back="route('admin.categories.index')" />
    <form method="POST" action="{{ $editing ? route('admin.categories.update', $category) : route('admin.categories.store') }}" class="grid gap-6 xl:grid-cols-3" x-data="{ busy: false }" @submit="busy = true">
        @csrf
        @if ($editing) @method('PUT') @endif
        <div class="space-y-6 xl:col-span-2">
            <x-admin.card title="Category Details">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-form.input name="name" label="Name" :value="$category->name" required maxlength="120" />
                    <x-form.input name="slug" label="URL slug" :value="$category->slug" maxlength="140" help="Leave empty to generate from name." />
                    <x-form.input name="tagline" label="Tagline" :value="$category->tagline" maxlength="255" class="sm:col-span-2" help="Short line shown in the navigation menu and homepage." />
                    <x-form.textarea name="description" label="Description" :value="$category->description" rows="4" class="sm:col-span-2" />
                    <x-form.input name="icon" label="Icon (Lucide name)" :value="$category->icon" maxlength="60" help="e.g. pc-case, monitor, cpu, keyboard. See lucide.dev/icons" />
                    <x-form.input type="number" name="sort_order" label="Sort order" :value="$category->sort_order ?? 0" min="0" />
                </div>
            </x-admin.card>
            <x-admin.card title="SEO">
                <div class="space-y-5">
                    <x-form.input name="meta_title" label="SEO title" :value="$category->meta_title" maxlength="255" />
                    <x-form.textarea name="meta_description" label="Meta description" :value="$category->meta_description" rows="3" maxlength="320" />
                </div>
            </x-admin.card>
        </div>
        <div class="space-y-6">
            <x-admin.card title="Visibility">
                <x-form.toggle name="is_active" label="Active" help="Hidden categories are removed from the website and sitemap." :checked="$category->is_active" />
            </x-admin.card>
            <div class="flex gap-2">
                <button type="submit" class="btn btn-primary flex-1" :disabled="busy"><x-lucide-save class="size-4" /> {{ $editing ? 'Save Changes' : 'Create Category' }}</button>
                <a href="{{ route('admin.categories.index') }}" class="btn btn-secondary">Cancel</a>
            </div>
        </div>
    </form>
</x-layouts.admin>
