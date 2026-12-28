<?php

namespace App\Http\Controllers;

use App\Models\WhatsAppTemplate;
use App\Services\WhatsAppCloudService;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class TemplateController extends Controller
{
    public function index(Request $request): View
    {
        $status = (string) $request->query('status', '');
        $category = (string) $request->query('category', '');

        $query = WhatsAppTemplate::orderByDesc('updated_at')->orderBy('name');
        if ($status !== '') {
            $query->where('status', strtoupper($status));
        }
        if ($category !== '') {
            $query->where('category', strtoupper($category));
        }

        $templates = $query->get();

        return view('templates.index', compact('templates', 'status', 'category'));
    }

    public function sync(WhatsAppCloudService $wa): RedirectResponse
    {
        $res = $wa->syncTemplates();
        if ($res['ok']) {
            return back()->with('success', "Synced {$res['count']} template(s) from Meta.");
        }
        return back()->with('error', 'Sync failed: ' . ($res['error'] ?? 'Unknown error'));
    }

    public function store(Request $request, WhatsAppCloudService $wa): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150|regex:/^[a-z0-9_]+$/',
            'language' => 'required|string|max:20',
            'category' => 'required|in:UTILITY,MARKETING,AUTHENTICATION',
            'header_text' => 'nullable|string|max:60',
            'body_text' => 'required|string|max:1024',
            'footer_text' => 'nullable|string|max:60',
            'button_1_text' => 'nullable|string|max:25',
            'button_2_text' => 'nullable|string|max:25',
            'button_url_text' => 'nullable|string|max:25',
            'button_url' => 'nullable|url|max:500',
        ]);

        $buttons = [];
        if (! empty($validated['button_1_text'])) {
            $buttons[] = ['type' => 'QUICK_REPLY', 'text' => $validated['button_1_text']];
        }
        if (! empty($validated['button_2_text'])) {
            $buttons[] = ['type' => 'QUICK_REPLY', 'text' => $validated['button_2_text']];
        }
        if (! empty($validated['button_url_text']) && ! empty($validated['button_url'])) {
            $buttons[] = ['type' => 'URL', 'text' => $validated['button_url_text'], 'url' => $validated['button_url']];
        }

        $validated['buttons'] = $buttons;
        $res = $wa->createTemplate($validated);

        if ($res['ok']) {
            return back()->with('success', 'Template submitted to Meta for approval.');
        }

        return back()->with('error', 'Meta rejected template: ' . ($res['error'] ?? 'Unknown error'));
    }

    public function destroy(WhatsAppTemplate $template, Request $request, WhatsAppCloudService $wa): RedirectResponse
    {
        if ($request->boolean('delete_meta')) {
            $wa->deleteTemplateOnMeta($template->name);
        }
        $template->delete();
        return back()->with('success', 'Template deleted.');
    }
}
