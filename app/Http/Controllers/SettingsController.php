<?php

namespace App\Http\Controllers;

use App\Models\Setting;
use App\Services\WhatsAppCloudService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SettingsController extends Controller
{
    public function index(): View
    {
        $settings = [
            'phone_number_id' => Setting::getValue('phone_number_id', ''),
            'waba_id' => Setting::getValue('waba_id', ''),
            'access_token' => Setting::getValue('access_token', ''),
            'app_secret' => Setting::getValue('app_secret', ''),
            'verify_token' => Setting::getValue('verify_token', 'ncdlabs_wa_verify_2026'),
            'business_about' => Setting::getValue('business_about', ''),
            'business_description' => Setting::getValue('business_description', ''),
            'business_address' => Setting::getValue('business_address', ''),
            'business_email' => Setting::getValue('business_email', ''),
            'business_website' => Setting::getValue('business_website', ''),
        ];

        $webhookUrl = url('/webhook/whatsapp');

        return view('settings.index', compact('settings', 'webhookUrl'));
    }

    public function update(Request $request, WhatsAppCloudService $wa): RedirectResponse
    {
        $fields = [
            'phone_number_id', 'waba_id', 'verify_token',
            'business_about', 'business_description', 'business_address', 'business_email', 'business_website',
        ];
        foreach ($fields as $f) {
            if ($request->has($f)) {
                Setting::setValue($f, trim((string) $request->input($f, '')));
            }
        }
        if ($request->filled('access_token')) {
            Setting::setValue('access_token', trim((string) $request->input('access_token')));
        }
        if ($request->filled('app_secret')) {
            Setting::setValue('app_secret', trim((string) $request->input('app_secret')));
        }

        if ($request->boolean('push_profile_to_meta') && $wa->isConfigured()) {
            $res = $wa->updateBusinessProfile($request->all());
            if (! $res['ok']) {
                return back()->with('error', 'Saved locally, but Meta profile update failed: ' . ($res['error'] ?? 'Unknown error'));
            }
        }

        return back()->with('success', 'Settings saved successfully.');
    }

    public function syncProfile(WhatsAppCloudService $wa): RedirectResponse
    {
        $res = $wa->getBusinessProfile();
        if (! $res['ok']) {
            return back()->with('error', 'Profile sync failed: ' . ($res['error'] ?? 'Unknown error'));
        }

        $p = $res['profile'];
        Setting::setValue('business_about', $p['about'] ?? '');
        Setting::setValue('business_description', $p['description'] ?? '');
        Setting::setValue('business_address', $p['address'] ?? '');
        Setting::setValue('business_email', $p['email'] ?? '');
        Setting::setValue('business_website', $p['websites'][0] ?? '');

        return back()->with('success', 'Business profile synced from Meta.');
    }

    public function testConnection(WhatsAppCloudService $wa): JsonResponse
    {
        $res = $wa->testConnection();
        return response()->json($res, $res['ok'] ? 200 : 422);
    }
}
