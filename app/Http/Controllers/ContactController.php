<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ContactController extends Controller
{
    public function index(Request $request): View
    {
        $q = trim((string) $request->query('q', ''));
        $contacts = Contact::query()
            ->when($q !== '', fn ($qry) => $qry->where('name', 'like', "%{$q}%")->orWhere('phone', 'like', "%{$q}%"))
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->paginate(25)
            ->withQueryString();

        return view('contacts.index', compact('contacts', 'q'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'nullable|string|max:150',
            'phone' => 'required|string|max:30|unique:contacts,phone',
            'email' => 'nullable|email|max:150',
            'tags' => 'nullable|string|max:255',
            'notes' => 'nullable|string|max:1000',
        ]);

        $validated['opted_in'] = $request->boolean('opted_in', true);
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
}
