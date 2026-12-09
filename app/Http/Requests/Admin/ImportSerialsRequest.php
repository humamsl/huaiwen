<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class ImportSerialsRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('data.import');
    }

    public function rules(): array
    {
        return [
            'file' => ['required', 'file', 'max:10240', 'mimes:xlsx,csv,txt', 'extensions:xlsx,csv'],
            'update_existing' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'file.mimes' => 'Please upload an Excel (.xlsx) or CSV (.csv) file.',
            'file.extensions' => 'Please upload an Excel (.xlsx) or CSV (.csv) file.',
        ];
    }
}
