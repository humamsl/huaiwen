<?php

use App\Services\SettingService;
use App\Support\Seo;

if (! function_exists('setting')) {
    function setting(string $key, mixed $default = null): mixed
    {
        return app(SettingService::class)->get($key, $default);
    }
}

if (! function_exists('settings')) {
    function settings(): SettingService
    {
        return app(SettingService::class);
    }
}

if (! function_exists('seo')) {
    function seo(): Seo
    {
        return app(Seo::class);
    }
}
