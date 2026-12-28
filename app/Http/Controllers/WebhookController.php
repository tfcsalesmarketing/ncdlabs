<?php

namespace App\Http\Controllers;

use App\Models\AutomationFlow;
use App\Models\CampaignRecipient;
use App\Models\ChatbotRule;
use App\Models\Contact;
use App\Models\Setting;
use App\Models\WebhookLog;
use App\Models\WhatsAppCampaign;
use App\Models\WhatsAppMessage;
use App\Services\WhatsAppCloudService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

class WebhookController extends Controller
{
    public function verify(Request $request): Response
    {
        $mode = $request->query('hub_mode') ?? $request->query('hub.mode');
        $token = $request->query('hub_verify_token') ?? $request->query('hub.verify_token');
        $challenge = $request->query('hub_challenge') ?? $request->query('hub.challenge');

        $expected = Setting::getValue('verify_token', 'ncdlabs_wa_verify_2026');

        WebhookLog::create([
            'event_type' => 'verify',
            'payload' => ['mode' => $mode, 'ok' => ($mode === 'subscribe' && $token === $expected)],
            'processed_ok' => ($mode === 'subscribe' && $token === $expected),
        ]);

        if ($mode === 'subscribe' && $token === $expected) {
            return response((string) $challenge, 200)->header('Content-Type', 'text/plain');
        }

        return response('Forbidden', 403);
    }

