<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\ContactNote;
use App\Models\ContactTag;
use App\Models\QuickReply;
use App\Models\User;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppTemplate;
use App\Services\WhatsAppCloudService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class InboxController extends Controller
{
    public function index(Request $request): View
    {
        $filter = (string) $request->query('filter', 'all');
        $search = trim((string) $request->query('q', ''));
        $tagFilter = trim((string) $request->query('tag', ''));

        $query = Contact::with('assignee')->orderByDesc('last_message_at')->orderByDesc('id');

        if ($filter === 'open') {
            $query->where('conversation_status', 'open');
        } elseif ($filter === 'pending') {
            $query->where('conversation_status', 'pending');
        } elseif ($filter === 'resolved') {
            $query->where('conversation_status', 'resolved');
        } elseif ($filter === 'unread') {
            $query->where('unread_count', '>', 0);
        } elseif ($filter === 'mine') {
            $query->where('assigned_to', auth()->id());
        } elseif ($filter === 'unassigned') {
            $query->whereNull('assigned_to');
        }

        if ($search !== '') {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%")
                    ->orWhere('tags', 'like', "%{$search}%");
            });
        }

        if ($tagFilter !== '') {
            $query->where('tags', 'like', "%{$tagFilter}%");
        }

        $contacts = $query->limit(150)->get();

        $activeContact = $request->filled('contact_id')
            ? Contact::with(['assignee', 'activityNotes.user'])->find($request->integer('contact_id'))
            : ($contacts->first() ? Contact::with(['assignee', 'activityNotes.user'])->find($contacts->first()->id) : null);

        if ($activeContact && $activeContact->unread_count > 0) {
            $activeContact->update(['unread_count' => 0]);
        }

        $messages = $activeContact
            ? $activeContact->messages()->with('sender')->get()
            : collect();

        $templates = WhatsAppTemplate::where('status', 'APPROVED')->orderBy('name')->get();
        $quickReplies = QuickReply::where('is_active', true)->orderBy('shortcut')->get();
        $agents = User::where('is_active', true)->orderBy('name')->get();
        $allTags = ContactTag::orderBy('name')->get();

        $counts = [
            'all' => Contact::count(),
            'open' => Contact::where('conversation_status', 'open')->count(),
            'unread' => Contact::where('unread_count', '>', 0)->count(),
            'mine' => Contact::where('assigned_to', auth()->id())->count(),
            'unassigned' => Contact::whereNull('assigned_to')->count(),
            'resolved' => Contact::where('conversation_status', 'resolved')->count(),
        ];

        return view('inbox.index', compact(
            'contacts',
            'activeContact',
            'messages',
            'templates',
            'quickReplies',
            'agents',
            'allTags',
            'filter',
            'search',
            'tagFilter',
            'counts'
        ));
    }

    public function sendText(Request $request, Contact $contact, WhatsAppCloudService $wa): JsonResponse
    {
        $validated = $request->validate([
            'body' => 'required|string|max:4096',
            'is_internal_note' => 'nullable|boolean',
        ]);

        if ($request->boolean('is_internal_note')) {
            $msg = WhatsAppMessage::create([
                'contact_id' => $contact->id,
                'sent_by' => auth()->id(),
                'direction' => 'outbound',
                'is_internal_note' => true,
                'type' => 'note',
                'body' => $validated['body'],
                'status' => 'read',
            ]);
            $msg->load('sender');
            return response()->json(['ok' => true, 'message' => $msg]);
        }

        $res = $wa->sendText($contact->phone, $validated['body']);

        $msg = WhatsAppMessage::create([
            'contact_id' => $contact->id,
            'sent_by' => auth()->id(),
            'wa_message_id' => $res['wa_message_id'] ?? null,
            'direction' => 'outbound',
            'type' => 'text',
            'body' => $validated['body'],
            'status' => $res['ok'] ? 'sent' : 'failed',
            'error_message' => $res['error'] ?? null,
            'raw_payload' => $res['raw'] ?? null,
        ]);
        $msg->load('sender');

        $contact->update([
            'last_message_at' => now(),
            'last_message_preview' => Str::limit($validated['body'], 90),
        ]);

        return response()->json([
            'ok' => $res['ok'],
            'message' => $msg,
            'error' => $res['error'] ?? null,
        ], $res['ok'] ? 200 : 422);
    }

    public function sendMedia(Request $request, Contact $contact, WhatsAppCloudService $wa): JsonResponse
    {
        $validated = $request->validate([
            'file' => 'required|file|max:16384',
            'caption' => 'nullable|string|max:1024',
        ]);

        $file = $validated['file'];
        $mime = $file->getMimeType() ?: 'application/octet-stream';
        $origName = $file->getClientOriginalName();
        $type = str_starts_with($mime, 'image/') ? 'image'
            : (str_starts_with($mime, 'video/') ? 'video'
            : (str_starts_with($mime, 'audio/') ? 'audio' : 'document'));

        $storedPath = $file->store('wa-media', 'public');
        $publicUrl = asset('storage/' . $storedPath);

        $uploadRes = $wa->uploadMedia($file->getRealPath(), $mime, $origName);
        $caption = (string) ($validated['caption'] ?? '');
        $sendRes = $uploadRes['ok']
            ? $wa->sendMediaById($contact->phone, $type, $uploadRes['media_id'], $caption, $origName)
            : $wa->sendMedia($contact->phone, $type, $publicUrl, $caption, $origName);

        $msg = WhatsAppMessage::create([
            'contact_id' => $contact->id,
            'sent_by' => auth()->id(),
            'wa_message_id' => $sendRes['wa_message_id'] ?? null,
            'direction' => 'outbound',
            'type' => $type,
            'body' => $caption !== '' ? $caption : ('[' . ucfirst($type) . ': ' . $origName . ']'),
            'media_url' => $publicUrl,
            'media_filename' => $origName,
            'media_mime' => $mime,
            'status' => $sendRes['ok'] ? 'sent' : 'failed',
            'error_message' => $sendRes['error'] ?? null,
            'raw_payload' => $sendRes['raw'] ?? null,
        ]);
        $msg->load('sender');

        $contact->update([
            'last_message_at' => now(),
            'last_message_preview' => '[' . ucfirst($type) . '] ' . Str::limit($caption ?: $origName, 60),
        ]);

        return response()->json([
            'ok' => $sendRes['ok'],
            'message' => $msg,
            'error' => $sendRes['error'] ?? null,
        ], $sendRes['ok'] ? 200 : 422);
    }

    public function sendButtons(Request $request, Contact $contact, WhatsAppCloudService $wa): JsonResponse
    {
        $validated = $request->validate([
            'body' => 'required|string|max:1024',
            'buttons' => 'required|array|min:1|max:3',
            'buttons.*' => 'required|string|max:20',
            'header' => 'nullable|string|max:60',
            'footer' => 'nullable|string|max:60',
        ]);

        $res = $wa->sendInteractiveButtons(
            $contact->phone,
            $validated['body'],
            $validated['buttons'],
            $validated['header'] ?? null,
            $validated['footer'] ?? null
        );

        $msg = WhatsAppMessage::create([
            'contact_id' => $contact->id,
            'sent_by' => auth()->id(),
            'wa_message_id' => $res['wa_message_id'] ?? null,
            'direction' => 'outbound',
            'type' => 'interactive',
            'body' => $validated['body'] . "\n[" . implode(' | ', $validated['buttons']) . ']',
            'status' => $res['ok'] ? 'sent' : 'failed',
            'error_message' => $res['error'] ?? null,
            'raw_payload' => $res['raw'] ?? null,
        ]);
        $msg->load('sender');

        $contact->update([
            'last_message_at' => now(),
            'last_message_preview' => Str::limit($validated['body'], 90),
        ]);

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
            'params' => 'nullable|array',
            'header_media_url' => 'nullable|url|max:500',
        ]);

        $lang = $validated['language'] ?? 'en';
        $params = array_values(array_filter(array_map('trim', (array) ($validated['params'] ?? [])), fn ($v) => $v !== ''));
        $components = $wa->buildTemplateComponents($params, $validated['header_media_url'] ?? null);

        $res = $wa->sendTemplate($contact->phone, $validated['template_name'], $lang, $components);

        $msg = WhatsAppMessage::create([
            'contact_id' => $contact->id,
            'sent_by' => auth()->id(),
            'wa_message_id' => $res['wa_message_id'] ?? null,
            'direction' => 'outbound',
            'type' => 'template',
            'body' => '[Template: ' . $validated['template_name'] . ']' . ($params ? ' — ' . implode(', ', $params) : ''),
            'template_name' => $validated['template_name'],
            'status' => $res['ok'] ? 'sent' : 'failed',
            'error_message' => $res['error'] ?? null,
            'raw_payload' => $res['raw'] ?? null,
        ]);
        $msg->load('sender');

        $contact->update([
            'last_message_at' => now(),
            'last_message_preview' => '[Template] ' . $validated['template_name'],
        ]);

        return response()->json([
            'ok' => $res['ok'],
            'message' => $msg,
            'error' => $res['error'] ?? null,
        ], $res['ok'] ? 200 : 422);
    }

    public function updateMeta(Request $request, Contact $contact): JsonResponse
    {
        $validated = $request->validate([
            'name' => 'nullable|string|max:150',
            'email' => 'nullable|email|max:150',
            'assigned_to' => 'nullable|integer|exists:users,id',
            'conversation_status' => 'nullable|in:open,pending,resolved',
            'opted_in' => 'nullable|boolean',
            'tags' => 'nullable|string|max:255',
        ]);

        $contact->update($validated);

        return response()->json(['ok' => true, 'contact' => $contact->fresh('assignee')]);
    }

    public function storeNote(Request $request, Contact $contact): JsonResponse
    {
        $validated = $request->validate(['note' => 'required|string|max:1500']);
        $note = ContactNote::create([
            'contact_id' => $contact->id,
            'user_id' => auth()->id(),
            'note' => $validated['note'],
        ]);
        $note->load('user');
        return response()->json(['ok' => true, 'note' => $note]);
    }

    public function pollMessages(Contact $contact, Request $request): JsonResponse
    {
        $afterId = $request->integer('after_id', 0);
        $messages = $contact->messages()->with('sender')->where('id', '>', $afterId)->get();
        $statuses = $contact->messages()
            ->where('direction', 'outbound')
            ->where('id', '<=', $afterId)
            ->orderByDesc('id')
            ->limit(30)
            ->get(['id', 'status', 'error_message']);

        if ($contact->unread_count > 0) {
            $contact->update(['unread_count' => 0]);
        }

        return response()->json(['messages' => $messages, 'statuses' => $statuses]);
    }
}
