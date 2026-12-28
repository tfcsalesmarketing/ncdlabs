<?php

namespace App\Http\Controllers;

use App\Models\QuickReply;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class QuickReplyController extends Controller
{
    public function index(): View
    {
        $replies = QuickReply::orderBy('category')->orderBy('shortcut')->get();
        return view('quick-replies.index', compact('replies'));
    }

    public function store(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'shortcut' => 'required|string|max:60|regex:/^[a-zA-Z0-9_-]+$/|unique:quick_replies,shortcut',
            'title' => 'required|string|max:150',
            'body' => 'required|string|max:4096',
            'category' => 'nullable|string|max:60',
        ]);

        QuickReply::create([
            'shortcut' => strtolower($validated['shortcut']),
            'title' => $validated['title'],
            'body' => $validated['body'],
            'category' => $validated['category'] ?: 'General',
            'is_active' => $request->boolean('is_active', true),
            'created_by' => auth()->id(),
        ]);

        return back()->with('success', 'Quick reply created.');
    }

    public function update(Request $request, QuickReply $quickReply): RedirectResponse
    {
        $validated = $request->validate([
            'shortcut' => 'required|string|max:60|regex:/^[a-zA-Z0-9_-]+$/|unique:quick_replies,shortcut,' . $quickReply->id,
            'title' => 'required|string|max:150',
            'body' => 'required|string|max:4096',
            'category' => 'nullable|string|max:60',
        ]);

        $quickReply->update([
            'shortcut' => strtolower($validated['shortcut']),
            'title' => $validated['title'],
            'body' => $validated['body'],
            'category' => $validated['category'] ?: 'General',
            'is_active' => $request->boolean('is_active'),
        ]);

        return back()->with('success', 'Quick reply updated.');
    }

    public function destroy(QuickReply $quickReply): RedirectResponse
    {
        $quickReply->delete();
        return back()->with('success', 'Quick reply deleted.');
    }
}
