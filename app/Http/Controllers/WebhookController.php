<?php

namespace App\Http\Controllers;

use App\Models\ChatbotRule;
use App\Models\Contact;
use App\Models\Setting;
use App\Models\WhatsAppMessage;
use App\Services\WhatsAppCloudService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Log;

class WebhookController extends Controller
{
    public function verify(Request $request): Response
    {
        $mode = $request->query('hub_mode') ?? $request->query('hub.mode');
        $token = $request->query('hub_verify_token') ?? $request->query('hub.verify_token');
        $challenge = $request->query('hub_challenge') ?? $request->query('hub.challenge');

        $expected = Setting::getValue('verify_token', 'ncdlabs_wa_verify_2026');

        if ($mode === 'subscribe' && $token === $expected) {
            return response((string) $challenge, 200)->header('Content-Type', 'text/plain');
        }

        return response('Forbidden', 403);
    }

    public function handle(Request $request)
    {
        $payload = $request->all();
        Log::info('NCD Labs WA Webhook', ['payload' => $payload]);

        foreach ($payload['entry'] ?? [] as $entry) {
            foreach ($entry['changes'] ?? [] as $change) {
                $value = $change['value'] ?? [];

                // Inbound messages
                $contactsMap = [];
                foreach ($value['contacts'] ?? [] as $c) {
                    $waId = $c['wa_id'] ?? '';
                    if ($waId !== '') {
                        $contactsMap[$waId] = $c['profile']['name'] ?? $waId;
                    }
                }

                foreach ($value['messages'] ?? [] as $msg) {
                    $from = $msg['from'] ?? '';
                    if ($from === '') continue;

                    $contact = Contact::firstOrCreate(
                        ['phone' => $from],
                        ['name' => $contactsMap[$from] ?? $from, 'opted_in' => true]
                    );

                    $type = $msg['type'] ?? 'text';
                    $body = match ($type) {
                        'text' => $msg['text']['body'] ?? '',
                        'button' => $msg['button']['text'] ?? '[Button Reply]',
                        'interactive' => $msg['interactive']['button_reply']['title']
                            ?? $msg['interactive']['list_reply']['title']
                            ?? '[Interactive Reply]',
                        default => '[' . ucfirst($type) . ' message]',
                    };

                    WhatsAppMessage::firstOrCreate(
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

                    $contact->increment('unread_count');
                    $contact->update(['last_message_at' => now()]);

                    $this->processAutoReply($contact, $body);
                }

                // Status updates
                foreach ($value['statuses'] ?? [] as $st) {
                    $waMsgId = $st['id'] ?? '';
                    $status = $st['status'] ?? '';
                    if ($waMsgId !== '' && $status !== '') {
                        WhatsAppMessage::where('wa_message_id', $waMsgId)->update([
                            'status' => $status,
                            'error_message' => $st['errors'][0]['message'] ?? null,
                        ]);
                    }
                }
            }
        }

        return response()->json(['status' => 'ok']);
    }

    protected function processAutoReply(Contact $contact, string $incomingText): void
    {
        $text = strtolower(trim($incomingText));
        if ($text === '') return;

        $replyToSend = null;

        // 1. Check keyword chatbot rules
        $rules = ChatbotRule::where('is_active', true)->orderByDesc('priority')->orderBy('id')->get();
        foreach ($rules as $rule) {
            $keywords = array_filter(array_map('trim', explode(',', strtolower($rule->keywords))));
            foreach ($keywords as $kw) {
                if ($kw === '') continue;
                $matched = $rule->match_type === 'exact' ? ($text === $kw) : str_contains($text, $kw);
                if ($matched) {
                    $replyToSend = $rule->reply_text;
                    break 2;
                }
            }
        }

        // 2. Check Away Message (outside business hours)
        if ($replyToSend === null && Setting::getValue('away_enabled', '0') === '1') {
            $start = Setting::getValue('business_hours_start', '09:00');
            $end = Setting::getValue('business_hours_end', '19:00');
            $nowHm = now()->format('H:i');
            if ($nowHm < $start || $nowHm > $end) {
                $replyToSend = Setting::getValue('away_message', '');
            }
        }

        // 3. Check Welcome Message (first inbound message from contact)
        if ($replyToSend === null && Setting::getValue('welcome_enabled', '0') === '1') {
            if ($contact->messages()->where('direction', 'inbound')->count() <= 1) {
                $replyToSend = Setting::getValue('welcome_message', '');
            }
        }

        if ($replyToSend !== null && trim($replyToSend) !== '') {
            $wa = app(WhatsAppCloudService::class);
            $res = $wa->sendText($contact->phone, $replyToSend);
            WhatsAppMessage::create([
                'contact_id' => $contact->id,
                'wa_message_id' => $res['wa_message_id'] ?? null,
                'direction' => 'outbound',
                'type' => 'text',
                'body' => $replyToSend,
                'status' => $res['ok'] ? 'sent' : 'failed',
                'error_message' => $res['error'] ?? null,
            ]);
            $contact->update(['last_message_at' => now()]);
        }
    }
}
