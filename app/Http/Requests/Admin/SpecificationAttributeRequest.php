<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SpecificationAttributeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('specifications.manage');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['is_default' => $this->boolean('is_default'), 'name' => trim((string) $this->input('name'))]);
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('specification_attributes', 'name')->ignore($this->route('specification')?->id)],
            'group' => ['nullable', 'string', 'max:60'],
            'placeholder' => ['nullable', 'string', 'max:255'],
            'sort_order' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'is_default' => ['boolean'],
        ];
    }
}