    public function handle(Request $request, WhatsAppCloudService $wa)
    {
        $rawBody = (string) $request->getContent();
        if (! $wa->verifySignature($rawBody, $request->header('X-Hub-Signature-256'))) {
            WebhookLog::create([
                'event_type' => 'error',
                'processed_ok' => false,
                'error_message' => 'Invalid X-Hub-Signature-256',
            ]);
            return response()->json(['status' => 'invalid signature'], 401);
        }

        $payload = $request->all();
        Log::info('NCD Labs WA Webhook', ['payload' => $payload]);

        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                $value = $change['value'] ?? [];

                $contactsMap = [];
                foreach ($value['contacts'] ?? [] as $c) {
                    $waId = $c['wa_id'] ?? '';
                    if ($waId !== '') {
                        $contactsMap[$waId] = $c['profile']['name'] ?? $waId;
                    }
                }

                // Inbound messages
                foreach ($value['messages'] ?? [] as $msg) {
                    $from = $msg['from'] ?? '';
                    if ($from === '') continue;

                    $contact = Contact::firstOrCreate(
                        ['phone' => $from],
                        ['name' => $contactsMap[$from] ?? $from, 'opted_in' => true, 'source' => 'whatsapp', 'conversation_status' => 'open']
                    );

                    $type = $msg['type'] ?? 'text';
                    $body = match ($type) {
                        'text' => $msg['text']['body'] ?? '',
                        'button' => $msg['button']['text'] ?? '[Button Reply]',
                        'interactive' => $msg['interactive']['button_reply']['title']
                            ?? $msg['interactive']['list_reply']['title']
                            ?? '[Interactive Reply]',
                        'image' => $msg['image']['caption'] ?? '[Image received]',
                        'document' => $msg['document']['filename'] ?? '[Document received]',
                        'video' => $msg['video']['caption'] ?? '[Video received]',
                        'audio' => '[Voice / Audio message]',
                        'location' => '📍 Location shared',
                        default => '[' . ucfirst($type) . ' message]',
                    };

                    $created = WhatsAppMessage::firstOrCreate(
                        ['wa_message_id' => $msg['id'] ?? null],
                        [
                            'contact_id' => $contact->id,
                            'direction' => 'inbound',
                            'type' => $type,
                            'body' => $body,
                            'status' => 'delivered',
                            'raw_payload' => $msg,
                        ]
                    );

                    WebhookLog::create([
                        'event_type' => 'inbound',
                        'phone' => $from,
                        'payload' => $msg,
                        'processed_ok' => true,
                    ]);

                    if ($created->wasRecentlyCreated) {
                        $contact->increment('unread_count');
                        $contact->update([
                            'last_message_at' => now(),
                            'last_inbound_at' => now(),
                            'last_message_preview' => Str::limit($body, 90),
                            'conversation_status' => 'open',
                        ]);

                        // Mark recent campaign reply if within 7 days
                        $recentRec = CampaignRecipient::where('contact_id', $contact->id)
                            ->whereIn('status', ['sent', 'delivered', 'read'])
                            ->where('created_at', '>=', now()->subDays(7))
                            ->latest('id')
                            ->first();
                        if ($recentRec) {
                            $recentRec->update(['status' => 'replied', 'replied_at' => now()]);
                            $this->recountCampaign($recentRec->campaign_id);
                        }

                        // Auto opt-out on STOP / UNSUBSCRIBE
                        $lower = strtolower(trim($body));
                        if (in_array($lower, ['stop', 'unsubscribe', 'opt out'], true)) {
                            $contact->update(['opted_in' => false]);
                            $this->sendAutoText($wa, $contact, 'You have been unsubscribed from promotional WhatsApp messages. Reply START anytime to opt back in.');
                            continue;
                        }
                        if ($lower === 'start' && ! $contact->opted_in) {
                            $contact->update(['opted_in' => true]);
                            $this->sendAutoText($wa, $contact, 'Welcome back! You are now opted in to receive updates from NCD Laboratories.');
                            continue;
                        }

                        $this->processAutoReply($contact, $body, $wa);
                    }
                }

                // Status updates
                foreach ($value['statuses'] ?? [] as $st) {
                    $waMsgId = $st['id'] ?? '';
                    $status = $st['status'] ?? '';
                    if ($waMsgId === '' || $status === '') continue;

                    $updates = [
                        'status' => $status,
                        'error_message' => $st['errors'][0]['message'] ?? null,
                    ];
                    if ($status === 'delivered') $updates['delivered_at'] = now();
                    if ($status === 'read') $updates['read_at'] = now();

                    WhatsAppMessage::where('wa_message_id', $waMsgId)->update($updates);

                    $rec = CampaignRecipient::where('wa_message_id', $waMsgId)->first();
                    if ($rec) {
                        $recUpd = ['status' => $status, 'error_message' => $updates['error_message']];
                        if ($status === 'delivered' && ! $rec->delivered_at) $recUpd['delivered_at'] = now();
                        if ($status === 'read' && ! $rec->read_at) $recUpd['read_at'] = now();
                        $rec->update($recUpd);
                        $this->recountCampaign($rec->campaign_id);
                    }

                    WebhookLog::create([
                        'event_type' => 'status',
                        'phone' => $st['recipient_id'] ?? null,
                        'payload' => $st,
                        'processed_ok' => true,
                    ]);
                }
            }
        }

        return response()->json(['status' => 'ok']);
    }

    protected function recountCampaign(int $campaignId): void
    {
        $campaign = WhatsAppCampaign::find($campaignId);
        if (! $campaign) return;
        $campaign->update([
            'delivered_count' => $campaign->recipients()->whereIn('status', ['delivered', 'read', 'replied'])->count(),
            'read_count' => $campaign->recipients()->whereIn('status', ['read', 'replied'])->count(),
            'replied_count' => $campaign->recipients()->where('status', 'replied')->count(),
            'failed_count' => $campaign->recipients()->where('status', 'failed')->count(),
        ]);
    }

    protected function isWithinBusinessHours(): bool
    {
        if (Setting::getValue('working_hours_enabled', '0') !== '1') {
            return true;
        }
        $start = Setting::getValue('working_hours_start', '09:00');
        $end = Setting::getValue('working_hours_end', '20:00');
        $now = now()->format('H:i');
        return $now >= $start && $now <= $end;
    }

    protected function processAutoReply(Contact $contact, string $incomingText, WhatsAppCloudService $wa): void
    {
        $text = strtolower(trim($incomingText));
        if ($text === '') return;

        // 1. Check Multi-Step Automation Flows
        $flows = AutomationFlow::where('is_active', true)->get();
        foreach ($flows as $flow) {
            $trigger = strtolower(trim($flow->trigger_keyword));
            if ($trigger !== '' && str_contains($text, $trigger)) {
                $steps = (array) ($flow->steps_json ?? []);
                foreach ($steps as $step) {
                    $msgText = trim((string) ($step['text'] ?? ''));
                    if ($msgText === '') continue;
                    $btns = array_values(array_filter(array_map('trim', (array) ($step['buttons'] ?? []))));
                    if ($btns !== []) {
                        $this->sendAutoButtons($wa, $contact, $msgText, $btns);
                    } else {
                        $this->sendAutoText($wa, $contact, $msgText);
                    }
                }
                $flow->increment('runs_count');
                return;
            }
        }

        // 2. Check Keyword Chatbot Rules
        $rules = ChatbotRule::where('is_active', true)->where('is_fallback', false)->orderByDesc('priority')->orderBy('id')->get();
        foreach ($rules as $rule) {
            $keywords = array_filter(array_map('trim', explode(',', strtolower($rule->keywords))));
            foreach ($keywords as $kw) {
                if ($kw === '') continue;
                $matched = $rule->match_type === 'exact' ? ($text === $kw) : str_contains($text, $kw);
                if ($matched) {
                    $this->dispatchRule($wa, $contact, $rule);
                    $rule->increment('hit_count');
                    return;
                }
            }
        }

        // 3. Out-of-Office Auto-Reply (if outside working hours)
        if (! $this->isWithinBusinessHours() && Setting::getValue('ooo_enabled', '0') === '1') {
            $oooMsg = trim((string) Setting::getValue('ooo_message', ''));
            if ($oooMsg !== '') {
                $this->sendAutoText($wa, $contact, $oooMsg);
                return;
            }
        }

        // 4. First-time Welcome Message
        if (Setting::getValue('welcome_enabled', '0') === '1') {
            $msgCount = $contact->messages()->where('direction', 'inbound')->count();
            if ($msgCount === 1) {
                $welcome = trim((string) Setting::getValue('welcome_message', ''));
                if ($welcome !== '') {
                    $this->sendAutoText($wa, $contact, $welcome);
                    return;
                }
            }
        }

        // 5. Fallback rule
        $fallback = ChatbotRule::where('is_active', true)->where('is_fallback', true)->first();
        if ($fallback) {
            $this->dispatchRule($wa, $contact, $fallback);
            $fallback->increment('hit_count');
        }
    }

    protected function dispatchRule(WhatsAppCloudService $wa, Contact $contact, ChatbotRule $rule): void
    {
        if ($rule->reply_type === 'buttons' && ! empty($rule->buttons_json)) {
            $this->sendAutoButtons($wa, $contact, $rule->reply_text, (array) $rule->buttons_json);
        } elseif ($rule->reply_type === 'template' && ! empty($rule->template_name)) {
            $res = $wa->sendTemplate($contact->phone, $rule->template_name);
            WhatsAppMessage::create([
                'contact_id' => $contact->id,
                'wa_message_id' => $res['wa_message_id'] ?? null,
                'direction' => 'outbound',
                'type' => 'template',
                'body' => '[Bot Template: ' . $rule->template_name . ']',
                'template_name' => $rule->template_name,
                'status' => $res['ok'] ? 'sent' : 'failed',
                'error_message' => $res['error'] ?? null,
            ]);
        } elseif ($rule->reply_type === 'media' && ! empty($rule->media_url)) {
            $res = $wa->sendMedia($contact->phone, 'image', $rule->media_url, $rule->reply_text);
            WhatsAppMessage::create([
                'contact_id' => $contact->id,
                'wa_message_id' => $res['wa_message_id'] ?? null,
                'direction' => 'outbound',
                'type' => 'image',
                'body' => $rule->reply_text,
                'media_url' => $rule->media_url,
                'status' => $res['ok'] ? 'sent' : 'failed',
                'error_message' => $res['error'] ?? null,
            ]);
        } else {
            $this->sendAutoText($wa, $contact, $rule->reply_text);
        }
    }

    protected function sendAutoText(WhatsAppCloudService $wa, Contact $contact, string $text): void
    {
        $res = $wa->sendText($contact->phone, $text);
        WhatsAppMessage::create([
            'contact_id' => $contact->id,
            'wa_message_id' => $res['wa_message_id'] ?? null,
            'direction' => 'outbound',
            'type' => 'text',
            'body' => $text,
            'status' => $res['ok'] ? 'sent' : 'failed',
            'error_message' => $res['error'] ?? null,
        ]);
    }

    protected function sendAutoButtons(WhatsAppCloudService $wa, Contact $contact, string $text, array $buttons): void
    {
        $res = $wa->sendInteractiveButtons($contact->phone, $text, $buttons);
        WhatsAppMessage::create([
            'contact_id' => $contact->id,
            'wa_message_id' => $res['wa_message_id'] ?? null,
            'direction' => 'outbound',
            'type' => 'interactive',
            'body' => $text . "\n[" . implode(' | ', $buttons) . ']',
            'status' => $res['ok'] ? 'sent' : 'failed',
            'error_message' => $res['error'] ?? null,
        ]);
    }
}
