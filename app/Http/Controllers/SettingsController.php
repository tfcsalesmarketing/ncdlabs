<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\WhatsAppCloudService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        $keys = [
            'waba_id',
            'phone_number_id',
            'access_token',
            'verify_token',
            'app_secret',
            'business_name',
            'business_about',
            'business_address',
            'business_email',
            'business_website',
        ];

        $settings = [];
        foreach ($keys as $k) {
            $settings[$k] = Setting::getValue($k, '');
        }
        if ($settings['verify_token'] === '') {
            $settings['verify_token'] = 'ncdlabs_wa_verify_2026';
            Setting::setValue('verify_token', $settings['verify_token']);
        }

        return view('settings.index', compact('settings'));
    }

    public function update(Request $request, WhatsAppCloudService $wa): RedirectResponse
    {
        $keys = [
            'waba_id',
            'phone_number_id',
            'access_token',
            'verify_token',
            'app_secret',
            'business_name',
            'business_about',
            'business_address',
            'business_email',
            'business_website',
        ];

        foreach ($keys as $k) {
            if ($request->has($k)) {
                Setting::setValue($k, trim((string) $request->input($k)));
            }
        }

        if ($request->boolean('sync_profile_to_meta')) {
            $res = $wa->updateBusinessProfile($request->only([
                'business_about',
                'business_address',
                'business_email',
                'business_website',
            ]));
            if (! $res['ok']) {
                return back()->with('error', 'Settings saved locally, but Meta profile sync failed: ' . ($res['error'] ?? ''));
            }
        }

        return back()->with('success', 'WhatsApp CRM settings saved.');
    }

    public function syncProfile(WhatsAppCloudService $wa): RedirectResponse
    {
        $res = $wa->getBusinessProfile();
        if (! $res['ok']) {
            return back()->with('error', 'Failed to sync profile from Meta: ' . ($res['error'] ?? ''));
        }

        $p = $res['profile'];
        Setting::setValue('business_about', $p['about'] ?? '');
        Setting::setValue('business_address', $p['address'] ?? '');
        Setting::setValue('business_email', $p['email'] ?? '');
        Setting::setValue('business_website', $p['websites'][0] ?? '');

        return back()->with('success', 'Business Profile synced from Meta.');
    }
}
