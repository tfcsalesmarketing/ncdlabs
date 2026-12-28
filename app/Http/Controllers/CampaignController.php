<?php

namespace App\Http\Controllers;

use App\Models\CampaignRecipient;
use App\Models\Contact;
use App\Models\ContactTag;
use App\Models\WhatsAppCampaign;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppTemplate;
use App\Services\WhatsAppCloudService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class CampaignController extends Controller
{
    public function index(): View
    {
        $campaigns = WhatsAppCampaign::with('creator')->orderByDesc('id')->get();
        $templates = WhatsAppTemplate::where('status', 'APPROVED')->orderBy('name')->get();
        $tags = ContactTag::orderBy('name')->get();
        $optedInCount = Contact::where('opted_in', true)->count();

        return view('campaigns.index', compact('campaigns', 'templates', 'tags', 'optedInCount'));
    }

    public function store(Request $request, WhatsAppCloudService $wa): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'template_name' => 'required|string|max:150',
            'language' => 'nullable|string|max:20',
            'target_type' => 'required|in:all,tags',
            'target_tags' => 'nullable|string|max:500',
            'header_media_url' => 'nullable|url|max:500',
            'param_1' => 'nullable|string|max:200',
            'param_2' => 'nullable|string|max:200',
            'param_3' => 'nullable|string|max:200',
        ]);

        $lang = $validated['language'] ?? 'en';
        $query = Contact::where('opted_in', true);

        if ($validated['target_type'] === 'tags' && ! empty($validated['target_tags'])) {
            $wanted = array_values(array_filter(array_map('trim', explode(',', $validated['target_tags']))));
            if ($wanted !== []) {
                $query->where(function ($sub) use ($wanted) {
                    foreach ($wanted as $t) {
                        $sub->orWhere('tags', 'like', "%{$t}%");
                    }
                });
            }
        }

        $contacts = $query->get();
        $rawParams = array_values(array_filter([
            $validated['param_1'] ?? null,
            $validated['param_2'] ?? null,
            $validated['param_3'] ?? null,
        ], fn ($v) => $v !== null && trim((string) $v) !== ''));

        $campaign = WhatsAppCampaign::create([
            'name' => $validated['name'],
            'template_name' => $validated['template_name'],
            'language' => $lang,
            'target_type' => $validated['target_type'],
            'target_tags' => $validated['target_tags'] ?? null,
            'parameters_json' => $rawParams,
            'header_media_url' => $validated['header_media_url'] ?? null,
            'total_recipients' => $contacts->count(),
            'status' => 'sending',
            'created_by' => auth()->id(),
        ]);

        $sent = 0;
        $failed = 0;

        foreach ($contacts as $contact) {
            $resolvedParams = array_map(fn ($tpl) => str_replace(
                ['{name}', '{phone}', '{email}'],
                [$contact->name ?: 'Customer', $contact->phone, $contact->email ?: ''],
                (string) $tpl
            ), $rawParams);

            $components = $wa->buildTemplateComponents($resolvedParams, $campaign->header_media_url);
            $res = $wa->sendTemplate($contact->phone, $campaign->template_name, $lang, $components);

            CampaignRecipient::create([
                'campaign_id' => $campaign->id,
                'contact_id' => $contact->id,
                'phone' => $contact->phone,
                'name' => $contact->name,
                'wa_message_id' => $res['wa_message_id'] ?? null,
                'status' => $res['ok'] ? 'sent' : 'failed',
                'error_message' => $res['error'] ?? null,
                'sent_at' => $res['ok'] ? now() : null,
            ]);

            WhatsAppMessage::create([
                'contact_id' => $contact->id,
                'sent_by' => auth()->id(),
                'campaign_id' => $campaign->id,
                'wa_message_id' => $res['wa_message_id'] ?? null,
                'direction' => 'outbound',
                'type' => 'template',
                'body' => '[Campaign: ' . $campaign->name . ' | Template: ' . $campaign->template_name . ']',
                'template_name' => $campaign->template_name,
                'status' => $res['ok'] ? 'sent' : 'failed',
                'error_message' => $res['error'] ?? null,
            ]);

            if ($res['ok']) {
                $sent++;
            } else {
                $failed++;
            }
            $contact->update([
                'last_message_at' => now(),
                'last_message_preview' => '[Campaign] ' . $campaign->name,
            ]);
        }

        $campaign->update([
            'sent_count' => $sent,
            'failed_count' => $failed,
            'status' => 'completed',
            'completed_at' => now(),
        ]);

        return redirect()
            ->route('campaigns.show', $campaign)
            ->with('success', "Campaign sent to {$contacts->count()} recipient(s): {$sent} sent, {$failed} failed.");
    }

    public function show(WhatsAppCampaign $campaign, Request $request): View
    {
        $status = (string) $request->query('status', '');
        $q = trim((string) $request->query('q', ''));

        $recQuery = $campaign->recipients()->orderBy('id');
        if (in_array($status, ['sent', 'delivered', 'read', 'replied', 'failed'], true)) {
            $recQuery->where('status', $status);
        }
        if ($q !== '') {
            $recQuery->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%");
            });
        }

        $recipients = $recQuery->paginate(50)->withQueryString();

        return view('campaigns.show', compact('campaign', 'recipients', 'status', 'q'));
    }

    public function retryFailed(WhatsAppCampaign $campaign, WhatsAppCloudService $wa): RedirectResponse
    {
        $failed = $campaign->recipients()->where('status', 'failed')->with('contact')->get();
        $retried = 0;

        foreach ($failed as $rec) {
            $rawParams = (array) ($campaign->parameters_json ?? []);
            $resolved = array_map(fn ($tpl) => str_replace(
                ['{name}', '{phone}', '{email}'],
                [$rec->name ?: 'Customer', $rec->phone, $rec->contact?->email ?: ''],
                (string) $tpl
            ), $rawParams);

            $components = $wa->buildTemplateComponents($resolved, $campaign->header_media_url);
            $res = $wa->sendTemplate($rec->phone, $campaign->template_name, $campaign->language, $components);

            if ($res['ok']) {
                $rec->update([
                    'wa_message_id' => $res['wa_message_id'] ?? null,
                    'status' => 'sent',
                    'error_message' => null,
                    'sent_at' => now(),
                ]);
                $retried++;
            } else {
                $rec->update(['error_message' => $res['error'] ?? 'Retry failed']);
            }
        }

        $campaign->update([
            'sent_count' => $campaign->recipients()->whereIn('status', ['sent', 'delivered', 'read', 'replied'])->count(),
            'failed_count' => $campaign->recipients()->where('status', 'failed')->count(),
        ]);

        return back()->with('success', "Retried {$failed->count()} failed message(s): {$retried} succeeded.");
    }

    public function exportCsv(WhatsAppCampaign $campaign): StreamedResponse
    {
        $rows = $campaign->recipients()->orderBy('id')->get();
        return response()->streamDownload(function () use ($rows) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['Name', 'Phone', 'Status', 'Error', 'Sent At', 'Delivered At', 'Read At', 'Replied At']);
            foreach ($rows as $r) {
                fputcsv($out, [$r->name, $r->phone, $r->status, $r->error_message, $r->sent_at, $r->delivered_at, $r->read_at, $r->replied_at]);
            }
            fclose($out);
        }, 'campaign_' . $campaign->id . '_report.csv', ['Content-Type' => 'text/csv']);
    }
}
