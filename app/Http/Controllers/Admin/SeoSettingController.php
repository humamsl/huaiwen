<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SeoSettingRequest;
use App\Models\ActivityLog;
use App\Services\ImageService;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;
use RuntimeException;

class SeoSettingController extends Controller
{
    public function __construct(protected SettingService $settings, protected ImageService $images) {}

    public function edit(): View
    {
        return view('admin.settings.seo', ['values' => $this->settings->all()]);
    }

    public function update(SeoSettingRequest $request): RedirectResponse
    {
        $data = collect($request->validated())->except(['seo_og_image', 'remove_og_image'])
            ->map(fn ($v) => $v === null ? '' : $v)->all();

        try {
            if ($request->hasFile('seo_og_image')) {
                $data['seo_og_image'] = $this->images->storeBrandImage($request->file('seo_og_image'), 'og-image', 1200);
                $this->images->delete($this->settings->get('seo_og_image'));
            } elseif ($request->boolean('remove_og_image')) {
                $this->images->delete($this->settings->get('seo_og_image'));
                $data['seo_og_image'] = null;
            }
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['seo_og_image' => $e->getMessage()]);
        }

        $this->settings->set($data);
        Cache::forget('sitemap.xml');
        ActivityLog::record('settings', 'Updated SEO settings', properties: ['keys' => array_keys($data)]);

        return back()->with('success', 'SEO settings saved.');
    }
}
