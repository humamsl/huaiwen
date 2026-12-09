<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class SeoSettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('settings.manage');
    }

    protected function prepareForValidation(): void
    {
        // Accept either the bare token or the full <meta ...content="TOKEN"> tag.
        foreach (['google_site_verification', 'bing_site_verification'] as $key) {
            $value = trim((string) $this->input($key));
            if (preg_match('/content=["\']([^"\']+)["\']/i', $value, $m)) {
                $value = $m[1];
            }
            $this->merge([$key => $value]);
        }
    }

    public function rules(): array
    {
        return [
            'seo_default_title' => ['required', 'string', 'max:70'],
            'seo_default_description' => ['required', 'string', 'max:170'],
            'google_site_verification' => ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'bing_site_verification' => ['nullable', 'string', 'max:120', 'regex:/^[A-Za-z0-9_\-]+$/'],
            'seo_og_image' => ['nullable', File::image()->types(['png', 'jpg', 'jpeg', 'webp'])->max(4096), 'dimensions:min_width=600,min_height=315'],
            'remove_og_image' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'google_site_verification.regex' => 'Paste only the verification code (the value of the content="…" attribute).',
            'bing_site_verification.regex' => 'Paste only the verification code (the value of the content="…" attribute).',
        ];
    }
}
