<?php

namespace App\Http\Requests\Admin;

use App\Enums\ProductStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\File;
use Illuminate\Validation\Validator;

class ProductRequest extends FormRequest
{
    /** Maximum number of additional gallery photos per product. */
    public const MAX_GALLERY = 8;

    public function authorize(): bool
    {
        return $this->user()->can('products.manage');
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'model_number' => strtoupper(trim((string) $this->input('model_number'))),
            'slug' => str((string) $this->input('slug'))->slug()->toString(),
            'is_featured' => $this->boolean('is_featured'),
            'features' => array_values(array_filter((array) $this->input('features', []), fn ($f) => trim((string) $f) !== '')),
        ]);
    }

    public function rules(): array
    {
        $id = $this->route('product')?->id;

        return [
            'name' => ['required', 'string', 'max:160'],
            'slug' => ['nullable', 'string', 'max:180', Rule::unique('products', 'slug')->ignore($id)],
            'model_number' => ['required', 'string', 'max:60', 'regex:/^[A-Z0-9\-_\/. ]+$/', Rule::unique('products', 'model_number')->ignore($id)],
            'category_id' => ['required', 'integer', Rule::exists('product_categories', 'id')],
            'short_description' => ['nullable', 'string', 'max:300'],
            'description' => ['nullable', 'string', 'max:20000'],
            'features' => ['nullable', 'array', 'max:20'],
            'features.*' => ['string', 'max:200'],
            'image' => ['nullable', File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max(4 * 1024), 'dimensions:min_width=300,min_height=300,max_width=6000,max_height=6000'],
            'remove_image' => ['nullable', 'boolean'],
            'image_alt' => ['nullable', 'string', 'max:255'],
            'gallery' => ['nullable', 'array', 'max:'.self::MAX_GALLERY],
            'gallery.*' => [File::image()->types(['jpg', 'jpeg', 'png', 'webp'])->max(4 * 1024), 'dimensions:min_width=300,min_height=300,max_width=6000,max_height=6000'],
            'remove_gallery' => ['nullable', 'array'],
            'remove_gallery.*' => ['integer'],
            'warranty_info' => ['nullable', 'string', 'max:3000'],
            'default_warranty_months' => ['required', 'integer', 'min:1', 'max:120'],
            'status' => ['required', Rule::enum(ProductStatus::class)],
            'is_featured' => ['boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'meta_title' => ['nullable', 'string', 'max:255'],
            'meta_description' => ['nullable', 'string', 'max:320'],
            'specs' => ['nullable', 'array', 'max:60'],
            'specs.*.label' => ['nullable', 'string', 'max:100', 'required_with:specs.*.value'],
            'specs.*.value' => ['nullable', 'string', 'max:500', 'required_with:specs.*.label'],
            'specs.*.is_highlight' => ['nullable', 'boolean'],
        ];
    }

    /** The total number of gallery photos after this save may not exceed MAX_GALLERY. */
    public function after(): array
    {
        return [function (Validator $validator) {
            $product = $this->route('product');
            $existing = $product ? $product->images()->whereKeyNot((array) $this->input('remove_gallery', []))->count() : 0;
            if ($existing + count((array) $this->file('gallery', [])) > self::MAX_GALLERY) {
                $validator->errors()->add('gallery', 'A product can have at most '.self::MAX_GALLERY.' additional photos.');
            }
        }];
    }

    public function attributes(): array
    {
        return [
            'category_id' => 'category',
            'specs.*.label' => 'specification name',
            'specs.*.value' => 'specification value',
            'features.*' => 'feature',
            'gallery.*' => 'gallery photo',
        ];
    }

    public function messages(): array
    {
        return [
            'model_number.unique' => 'This model number is already used by another product.',
            'model_number.regex' => 'Model number may only contain letters, numbers, spaces, dashes, slashes and dots.',
            'gallery.*.dimensions' => 'Each gallery photo must be between 300×300 and 6000×6000 pixels.',
            'image.dimensions' => 'The image must be between 300×300 and 6000×6000 pixels.',
        ];
    }
}
