<?php

namespace App\Http\Requests;

use App\Models\SerialNumber;
use Illuminate\Foundation\Http\FormRequest;

class WarrantyCheckRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['serial_number' => SerialNumber::normalize($this->input('serial_number'))]);
    }

    public function rules(): array
    {
        return [
            'serial_number' => ['required', 'string', 'min:4', 'max:64', 'regex:/^[A-Z0-9\-_\/.]+$/'],
        ];
    }

    public function messages(): array
    {
        return [
            'serial_number.required' => 'Please enter your product serial number.',
            'serial_number.min' => 'The serial number is too short. Please check the label on your device.',
            'serial_number.max' => 'The serial number is too long. Please check the label on your device.',
            'serial_number.regex' => 'The serial number may only contain letters, numbers and dashes.',
        ];
    }
}
