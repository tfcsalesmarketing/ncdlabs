<?php

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Models\ApiKey;
use App\Models\Contact;
use App\Models\WhatsAppMessage;
use App\Services\WhatsAppCloudService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;

class WhatsAppApiController extends Controller
{
    protected function authenticate(Request $request): ?ApiKey
    {
        $token = (string) ($request->bearerToken() ?: $request->header('X-API-Key', ''));
        if ($token === '') {
            return null;
        }
        $key = ApiKey::where('token_hash', hash('sha256', $token))->where('is_active', true)->first();
        if ($key) {
            $key->update(['last_used_at' => now()]);
        }
        return $key;
    }

    public function sendText(Request $request, WhatsAppCloudService $wa): JsonResponse
    {
        if (! $this->authenticate($request)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized API key.'], 401);
        }

        $validated = $request->validate([
            'phone' => 'required|string|max:30',
            'name' => 'nullable|string|max:150',
            'message' => 'required|string|max:4096',
        ]);

        $phone = $wa->normalizePhone($validated['phone']);
        $contact = Contact::firstOrCreate(
            ['phone' => $phone],
            ['name' => $validated['name'] ?? $phone, 'source' => 'api', 'opted_in' => true]
        );

        $res = $wa->sendText($phone, $validated['message']);
        WhatsAppMessage::create([
            'contact_id' => $contact->id,
            'wa_message_id' => $res['wa_message_id'] ?? null,
            'direction' => 'outbound',
            'type' => 'text',
            'body' => $validated['message'],
            'status' => $res['ok'] ? 'sent' : 'failed',
            'error_message' => $res['error'] ?? null,
        ]);
        $contact->update([
            'last_message_at' => now(),
            'last_message_preview' => Str::limit($validated['message'], 90),
        ]);

        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    public function sendTemplate(Request $request, WhatsAppCloudService $wa): JsonResponse
    {
        if (! $this->authenticate($request)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized API key.'], 401);
        }

        $validated = $request->validate([
            'phone' => 'required|string|max:30',
            'name' => 'nullable|string|max:150',
            'template_name' => 'required|string|max:150',
            'language' => 'nullable|string|max:20',
            'params' => 'nullable|array',
            'header_media_url' => 'nullable|url|max:500',
        ]);

        $phone = $wa->normalizePhone($validated['phone']);
        $contact = Contact::firstOrCreate(
            ['phone' => $phone],
            ['name' => $validated['name'] ?? $phone, 'source' => 'api', 'opted_in' => true]
        );

        $components = $wa->buildTemplateComponents((array) ($validated['params'] ?? []), $validated['header_media_url'] ?? null);
        $res = $wa->sendTemplate($phone, $validated['template_name'], $validated['language'] ?? 'en', $components);

        WhatsAppMessage::create([
            'contact_id' => $contact->id,
            'wa_message_id' => $res['wa_message_id'] ?? null,
            'direction' => 'outbound',
            'type' => 'template',
            'body' => '[API Template: ' . $validated['template_name'] . ']',
            'template_name' => $validated['template_name'],
            'status' => $res['ok'] ? 'sent' : 'failed',
            'error_message' => $res['error'] ?? null,
        ]);
        $contact->update([
            'last_message_at' => now(),
            'last_message_preview' => '[Template] ' . $validated['template_name'],
        ]);

        return response()->json($res, $res['ok'] ? 200 : 422);
    }

    public function upsertContact(Request $request, WhatsAppCloudService $wa): JsonResponse
    {
        if (! $this->authenticate($request)) {
            return response()->json(['ok' => false, 'error' => 'Unauthorized API key.'], 401);
        }

        $validated = $request->validate([
            'phone' => 'required|string|max:30',
            'name' => 'nullable|string|max:150',
            'email' => 'nullable|email|max:150',
            'tags' => 'nullable|string|max:255',
            'custom_attributes' => 'nullable|array',
        ]);

        $phone = $wa->normalizePhone($validated['phone']);
        $contact = Contact::updateOrCreate(
            ['phone' => $phone],
            array_filter([
                'name' => $validated['name'] ?? null,
                'email' => $validated['email'] ?? null,
                'tags' => $validated['tags'] ?? null,
                'custom_attributes' => $validated['custom_attributes'] ?? null,
                'source' => 'api',
            ], fn ($v) => $v !== null)
        );

        return response()->json(['ok' => true, 'contact' => $contact]);
    }
}
