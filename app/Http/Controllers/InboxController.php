<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppTemplate;
use App\Services\WhatsAppCloudService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class InboxController extends Controller
{
    public function index(Request $request): View
    {
        $contacts = Contact::orderByDesc('last_message_at')->orderByDesc('id')->get();
        $activeContact = $request->filled('contact_id')
            ? Contact::find($request->integer('contact_id'))
            : $contacts->first();

        if ($activeContact && $activeContact->unread_count > 0) {
            $activeContact->update(['unread_count' => 0]);
        }

        $messages = $activeContact ? $activeContact->messages()->get() : collect();
        $templates = WhatsAppTemplate::where('status', 'APPROVED')->orderBy('name')->get();

        return view('inbox.index', compact('contacts', 'activeContact', 'messages', 'templates'));
    }

    public function sendText(Request $request, Contact $contact, WhatsAppCloudService $wa): JsonResponse
    {
        $validated = $request->validate([
            'body' => 'required|string|max:4096',
        ]);

        $res = $wa->sendText($contact->phone, $validated['body']);

        $msg = WhatsAppMessage::create([
            'contact_id' => $contact->id,
            'wa_message_id' => $res['wa_message_id'] ?? null,
            'direction' => 'outbound',
            'type' => 'text',
            'body' => $validated['body'],
            'status' => $res['ok'] ? 'sent' : 'failed',
            'error_message' => $res['error'] ?? null,
            'raw_payload' => $res['raw'] ?? null,
        ]);

        $contact->update(['last_message_at' => now()]);

        return response()->json([
            'ok' => $res['ok'],
            'message' => $msg,
            'error' => $res['error'] ?? null,
        ], $res['ok'] ? 200 : 422);
    }

    public function sendTemplate(Request $request, Contact $contact, WhatsAppCloudService $wa): JsonResponse
    {
        $validated = $request->validate([
            'template_name' => 'required|string|max:150',
            'language' => 'nullable|string|max:20',
        ]);

        $lang = $validated['language'] ?? 'en';
        $res = $wa->sendTemplate($contact->phone, $validated['template_name'], $lang);

        $msg = WhatsAppMessage::create([
            'contact_id' => $contact->id,
            'wa_message_id' => $res['wa_message_id'] ?? null,
            'direction' => 'outbound',
            'type' => 'template',
            'body' => '[Template: ' . $validated['template_name'] . ']',
            'template_name' => $validated['template_name'],
            'status' => $res['ok'] ? 'sent' : 'failed',
            'error_message' => $res['error'] ?? null,
            'raw_payload' => $res['raw'] ?? null,
        ]);

        $contact->update(['last_message_at' => now()]);

        return response()->json([
            'ok' => $res['ok'],
            'message' => $msg,
            'error' => $res['error'] ?? null,
        ], $res['ok'] ? 200 : 422);
    }

    public function pollMessages(Contact $contact, Request $request): JsonResponse
    {
        $afterId = $request->integer('after_id', 0);
        $messages = $contact->messages()->where('id', '>', $afterId)->get();
        if ($contact->unread_count > 0) {
            $contact->update(['unread_count' => 0]);
        }

        return response()->json(['messages' => $messages]);
    }
}
