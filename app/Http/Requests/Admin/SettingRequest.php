<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rules\File;

class SettingRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()->can('settings.manage');
    }

    public function rules(): array
    {
        $url = ['nullable', 'url:https,http', 'max:255'];

        return [
            'company_name' => ['required', 'string', 'max:120'],
            'company_tagline' => ['nullable', 'string', 'max:160'],
            'site_description' => ['nullable', 'string', 'max:500'],
            'hero_headline' => ['nullable', 'string', 'max:120'],
            'hero_description' => ['nullable', 'string', 'max:300'],
            'about_text' => ['nullable', 'string', 'max:5000'],
            'vision' => ['nullable', 'string', 'max:1000'],
            'mission' => ['nullable', 'string', 'max:2000'],
            'company_email' => ['nullable', 'email', 'max:190'],
            'support_email' => ['nullable', 'email', 'max:190'],
            'company_phone' => ['nullable', 'string', 'max:40', 'regex:/^[0-9+\-\s()]+$/'],
            'whatsapp' => ['nullable', 'string', 'max:30', 'regex:/^[0-9+\-\s]+$/'],
            'address' => ['nullable', 'string', 'max:500'],
            'business_hours' => ['nullable', 'string', 'max:160'],
            'social_facebook' => $url,
            'social_instagram' => $url,
            'social_linkedin' => $url,
            'social_youtube' => $url,
            'social_x' => $url,
            'logo' => ['nullable', File::image()->types(['png', 'webp', 'jpg', 'jpeg'])->max(2048)],
            'favicon' => ['nullable', File::image()->types(['png', 'webp', 'jpg', 'jpeg'])->max(1024), 'dimensions:min_width=32,min_height=32'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_favicon' => ['nullable', 'boolean'],
        ];
    }
}
