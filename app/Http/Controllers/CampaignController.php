<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\WhatsAppCampaign;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppTemplate;
use App\Services\WhatsAppCloudService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CampaignController extends Controller
{
    public function index(): View
    {
        $campaigns = WhatsAppCampaign::orderByDesc('id')->get();
        $templates = WhatsAppTemplate::where('status', 'APPROVED')->orderBy('name')->get();
        $optedInCount = Contact::where('opted_in', true)->count();

        return view('campaigns.index', compact('campaigns', 'templates', 'optedInCount'));
    }

    public function store(Request $request, WhatsAppCloudService $wa): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'template_name' => 'required|string|max:150',
            'language' => 'nullable|string|max:20',
        ]);

        $lang = $validated['language'] ?? 'en';
        $contacts = Contact::where('opted_in', true)->get();

        $sent = 0;
        $failed = 0;

        foreach ($contacts as $contact) {
            $res = $wa->sendTemplate($contact->phone, $validated['template_name'], $lang);
            WhatsAppMessage::create([
                'contact_id' => $contact->id,
                'wa_message_id' => $res['wa_message_id'] ?? null,
                'direction' => 'outbound',
                'type' => 'template',
                'body' => '[Campaign: ' . $validated['name'] . ' | Template: ' . $validated['template_name'] . ']',
                'template_name' => $validated['template_name'],
                'status' => $res['ok'] ? 'sent' : 'failed',
                'error_message' => $res['error'] ?? null,
            ]);
            if ($res['ok']) {
                $sent++;
            } else {
                $failed++;
            }
            $contact->update(['last_message_at' => now()]);
        }

        WhatsAppCampaign::create([
            'name' => $validated['name'],
            'template_name' => $validated['template_name'],
            'language' => $lang,
            'total_recipients' => $contacts->count(),
            'sent_count' => $sent,
            'failed_count' => $failed,
            'status' => 'completed',
        ]);

        return back()->with('success', "Campaign sent: {$sent} delivered, {$failed} failed.");
    }
}
