<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SettingRequest;
use App\Models\ActivityLog;
use App\Services\ImageService;
use App\Services\SettingService;
use Illuminate\Http\RedirectResponse;
use Illuminate\View\View;
use RuntimeException;

class SettingController extends Controller
{
    public function __construct(protected SettingService $settings, protected ImageService $images) {}

    public function edit(): View
    {
        return view('admin.settings.edit', ['values' => $this->settings->all()]);
    }

    public function update(SettingRequest $request): RedirectResponse
    {
        $data = collect($request->validated())->except(['logo', 'favicon', 'remove_logo', 'remove_favicon'])
            ->map(fn ($v) => $v === null ? '' : $v)->all();

        try {
            if ($request->hasFile('logo')) {
                $data['logo'] = $this->images->storeBrandImage($request->file('logo'), 'logo', 800);
                $this->images->delete($this->settings->get('logo'));
            } elseif ($request->boolean('remove_logo')) {
                $this->images->delete($this->settings->get('logo'));
                $data['logo'] = null;
            }

            if ($request->hasFile('favicon')) {
                $data['favicon'] = $this->images->storeFavicon($request->file('favicon'));
                $this->images->delete($this->settings->get('favicon'));
            } elseif ($request->boolean('remove_favicon')) {
                $this->images->delete($this->settings->get('favicon'));
                $data['favicon'] = null;
            }
        } catch (RuntimeException $e) {
            return back()->withInput()->withErrors(['logo' => $e->getMessage()]);
        }

        $this->settings->set($data);
        ActivityLog::record('settings', 'Updated website settings', properties: ['keys' => array_keys($data)]);

        return back()->with('success', 'Website settings saved.');
    }
}
