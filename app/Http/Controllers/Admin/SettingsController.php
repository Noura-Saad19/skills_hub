<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Setting;
use App\Services\BrandUpload;
use App\Support\Site;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Validator;

/**
 * The site's settings: what it is called, its two marks, its colour and the
 * contact details its footer and contact page print.
 *
 * All of it is one row in the settings table, but the page is two forms, one per
 * section, and each form saves only its own fields. A section names itself in the
 * request, so a save that carries the contact details cannot validate, fill or
 * clear the site's name, its colour or its two uploaded marks, and the browser
 * never re-sends a file an admin chose in the other section. The trade is one
 * row read twice: each save keeps whatever its own fields did not carry, so a
 * contact save cannot blank the logo, and a removed mark is removed after the row
 * has stopped pointing at it.
 */
class SettingsController extends Controller
{
    /** The site's own half: name, colour and the two marks. */
    public const SECTION_IDENTITY = 'identity';

    /** The footer's half: the inbox a visitor writes to, the phone and the links. */
    public const SECTION_CONTACT = 'contact';

    /** The sections the page is made of, in the order it shows them. */
    public const SECTIONS = [self::SECTION_IDENTITY, self::SECTION_CONTACT];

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
        // the form says which section it is. Anything else is not a save this
        // page knows how to make, so it is refused rather than guessed at.
        $section = (string) $request->input('section');

        abort_unless(in_array($section, self::SECTIONS, true), 404);

        $settings = Setting::first() ?: new Setting();

        $validator = Validator::make($request->all(), $this->rules($section), $this->messages());

        if ($validator->fails()) {
            return $this->backToPage()
                ->withErrors($validator)
                ->withInput()
                ->with('settings_error_section', $section);
        }

        $data = $validator->validated();

        if ($section === self::SECTION_IDENTITY) {
            $this->saveIdentity($request, $settings, $data);
        } else {
            $this->saveContact($settings, $data);
        }

        $settings->save();

        Site::flush();

        return $this->backToPage()
            ->with('settings_saved_section', $section)
            ->with('settings_saved_message', __('admin.settingsSaved'.ucfirst($section)));
    }

    /**
     * What one section's form may carry.
     *
     * The rules are the section's alone, which is what keeps a bad address in the
     * contact details from standing in the way of a site name, and the other way
     * round.
     */
    private function rules(string $section): array
    {
        if ($section === self::SECTION_IDENTITY) {
            return [
                'name' => 'required|string|max:100',
                'primary_color' => ['required', 'string', 'regex:/^#[0-9a-fA-F]{6}$/'],
                'logo' => 'nullable|file|mimes:png,jpg,jpeg,webp,svg|max:1024',
                'favicon' => 'nullable|file|mimes:png,jpg,jpeg,ico,svg|max:512',
            ];
        }

        return [
            'email' => 'nullable|email|max:255',
            'phone' => 'nullable|string|max:30',
            'facebook' => 'nullable|url|max:255',
            'twitter' => 'nullable|url|max:255',
            'instagram' => 'nullable|url|max:255',
            'youtube' => 'nullable|url|max:255',
            'linkedin' => 'nullable|url|max:255',
        ];
    }

    private function messages(): array
    {
        return [
            'primary_color.regex' => __('admin.colorFormat'),
        ];
    }

    /** The site's name, its colour and its two marks, and nothing else. */
    private function saveIdentity(Request $request, Setting $settings, array $data): void
    {
        $settings->fill([
            'name' => trim($data['name']),
            'primary_color' => strtoupper($data['primary_color']),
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
    }

    /** The contact details, and nothing else: no name, no colour, no upload. */
    private function saveContact(Setting $settings, array $data): void
    {
        $settings->fill([
            'email' => (string) ($data['email'] ?? $settings->email),
            'phone' => (string) ($data['phone'] ?? $settings->phone),
            'facebook' => $data['facebook'] ?? null,
            'twitter' => $data['twitter'] ?? null,
            'instagram' => $data['instagram'] ?? null,
            'youtube' => $data['youtube'] ?? null,
            'linkedin' => $data['linkedin'] ?? null,
        ]);
    }

    /**
     * Back to the page the forms are on.
     *
     * The page is one address whatever happened, so a save without JavaScript
     * lands on the same page it came from with the section's message on it, and
     * a save with JavaScript does too.
     */
    private function backToPage()
    {
        return redirect(url('dashboard/settings'));
    }
}
