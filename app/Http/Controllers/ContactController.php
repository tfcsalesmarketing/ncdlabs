<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\ContactTag;
use App\Models\User;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ContactController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $tag = trim((string) $request->query('tag', ''));
        $optFilter = (string) $request->query('opted', '');
        $statusFilter = (string) $request->query('status', '');

        $query = Contact::with('assignee')->orderByDesc('last_message_at')->orderByDesc('id');

        if ($q !== '') {
            $query->where(function ($sub) use ($q) {
                $sub->where('name', 'like', "%{$q}%")
                    ->orWhere('phone', 'like', "%{$q}%")
                    ->orWhere('email', 'like', "%{$q}%")
                    ->orWhere('tags', 'like', "%{$q}%");
            });
        }
        if ($tag !== '') {
            $query->where('tags', 'like', "%{$tag}%");
        }
        if ($optFilter === '1') {
            $query->where('opted_in', true);
        } elseif ($optFilter === '0') {
            $query->where('opted_in', false);
        }
        if (in_array($statusFilter, ['open', 'pending', 'resolved'], true)) {
            $query->where('conversation_status', $statusFilter);
        }

        $contacts = $query->paginate(30)->withQueryString();
        $tags = ContactTag::orderBy('name')->get();
        $agents = User::where('is_active', true)->orderBy('name')->get();

        return view('contacts.index', compact('contacts', 'tags', 'agents', 'q', 'tag', 'optFilter', 'statusFilter'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'nullable|string|max:150',
            'phone' => 'required|string|max:30|unique:contacts,phone',
            'email' => 'nullable|email|max:150',
            'tags' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
            'assigned_to' => 'nullable|exists:users,id',
        ]);

        $validated['phone'] = preg_replace('/\D+/', '', $validated['phone']) ?: $validated['phone'];
        if (strlen($validated['phone']) === 10) {
            $validated['phone'] = '91' . $validated['phone'];
        }
        $validated['opted_in'] = $request->boolean('opted_in', true);
        $validated['source'] = 'manual';

        Contact::create($validated);

        return back()->with('success', 'Contact added successfully.');
    }

    public function update(Request $request, Contact $contact): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'nullable|string|max:150',
            'phone' => 'required|string|max:30|unique:contacts,phone,' . $contact->id,
            'email' => 'nullable|email|max:150',
            'tags' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
            'assigned_to' => 'nullable|exists:users,id',
            'conversation_status' => 'nullable|in:open,pending,resolved',
        ]);

        $validated['opted_in'] = $request->boolean('opted_in');
        $contact->update($validated);

        return back()->with('success', 'Contact updated.');
    }

    public function destroy(Contact $contact): RedirectResponse
    {
        $contact->delete();
        return back()->with('success', 'Contact deleted.');
    }

    public function importCsv(Request $request): RedirectResponse
    {
        $request->validate([
            'file' => 'required|file|mimes:csv,txt|max:5120',
            'default_tags' => 'nullable|string|max:255',
        ]);

        $handle = fopen($request->file('file')->getRealPath(), 'r');
        if (! $handle) {
            return back()->with('error', 'Could not read CSV file.');
        }

        $header = fgetcsv($handle);
        if (! $header) {
            fclose($handle);
            return back()->with('error', 'CSV file is empty.');
        }

        $map = array_flip(array_map(fn ($h) => strtolower(trim((string) $h)), $header));
        $imported = 0;
        $updated = 0;
        $defaultTags = trim((string) $request->input('default_tags', ''));

        while (($row = fgetcsv($handle)) !== false) {
            $phoneRaw = (string) ($row[$map['phone'] ?? 1] ?? '');
            $phone = preg_replace('/\D+/', '', $phoneRaw) ?? '';
            if (strlen($phone) < 10) continue;
            if (strlen($phone) === 10) $phone = '91' . $phone;

            $name = isset($map['name']) ? trim((string) ($row[$map['name']] ?? '')) : trim((string) ($row[0] ?? ''));
            $email = isset($map['email']) ? trim((string) ($row[$map['email']] ?? '')) : null;
            $tags = isset($map['tags']) ? trim((string) ($row[$map['tags']] ?? '')) : '';
            if ($defaultTags !== '') {
                $merged = array_unique(array_filter(array_map('trim', explode(',', $tags . ',' . $defaultTags))));
                $tags = implode(', ', $merged);
            }

            $existing = Contact::where('phone', $phone)->first();
            if ($existing) {
                $existing->update([
                    'name' => $existing->name ?: ($name ?: $phone),
                    'email' => $existing->email ?: ($email ?: null),
                    'tags' => $tags !== '' ? $tags : $existing->tags,
                ]);
                $updated++;
            } else {
                Contact::create([
                    'name' => $name ?: $phone,
                    'phone' => $phone,
                    'email' => $email ?: null,
                    'tags' => $tags !== '' ? $tags : null,
                    'source' => 'csv_import',
                    'opted_in' => true,
                ]);
                $imported++;
            }
        }
        fclose($handle);

        return back()->with('success', "Import complete: {$imported} added, {$updated} updated.");
    }

    public function sampleCsv(): StreamedResponse
    {
        return response()->streamDownload(function () {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['name', 'phone', 'email', 'tags']);
            fputcsv($out, ['Rahul Sharma', '919876543210', 'rahul@example.com', 'VIP, Pathology']);
            fputcsv($out, ['Priya Verma', '9812345678', 'priya@example.com', 'Corporate']);
            fclose($out);
        }, 'ncdlabs_contacts_sample.csv', ['Content-Type' => 'text/csv']);
    }

    public function exportCsv(Request $request): StreamedResponse
    {
        $contacts = Contact::orderBy('id')->get();
        return response()->streamDownload(function () use ($contacts) {
            $out = fopen('php://output', 'w');
            fputcsv($out, ['ID', 'Name', 'Phone', 'Email', 'Tags', 'Opted In', 'Status', 'Source', 'Created At']);
            foreach ($contacts as $c) {
                fputcsv($out, [
                    $c->id, $c->name, $c->phone, $c->email, $c->tags,
                    $c->opted_in ? 'Yes' : 'No', $c->conversation_status, $c->source, $c->created_at,
                ]);
            }
            fclose($out);
        }, 'ncdlabs_contacts_' . now()->format('Ymd') . '.csv', ['Content-Type' => 'text/csv']);
    }

    public function bulkAction(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'action' => 'required|in:opt_out,opt_in,add_tag,delete',
            'ids' => 'required|array|min:1',
            'ids.*' => 'integer',
            'tag_name' => 'nullable|string|max:60',
        ]);

        $query = Contact::whereIn('id', $validated['ids']);
        match ($validated['action']) {
            'opt_out' => $query->update(['opted_in' => false]),
            'opt_in' => $query->update(['opted_in' => true]),
            'delete' => $query->delete(),
            'add_tag' => $query->get()->each(function (Contact $c) use ($validated) {
                $t = trim((string) ($validated['tag_name'] ?? ''));
                if ($t === '') return;
                $list = $c->tagList();
                if (! in_array($t, $list, true)) {
                    $list[] = $t;
                    $c->update(['tags' => implode(', ', $list)]);
                }
            }),
        };

        return back()->with('success', 'Bulk action applied to ' . count($validated['ids']) . ' contact(s).');
    }

    public function storeTag(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:60|unique:contact_tags,name',
            'color' => 'required|string|max:20',
            'description' => 'nullable|string|max:200',
        ]);
        ContactTag::create($validated);
        return back()->with('success', 'Tag created.');
    }

    public function destroyTag(ContactTag $tag): RedirectResponse
    {
        $tag->delete();
        return back()->with('success', 'Tag deleted.');
    }
}
