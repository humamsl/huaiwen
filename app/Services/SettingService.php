<?php

namespace App\Services;

use App\Models\Setting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Cached key/value website settings managed from Admin → Website Settings.
 */
class SettingService
{
    public const CACHE_KEY = 'huaiwen.settings';

    /** key => [group, default] */
    public const DEFAULTS = [
        // General
        'company_name' => ['general', 'Huaiwen PC'],
        'company_tagline' => ['general', 'Powering Your Digital Future'],
        'site_description' => ['general', 'Huaiwen PC designs and delivers desktop computers and all-in-one PCs built for performance, reliability, and productivity.'],
        'hero_headline' => ['general', 'Powering Your Digital Future'],
        'hero_description' => ['general', 'Discover innovative computing solutions with Huaiwen PC. Designed for performance, reliability, and productivity.'],
        'about_text' => ['general', 'Huaiwen PC is a computer technology company focused on designing dependable desktop and all-in-one computers for businesses, education, and professionals. Every system is engineered with carefully selected components, validated for stability, and backed by transparent warranty coverage that customers can verify online at any time.'],
        'vision' => ['general', 'To be a trusted computing brand that empowers people and organisations to work smarter through reliable, well-designed technology.'],
        'mission' => ['general', "Deliver thoughtfully engineered computers with consistent quality.\nProvide clear specifications and transparent warranty information.\nSupport every customer with responsive, professional after-sales service."],
        'logo' => ['general', null],
        'favicon' => ['general', null],

        // Contact
        'company_email' => ['contact', 'info@huaiwenpc.com'],
        'support_email' => ['contact', 'support@huaiwenpc.com'],
        'company_phone' => ['contact', '+62 21 0000 0000'],
        'whatsapp' => ['contact', ''],
        'address' => ['contact', 'Jakarta, Indonesia'],
        'business_hours' => ['contact', 'Monday – Friday, 09:00 – 17:00 WIB'],

        // Social media
        'social_facebook' => ['social', ''],
        'social_instagram' => ['social', ''],
        'social_linkedin' => ['social', ''],
        'social_youtube' => ['social', ''],
        'social_x' => ['social', ''],

        // SEO
        'seo_default_title' => ['seo', 'Huaiwen PC | Professional Desktop & All-in-One Computer Solutions'],
        'seo_default_description' => ['seo', 'Explore Huaiwen PC products, discover desktop computers and all-in-one PCs, and verify your product specifications and warranty using your serial number.'],
        'seo_og_image' => ['seo', null],
        'google_site_verification' => ['seo', ''],
        'bing_site_verification' => ['seo', ''],
    ];

    protected ?array $values = null;

    public function all(): array
    {
        if ($this->values !== null) {
            return $this->values;
        }

        $stored = [];
        try {
            $stored = Cache::rememberForever(self::CACHE_KEY, function () {
                if (! Schema::hasTable('settings')) {
                    return [];
                }

                return Setting::query()->pluck('value', 'key')->all();
            });
        } catch (Throwable) {
            // Database unavailable (e.g. during install) – fall back to defaults.
        }

        $defaults = array_map(fn ($d) => $d[1], self::DEFAULTS);

        return $this->values = array_merge($defaults, array_filter($stored, fn ($v) => $v !== null));
    }

    public function get(string $key, mixed $default = null): mixed
    {
        $value = $this->all()[$key] ?? null;

        return ($value === null || $value === '') ? $default : $value;
    }

    public function set(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::updateOrCreate(
                ['key' => $key],
                ['value' => $value, 'group' => self::DEFAULTS[$key][0] ?? 'general'],
            );
        }
        $this->flush();
    }

    public function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
        $this->values = null;
    }

    public function assetUrl(string $key): ?string
    {
        $path = $this->get($key);

        return $path ? Storage::disk('public')->url($path) : null;
    }

    /** @return array<string, string> platform => url */
    public function socialLinks(): array
    {
        $links = [];
        foreach (['facebook', 'instagram', 'linkedin', 'youtube', 'x'] as $platform) {
            if ($url = $this->get('social_'.$platform)) {
                $links[$platform] = $url;
            }
        }

        return $links;
    }

    public function missionItems(): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r?\n/', (string) $this->get('mission')))));
    }

    public function whatsappUrl(?string $message = null): ?string
    {
        $number = preg_replace('/\D+/', '', (string) $this->get('whatsapp'));
        if ($number === '') {
            return null;
        }

        return 'https://wa.me/'.$number.($message ? '?text='.rawurlencode($message) : '');
    }
}
