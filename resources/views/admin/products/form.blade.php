@php
    $editing = $product->exists;
@endphp
<x-layouts.admin :title="$editing ? 'Edit Product' : 'Add Product'">
    <x-admin.page-header :title="$editing ? 'Edit: '.$product->name : 'Add Product'" :back="$editing ? route('admin.products.show', $product) : route('admin.products.index')"
                         description="Fields marked * are required. Specifications are fully dynamic — add, remove or reorder rows." />

    <form method="POST" action="{{ $editing ? route('admin.products.update', $product) : route('admin.products.store') }}" enctype="multipart/form-data"
          x-data="{ busy: false }" @submit="busy = true" class="grid gap-6 xl:grid-cols-3">
        @csrf
        @if ($editing) @method('PUT') @endif

        <div class="space-y-6 xl:col-span-2">
            <x-admin.card title="Basic Information">
                <div class="grid gap-5 sm:grid-cols-2">
                    <x-form.input name="name" label="Product Name" :value="$product->name" required maxlength="160" class="sm:col-span-2" placeholder="e.g. Huaiwen Desktop PC Vertex D5" />
                    <x-form.input name="model_number" label="Model Number" :value="$product->model_number" required maxlength="60" style="font-family: ui-monospace, monospace" placeholder="e.g. HW-PC-001" help="Unique. Stored in uppercase." />
                    <x-form.select name="category_id" label="Category" :options="$categories->pluck('name', 'id')" :value="$product->category_id" placeholder="Select category" required />
                    <x-form.textarea name="short_description" label="Short Description" :value="$product->short_description" rows="2" maxlength="300" class="sm:col-span-2" help="Shown on product cards and used as meta description fallback (max 300 characters)." />
                    <x-form.textarea name="description" label="Product Description" :value="$product->description" rows="7" class="sm:col-span-2" help="Plain text. Separate paragraphs with an empty line." />
                </div>
            </x-admin.card>

            <x-admin.card title="Specifications" description="Rows marked as highlight appear as short specs on product cards.">
                <div x-data="{ rows: @js($specs), add(label = '') { this.rows.push({ label, value: '', is_highlight: false, placeholder: '' }); this.$nextTick(() => this.$refs.list.querySelector('tr:last-child input')?.focus()) }, move(i, d) { const j = i + d; if (j < 0 || j >= this.rows.length) return; [this.rows[i], this.rows[j]] = [this.rows[j], this.rows[i]]; } }">
                    <datalist id="spec-attributes">
                        @foreach ($attributes as $attr)<option value="{{ $attr->name }}">@endforeach
                    </datalist>
                    <div class="overflow-x-auto">
                        <table class="w-full text-sm">
                            <thead>
                                <tr class="text-left text-xs font-semibold uppercase tracking-wide text-slate-500">
                                    <th class="pb-2 pr-2 font-semibold">Specification</th><th class="pb-2 pr-2 font-semibold">Value</th><th class="pb-2 pr-2 text-center font-semibold">Highlight</th><th class="pb-2"></th>
                                </tr>
                            </thead>
                            <tbody x-ref="list">
                                <template x-for="(row, index) in rows" :key="index">
                                    <tr class="align-top">
                                        <td class="py-1.5 pr-2 w-[36%]">
                                            <input type="text" :name="`specs[${index}][label]`" x-model="row.label" list="spec-attributes" maxlength="100" class="form-input py-2" placeholder="e.g. Processor" aria-label="Specification name">
                                        </td>
                                        <td class="py-1.5 pr-2">
                                            <input type="text" :name="`specs[${index}][value]`" x-model="row.value" maxlength="500" class="form-input py-2" :placeholder="row.placeholder || 'Value'" aria-label="Specification value">
                                        </td>
                                        <td class="py-1.5 pr-2 text-center">
                                            <input type="hidden" :name="`specs[${index}][is_highlight]`" :value="row.is_highlight ? 1 : 0">
                                            <input type="checkbox" x-model="row.is_highlight" class="form-checkbox-ui mt-3" aria-label="Highlight">
                                        </td>
                                        <td class="whitespace-nowrap py-1.5">
                                            <div class="mt-1 flex">
                                                <button type="button" @click="move(index, -1)" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700" aria-label="Move up"><x-lucide-arrow-up class="size-4" /></button>
                                                <button type="button" @click="move(index, 1)" class="rounded-lg p-1.5 text-slate-400 hover:bg-slate-100 hover:text-slate-700" aria-label="Move down"><x-lucide-arrow-down class="size-4" /></button>
                                                <button type="button" @click="rows.splice(index, 1)" class="rounded-lg p-1.5 text-slate-400 hover:bg-rose-50 hover:text-rose-600" aria-label="Remove row"><x-lucide-x class="size-4" /></button>
                                            </div>
                                        </td>
                                    </tr>
                                </template>
                            </tbody>
                        </table>
                    </div>
                    <p x-show="rows.length === 0" class="rounded-xl bg-slate-50 py-6 text-center text-sm text-slate-500">No specifications yet.</p>
                    <div class="mt-4 flex flex-wrap items-center gap-2">
                        <button type="button" @click="add()" class="btn btn-sm btn-secondary"><x-lucide-plus class="size-4" /> Add specification</button>
                        <span class="text-xs text-slate-400">Quick add:</span>
                        @foreach ($attributes->take(8) as $attr)
                            <button type="button" @click="add(@js($attr->name))" class="rounded-lg bg-slate-100 px-2.5 py-1 text-xs font-medium text-slate-600 hover:bg-electric-50 hover:text-electric-700">+ {{ $attr->name }}</button>
                        @endforeach
                    </div>
                </div>
            </x-admin.card>

            <x-admin.card title="Key Features" description="Short highlight statements shown on the product page.">
                <div x-data="{ items: @js($features ?: ['']) }" class="space-y-2">
                    <template x-for="(item, index) in items" :key="index">
                        <div class="flex gap-2">
                            <input type="text" name="features[]" x-model="items[index]" maxlength="200" class="form-input py-2" placeholder="e.g. Tool-less chassis for quick upgrades" aria-label="Feature">
                            <button type="button" @click="items.splice(index, 1)" class="rounded-lg px-2 text-slate-400 hover:bg-rose-50 hover:text-rose-600" aria-label="Remove feature"><x-lucide-x class="size-4" /></button>
                        </div>
                    </template>
                    <button type="button" @click="items.push('')" class="btn btn-sm btn-secondary"><x-lucide-plus class="size-4" /> Add feature</button>
                </div>
            </x-admin.card>

            <x-admin.card title="Warranty Information">
                <div class="grid gap-5 sm:grid-cols-3">
                    <x-form.input type="number" name="default_warranty_months" label="Default Warranty (months)" :value="$product->default_warranty_months" min="1" max="120" required help="Pre-filled when registering SNs." />
                    <x-form.textarea name="warranty_info" label="General Warranty Terms" :value="$product->warranty_info" rows="4" class="sm:col-span-2" help="Public text shown on the product page. One statement per line." />
                </div>
            </x-admin.card>
        </div>

        <div class="space-y-6">
            <x-admin.card title="Publication">
                <div class="space-y-5">
                    <x-form.select name="status" label="Status" :options="['draft' => 'Draft (hidden)', 'published' => 'Published (visible)']" :value="$product->status?->value" required />
                    <x-form.toggle name="is_featured" label="Featured product" help="Shown in the homepage featured section." :checked="$product->is_featured" />
                    <x-form.input type="number" name="sort_order" label="Sort order" :value="$product->sort_order ?? 0" min="0" help="Lower numbers appear first." />
                </div>
            </x-admin.card>

            <x-admin.card title="Product Image">
                <x-form.image name="image" label="Main image" :current="$product->image_path ? $product->imageUrl() : null" remove-name="remove_image"
                              help="JPG, PNG or WebP · min 300×300 px · max 4 MB. Automatically compressed to WebP." />
                <x-form.input name="image_alt" label="Image alt text" :value="$product->image_alt" maxlength="255" class="mt-5" help="Describe the image for accessibility & SEO. Defaults to product name + model." />
            </x-admin.card>

            <x-admin.card title="Photo Gallery" description="Additional photos shown below the main image (max {{ \App\Http\Requests\Admin\ProductRequest::MAX_GALLERY }}).">
                @php
                    $galleryImages = $product->exists ? $product->images : collect();
                @endphp
                @if ($galleryImages->isNotEmpty())
                    <div class="grid grid-cols-3 gap-3">
                        @foreach ($galleryImages as $photo)
                            <label class="group relative block cursor-pointer" x-data="{ remove: {{ in_array($photo->id, (array) old('remove_gallery', [])) ? 'true' : 'false' }} }">
                                <img src="{{ $photo->thumbnailUrl() }}" alt="Gallery photo {{ $loop->iteration }}"
                                     class="aspect-square w-full rounded-lg bg-slate-50 object-contain ring-1 ring-slate-200 transition" :class="remove && 'opacity-30 ring-red-300'">
                                <span class="mt-1.5 flex items-center gap-1.5 text-xs text-slate-500">
                                    <input type="checkbox" name="remove_gallery[]" value="{{ $photo->id }}" x-model="remove" class="size-3.5 rounded border-slate-300 text-red-600 focus:ring-red-500">
                                    Remove
                                </span>
                            </label>
                        @endforeach
                    </div>
                @endif

                <div class="{{ $galleryImages->isNotEmpty() ? 'mt-5' : '' }}" x-data="{ files: [] }">
                    <label for="gallery" class="form-label">Add photos</label>
                    <input type="file" id="gallery" name="gallery[]" multiple accept="image/jpeg,image/png,image/webp"
                           @change="files = [...$event.target.files].map(f => f.name)"
                           class="block w-full text-sm text-slate-500 file:mr-3 file:rounded-lg file:border-0 file:bg-navy-900 file:px-3 file:py-2 file:text-sm file:font-semibold file:text-white hover:file:bg-navy-800">
                    <ul class="mt-2 space-y-0.5 text-xs text-slate-500" x-show="files.length" x-cloak>
                        <template x-for="name in files" :key="name"><li x-text="name"></li></template>
                    </ul>
                    <p class="form-help">JPG, PNG or WebP · min 300×300 px · max 4 MB each. Select several files at once.</p>
                    @error('gallery') <p class="form-error">{{ $message }}</p> @enderror
                    @foreach ($errors->get('gallery.*') as $messages)
                        <p class="form-error">{{ $messages[0] }}</p>
                    @endforeach
                </div>
            </x-admin.card>

            <x-admin.card title="SEO" description="Leave empty to generate automatically.">
                <div class="space-y-5">
                    <x-form.input name="slug" label="URL slug" :value="$product->slug" maxlength="180" help="{{ url('/products') }}/your-slug" />
                    <x-form.input name="meta_title" label="SEO title" :value="$product->meta_title" maxlength="255" />
                    <x-form.textarea name="meta_description" label="Meta description" :value="$product->meta_description" rows="3" maxlength="320" />
                </div>
            </x-admin.card>

            <div class="sticky bottom-4 flex gap-2 rounded-2xl bg-white/90 p-3 shadow-lift ring-1 ring-slate-200 backdrop-blur">
                <button type="submit" class="btn btn-primary flex-1" :disabled="busy">
                    <x-lucide-loader-circle class="size-4 animate-spin" x-show="busy" x-cloak />
                    <x-lucide-save class="size-4" x-show="!busy" /> {{ $editing ? 'Save Changes' : 'Create Product' }}
                </button>
                <a href="{{ $editing ? route('admin.products.show', $product) : route('admin.products.index') }}" class="btn btn-secondary">Cancel</a>
            </div>
        </div>
    </form>
</x-layouts.admin>
