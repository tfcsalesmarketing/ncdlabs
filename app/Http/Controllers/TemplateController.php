<?php

namespace App\Http\Controllers;

use App\Models\WhatsAppTemplate;
use App\Services\WhatsAppCloudService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TemplateController extends Controller
{
    public function index(): View
    {
        $templates = WhatsAppTemplate::orderBy('name')->get();
        return view('templates.index', compact('templates'));
    }

    public function sync(WhatsAppCloudService $wa): RedirectResponse
    {
        $res = $wa->syncTemplates();
        if (! $res['ok']) {
            return back()->with('error', $res['error'] ?? 'Failed to sync templates.');
        }

        return back()->with('success', "Synced {$res['count']} templates from Meta.");
    }

    public function store(Request $request, WhatsAppCloudService $wa): RedirectResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120', 'regex:/^[a-z0-9_]+$/'],
            'language' => 'required|string|max:20',
            'category' => 'required|in:UTILITY,MARKETING,AUTHENTICATION',
            'body_text' => 'required|string|max:1024',
            'footer_text' => 'nullable|string|max:60',
        ]);

        $res = $wa->createTemplate($validated);
        if (! $res['ok']) {
            return back()->with('error', $res['error'] ?? 'Failed to submit template to Meta.');
        }

        return back()->with('success', 'Template submitted to Meta for approval.');
    }

    public function destroy(WhatsAppTemplate $template): RedirectResponse
    {
        $template->delete();
        return back()->with('success', 'Template removed.');
    }
}
