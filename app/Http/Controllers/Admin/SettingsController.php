<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\BrandUpload;
use App\Support\Site;
use Illuminate\Http\Request;

/**
 * The site's settings: what it is called, its two marks, its colour and the
 * contact details its footer and contact page print.
 *
 * All of it is one row in the settings table. Saving keeps whatever the form did
 * not carry, so a save that only changes the colour cannot blank the logo, and a
 * removed mark is removed after the row has stopped pointing at it.
 */
class SettingsController extends Controller
{
    public function edit()
    {
        return view('admin.settings.index', [
            'settings' => Setting::first() ?: new Setting(),
            'siteName' => Site::name(),
            'siteColor' => Site::color(),
            'logoUrl' => Site::logoUrl(),
            'faviconUrl' => Site::faviconUrl(),
        ]);
    }

    public function update(Request $request)
    {
        $data = $request->validate([
            'name' => 'required|string|max:100',
            'primary_color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:30',
            'facebook' => 'nullable|url|max:255',
            'twitter' => 'nullable|url|max:255',
            'instagram' => 'nullable|url|max:255',
            'youtube' => 'nullable|url|max:255',
            'linkedin' => 'nullable|url|max:255',
            'logo' => 'nullable|file|mimes:png,jpg,jpeg,webp,svg|max:1024',
            'favicon' => 'nullable|file|mimes:png,jpg,jpeg,ico,svg|max:512',
        ], [
            'primary_color.regex' => __('admin.colorFormat'),
        ]);

        $settings = Setting::first() ?: new Setting();

        $settings->fill([
            'name' => trim($data['name']),
            'primary_color' => strtoupper($data['primary_color']),
            'email' => (string) ($data['email'] ?? $settings->email),
            'phone' => (string) ($data['phone'] ?? $settings->phone),
            'facebook' => $data['facebook'] ?? null,
            'twitter' => $data['twitter'] ?? null,
            'instagram' => $data['instagram'] ?? null,
            'youtube' => $data['youtube'] ?? null,
            'linkedin' => $data['linkedin'] ?? null,
        ]);

        foreach (['logo', 'favicon'] as $field) {
            // the box wins over nothing and loses to a new file, the same rule
            // the course and trainer photos use
            if (! $request->hasFile($field) && $request->boolean('remove_'.$field)) {
                BrandUpload::delete($settings->{$field});
                $settings->{$field} = null;

                continue;
            }

            if (! $request->hasFile($field)) {
                continue;
            }

            $previous = $settings->{$field};
            $settings->{$field} = BrandUpload::store($request->file($field), $field);

            // the old file goes only once the row has stopped pointing at it
            BrandUpload::delete($previous);
        }

        $settings->save();

        Site::flush();

        return redirect(url('dashboard/settings'))->with('success', __('admin.settingsSaved'));
    }
}
