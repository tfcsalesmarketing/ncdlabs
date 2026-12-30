<?php

namespace App\Http\Controllers;

use App\Models\CampaignRecipient;
use App\Models\Contact;
use App\Models\ContactTag;
use App\Models\WhatsAppCampaign;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppTemplate;
use App\Services\WhatsAppCloudService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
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

        // Guard against rapid double-click / browser POST retry creating duplicate campaigns
        $recentDuplicate = WhatsAppCampaign::where('name', $validated['name'])
            ->where('template_name', $validated['template_name'])
            ->where('created_by', auth()->id())
            ->where('created_at', '>=', now()->subSeconds(60))
            ->latest('id')
            ->first();

        if ($recentDuplicate) {
            return redirect()
                ->route('campaigns.show', $recentDuplicate)
                ->with('success', 'Campaign already launched — prevented duplicate broadcast.');
        }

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

        // Strict deduplication by normalized phone number so every contact receives AT MOST 1 message
        $contacts = $query->orderBy('id')->get();
        $uniqueContacts = [];
        $seenPhones = [];
        $skippedDuplicates = 0;

        foreach ($contacts as $contact) {
            $normalizedPhone = $wa->normalizePhone((string) $contact->phone);
            if ($normalizedPhone === '' || strlen($normalizedPhone) < 10) {
                continue;
            }
            if (isset($seenPhones[$normalizedPhone])) {
                $skippedDuplicates++;
                continue;
            }
            $seenPhones[$normalizedPhone] = true;
            $uniqueContacts[] = [
                'contact_id' => $contact->id,
                'phone' => $normalizedPhone,
                'name' => $contact->name,
            ];
        }

        if ($uniqueContacts === []) {
            return back()->with('error', 'No valid opted-in contacts matched your audience filter.');
        }

        $rawParams = array_values(array_filter([
            $validated['param_1'] ?? null,
            $validated['param_2'] ?? null,
            $validated['param_3'] ?? null,
        ], fn ($v) => $v !== null && trim((string) $v) !== ''));

        $campaign = DB::transaction(function () use ($validated, $lang, $rawParams, $uniqueContacts) {
            $campaign = WhatsAppCampaign::create([
                'name' => $validated['name'],
                'template_name' => $validated['template_name'],
                'language' => $lang,
                'target_type' => $validated['target_type'],
                'target_tags' => $validated['target_tags'] ?? null,
                'parameters_json' => $rawParams,
                'header_media_url' => $validated['header_media_url'] ?? null,
                'total_recipients' => count($uniqueContacts),
                'sent_count' => 0,
                'failed_count' => 0,
                'status' => 'sending',
                'created_by' => auth()->id(),
            ]);

            $now = now();
            $rows = [];
            foreach ($uniqueContacts as $uc) {
                $rows[] = [
                    'campaign_id' => $campaign->id,
                    'contact_id' => $uc['contact_id'],
                    'phone' => $uc['phone'],
                    'name' => $uc['name'],
                    'status' => 'queued',
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
            }

            foreach (array_chunk($rows, 250) as $chunk) {
                CampaignRecipient::insert($chunk);
            }

            return $campaign;
        });

        $msg = 'Queued ' . count($uniqueContacts) . ' unique contact(s)';
        if ($skippedDuplicates > 0) {
            $msg .= " ({$skippedDuplicates} duplicate phone(s) skipped)";
        }
        $msg .= '. Sending each contact exactly once now...';

        return redirect()
            ->route('campaigns.show', $campaign)
            ->with('success', $msg);
    }

    /**
     * Atomically claims and sends up to 10 queued recipients once per phone.
     * Prevents loops, timeouts, and duplicate sends even under retries/multiple tabs.
     */
    public function sendBatch(WhatsAppCampaign $campaign, WhatsAppCloudService $wa): JsonResponse
    {
        if ($campaign->status === 'completed' || $campaign->status === 'cancelled') {
            return response()->json($this->campaignStatsPayload($campaign, true));
        }

        @set_time_limit(120);

        $queued = $campaign->recipients()
            ->where('status', 'queued')
            ->with('contact')
            ->orderBy('id')
            ->limit(10)
            ->get();

        if ($queued->isEmpty()) {
            $this->finalizeIfDone($campaign);
            return response()->json($this->campaignStatsPayload($campaign->fresh(), true));
        }

        $rawParams = (array) ($campaign->parameters_json ?? []);
        $lang = $campaign->language ?: 'en';

        foreach ($queued as $rec) {
            // Atomic claim: ONLY the single request that transitions queued -> processing sends this message
            $claimed = CampaignRecipient::where('id', $rec->id)
                ->where('status', 'queued')
                ->update(['status' => 'processing', 'updated_at' => now()]);

            if ($claimed !== 1) {
                continue;
            }

            // Extra safety: verify this normalized phone hasn't already been sent in this campaign
            $alreadySentSamePhone = CampaignRecipient::where('campaign_id', $campaign->id)
                ->where('phone', $rec->phone)
                ->where('id', '!=', $rec->id)
                ->whereIn('status', ['sent', 'delivered', 'read', 'replied'])
                ->exists();

            if ($alreadySentSamePhone) {
                $rec->update([
                    'status' => 'failed',
                    'error_message' => 'Skipped duplicate phone number in campaign.',
                ]);
                continue;
            }

            $resolvedParams = array_map(fn ($tpl) => str_replace(
                ['{name}', '{phone}', '{email}'],
                [$rec->name ?: 'Customer', $rec->phone, $rec->contact?->email ?: ''],
                (string) $tpl
            ), $rawParams);

            $components = $wa->buildTemplateComponents($resolvedParams, $campaign->header_media_url);
            $res = $wa->sendTemplate($rec->phone, $campaign->template_name, $lang, $components);

            $rec->update([
                'wa_message_id' => $res['wa_message_id'] ?? null,
                'status' => $res['ok'] ? 'sent' : 'failed',
                'error_message' => $res['error'] ?? null,
                'sent_at' => $res['ok'] ? now() : null,
            ]);

            if ($rec->contact_id) {
                WhatsAppMessage::create([
                    'contact_id' => $rec->contact_id,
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

                if ($rec->contact) {
                    $rec->contact->update([
                        'last_message_at' => now(),
                        'last_message_preview' => '[Campaign] ' . $campaign->name,
                    ]);
                }
            }
        }

        $this->syncCampaignCounts($campaign);
        $done = $this->finalizeIfDone($campaign);

        return response()->json($this->campaignStatsPayload($campaign->fresh(), $done));
    }

    public function stop(WhatsAppCampaign $campaign): RedirectResponse
    {
        $cancelled = $campaign->recipients()
            ->where('status', 'queued')
            ->update([
                'status' => 'failed',
                'error_message' => 'Cancelled before sending.',
                'updated_at' => now(),
            ]);

        $this->syncCampaignCounts($campaign);
        $campaign->update([
            'status' => 'cancelled',
            'completed_at' => now(),
        ]);

        return redirect()
            ->route('campaigns.show', $campaign)
            ->with('success', "Campaign stopped. {$cancelled} queued recipient(s) were cancelled and will not receive a message.");
    }

    public function show(WhatsAppCampaign $campaign, Request $request): View
    {
        $status = (string) $request->query('status', '');
        $q = trim((string) $request->query('q', ''));

        $recQuery = $campaign->recipients()->orderBy('id');
        if (in_array($status, ['queued', 'processing', 'sent', 'delivered', 'read', 'replied', 'failed'], true)) {
            $recQuery->where('status', $status);
        }
        if ($q !== '') {
            $recQuery->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%");
            });
        }

        $recipients = $recQuery->paginate(50)->withQueryString();
        $queuedCount = $campaign->recipients()->where('status', 'queued')->count();
        $processingCount = $campaign->recipients()->where('status', 'processing')->count();

        return view('campaigns.show', compact('campaign', 'recipients', 'status', 'q', 'queuedCount', 'processingCount'));
    }

    public function retryFailed(WhatsAppCampaign $campaign, WhatsAppCloudService $wa): RedirectResponse
    {
        $failed = $campaign->recipients()
            ->where('status', 'failed')
            ->where(function ($q) {
                $q->whereNull('error_message')
                    ->orWhere('error_message', 'not like', 'Skipped duplicate%');
            })
            ->with('contact')
            ->get();

        $retried = 0;

        foreach ($failed as $rec) {
            // Do not re-send if same phone already succeeded in this campaign
            $alreadySent = CampaignRecipient::where('campaign_id', $campaign->id)
                ->where('phone', $rec->phone)
                ->whereIn('status', ['sent', 'delivered', 'read', 'replied'])
                ->exists();

            if ($alreadySent) {
                $rec->update(['error_message' => 'Skipped duplicate phone number in campaign.']);
                continue;
            }

            $claimed = CampaignRecipient::where('id', $rec->id)
                ->where('status', 'failed')
                ->update(['status' => 'processing', 'updated_at' => now()]);

            if ($claimed !== 1) {
                continue;
            }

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
                $rec->update([
                    'status' => 'failed',
                    'error_message' => $res['error'] ?? 'Retry failed',
                ]);
            }
        }

        $this->syncCampaignCounts($campaign);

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

    protected function syncCampaignCounts(WhatsAppCampaign $campaign): void
    {
        $campaign->update([
            'sent_count' => $campaign->recipients()->whereIn('status', ['sent', 'delivered', 'read', 'replied'])->count(),
            'delivered_count' => $campaign->recipients()->whereIn('status', ['delivered', 'read', 'replied'])->count(),
            'read_count' => $campaign->recipients()->whereIn('status', ['read', 'replied'])->count(),
            'replied_count' => $campaign->recipients()->where('status', 'replied')->count(),
            'failed_count' => $campaign->recipients()->where('status', 'failed')->count(),
        ]);
    }

    protected function finalizeIfDone(WhatsAppCampaign $campaign): bool
    {
        $remaining = $campaign->recipients()->whereIn('status', ['queued', 'processing'])->count();
        if ($remaining === 0) {
            $this->syncCampaignCounts($campaign);
            $campaign->update([
                'status' => 'completed',
                'completed_at' => $campaign->completed_at ?? now(),
            ]);
            return true;
        }
        return false;
    }

    protected function campaignStatsPayload(WhatsAppCampaign $campaign, bool $done): array
    {
        $queued = $campaign->recipients()->where('status', 'queued')->count();
        $processing = $campaign->recipients()->where('status', 'processing')->count();
        $processed = $campaign->sent_count + $campaign->failed_count;
        $total = max(1, (int) $campaign->total_recipients);

        return [
            'done' => $done,
            'status' => $campaign->status,
            'total' => (int) $campaign->total_recipients,
            'queued' => $queued,
            'processing' => $processing,
            'sent' => (int) $campaign->sent_count,
            'delivered' => (int) $campaign->delivered_count,
            'read' => (int) $campaign->read_count,
            'replied' => (int) $campaign->replied_count,
            'failed' => (int) $campaign->failed_count,
            'percent' => min(100, (int) round(($processed / $total) * 100)),
        ];
    }
}
