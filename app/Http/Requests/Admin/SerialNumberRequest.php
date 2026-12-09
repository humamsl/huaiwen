<?php

namespace App\Http\Requests\Admin;

use App\Models\SerialNumber;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SerialNumberRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('serials.manage');
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['serial_number' => SerialNumber::normalize($this->input('serial_number'))]);
    }

    public function rules(): array
    {
        return [
            'serial_number' => [
                'required', 'string', 'min:4', 'max:64', 'regex:/^[A-Z0-9\-_\/.]+$/',
                Rule::unique('serial_numbers', 'serial_number')->ignore($this->route('serialNumber')?->id),
            ],
            'product_id' => ['required', 'integer', Rule::exists('products', 'id')],
            'warranty_start_date' => ['required', 'date_format:Y-m-d', 'after:2000-01-01', 'before:2100-01-01'],
            'warranty_duration_months' => ['required', 'integer', 'min:1', 'max:120'],
            'coverage' => ['nullable', 'string', 'max:150'],
            'customer_name' => ['nullable', 'string', 'max:150'],
            'purchase_date' => ['nullable', 'date_format:Y-m-d', 'before_or_equal:today'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return ['product_id' => 'product', 'warranty_duration_months' => 'warranty duration'];
    }

    public function messages(): array
    {
        return [
            'serial_number.unique' => 'This serial number is already registered. Each serial number can only be linked to one unit.',
            'serial_number.regex' => 'Serial number may only contain letters, numbers, dashes, underscores, slashes and dots.',
        ];
    }
}
