<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\SiteSetting;
use App\Models\Story;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Support\Uploads;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function edit(): View
    {
        return view('admin.settings', [
            'settings' => SiteSetting::current(),
            'stories' => Story::published()->with('author:id,name')->orderByDesc('is_featured')->orderByDesc('views_count')->get(['id', 'title', 'user_id', 'is_featured', 'views_count']),
        ]);
    }

    public function update(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'site_name' => ['required', 'string', 'max:60'],
            'tagline' => ['nullable', 'string', 'max:160'],
            'footer_text' => ['nullable', 'string', 'max:300'],
            'contact_email' => ['nullable', 'email', 'max:255'],
            'social_facebook' => ['nullable', 'url:http,https', 'max:255'],
            'social_instagram' => ['nullable', 'url:http,https', 'max:255'],
            'social_x' => ['nullable', 'url:http,https', 'max:255'],
            'social_youtube' => ['nullable', 'url:http,https', 'max:255'],
            'hero_headline' => ['nullable', 'string', 'max:160'],
            'hero_subheadline' => ['nullable', 'string', 'max:300'],
            'maintenance_mode' => ['nullable', 'boolean'],
            // Paths returned by POST /api/upload-image (folder=site)
            'logo_upload' => ['nullable', 'string', 'regex:~^uploads/site/[0-9]+_[0-9]+_[a-z0-9]{8}\.(jpg|png|webp|gif|ico)$~'],
            'favicon_upload' => ['nullable', 'string', 'regex:~^uploads/site/[0-9]+_[0-9]+_[a-z0-9]{8}\.(jpg|png|webp|gif|ico)$~'],
            'remove_logo' => ['nullable', 'boolean'],
            'remove_favicon' => ['nullable', 'boolean'],
            'featured' => ['nullable', 'array'],
            'featured.*' => ['integer', 'exists:stories,id'],
        ]);

        $current = SiteSetting::current();
        $values = collect($data)->only(array_keys(SiteSetting::DEFAULTS))->except(['logo_path', 'favicon_path'])->all();
        $values['maintenance_mode'] = $request->boolean('maintenance_mode') ? '1' : '0';

        foreach (['logo' => 'logo_path', 'favicon' => 'favicon_path'] as $field => $key) {
            $new = $data["{$field}_upload"] ?? null;
            if ($new && ! Uploads::exists($new)) {
                return back()->withInput()->withErrors([$field => 'The uploaded '.$field.' was not found. Please upload it again.']);
            }
            if (($new && $new !== $current->{$key}) || $request->boolean("remove_{$field}")) {
                Uploads::delete($current->{$key});
                $values[$key] = $new && ! $request->boolean("remove_{$field}") ? $new : null;
            }
        }

        SiteSetting::put($values);

        // Featured stories (home page spotlight + "Featured" row)
        $featured = collect($data['featured'] ?? [])->map(fn ($id) => (int) $id);
        Story::where('is_featured', true)->whereNotIn('id', $featured)->update(['is_featured' => false]);
        Story::published()->whereIn('id', $featured)->update(['is_featured' => true]);

        return back()->with('success', 'Site settings saved. Changes are live on the public site.');
    }

    public function password(Request $request): RedirectResponse
    {
        $data = $request->validateWithBag('password', [
            'current_password' => ['required', 'string'],
            'password' => ['required', 'confirmed', Password::min(8)],
        ]);

        $admin = Auth::guard('admin')->user();
        if (! Hash::check($data['current_password'], $admin->password)) {
            return back()->withErrors(['current_password' => 'The current password is not correct.'], 'password');
        }

        $admin->forceFill(['password' => $data['password']])->save();

        return back()->with('success', 'Admin password changed.');
    }
}
