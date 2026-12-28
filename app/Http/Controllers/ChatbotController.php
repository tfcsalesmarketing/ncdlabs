<?php

namespace App\Http\Controllers;

use App\Models\AutomationFlow;
use App\Models\ChatbotRule;
use App\Models\Setting;
use App\Models\WhatsAppTemplate;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatbotController extends Controller
{
    public function index(): View
    {
        $rules = ChatbotRule::orderByDesc('priority')->orderByDesc('id')->get();
        $flows = AutomationFlow::orderByDesc('id')->get();
        $templates = WhatsAppTemplate::where('status', 'APPROVED')->orderBy('name')->get();

        $settings = [
            'welcome_enabled' => Setting::getValue('welcome_enabled', '0'),
            'welcome_message' => Setting::getValue('welcome_message', 'Hello! Welcome to NCD Laboratories. How can we assist you today?'),
            'ooo_enabled' => Setting::getValue('ooo_enabled', '0'),
            'ooo_message' => Setting::getValue('ooo_message', 'Thank you for reaching out to NCD Laboratories. Our team is currently offline and will respond shortly.'),
            'working_hours_enabled' => Setting::getValue('working_hours_enabled', '0'),
            'working_hours_start' => Setting::getValue('working_hours_start', '09:00'),
            'working_hours_end' => Setting::getValue('working_hours_end', '20:00'),
        ];

        return view('chatbot.index', compact('rules', 'flows', 'templates', 'settings'));
    }

    public function saveAutoReplies(Request $request): RedirectResponse
    {
        Setting::setValue('welcome_enabled', $request->boolean('welcome_enabled') ? '1' : '0');
        Setting::setValue('welcome_message', (string) $request->input('welcome_message', ''));
        Setting::setValue('ooo_enabled', $request->boolean('ooo_enabled') ? '1' : '0');
        Setting::setValue('ooo_message', (string) $request->input('ooo_message', ''));
        Setting::setValue('working_hours_enabled', $request->boolean('working_hours_enabled') ? '1' : '0');
        Setting::setValue('working_hours_start', (string) $request->input('working_hours_start', '09:00'));
        Setting::setValue('working_hours_end', (string) $request->input('working_hours_end', '20:00'));

        return back()->with('success', 'Auto-replies and business hours saved.');
    }

    public function storeRule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'keywords' => 'nullable|string|max:500',
            'match_type' => 'required|in:contains,exact',
            'reply_type' => 'required|in:text,buttons,template,media',
            'reply_text' => 'required|string|max:2000',
            'buttons_raw' => 'nullable|string|max:200',
            'media_url' => 'nullable|url|max:500',
            'template_name' => 'nullable|string|max:150',
            'priority' => 'nullable|integer|min:1|max:100',
        ]);

        $buttons = [];
        if (! empty($validated['buttons_raw'])) {
            $buttons = array_slice(array_values(array_filter(array_map('trim', explode(',', $validated['buttons_raw'])))), 0, 3);
        }

        ChatbotRule::create([
            'name' => $validated['name'],
            'keywords' => $validated['keywords'] ?? '',
            'match_type' => $validated['match_type'],
            'reply_type' => $validated['reply_type'],
            'reply_text' => $validated['reply_text'],
            'buttons_json' => $buttons ?: null,
            'media_url' => $validated['media_url'] ?? null,
            'template_name' => $validated['template_name'] ?? null,
            'priority' => (int) ($validated['priority'] ?? 10),
            'is_active' => $request->boolean('is_active', true),
            'is_fallback' => $request->boolean('is_fallback'),
        ]);

        return back()->with('success', 'Chatbot rule created.');
    }

    public function updateRule(Request $request, ChatbotRule $rule): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'keywords' => 'nullable|string|max:500',
            'match_type' => 'required|in:contains,exact',
            'reply_type' => 'required|in:text,buttons,template,media',
            'reply_text' => 'required|string|max:2000',
            'buttons_raw' => 'nullable|string|max:200',
            'media_url' => 'nullable|url|max:500',
            'template_name' => 'nullable|string|max:150',
            'priority' => 'nullable|integer|min:1|max:100',
        ]);

        $buttons = [];
        if (! empty($validated['buttons_raw'])) {
            $buttons = array_slice(array_values(array_filter(array_map('trim', explode(',', $validated['buttons_raw'])))), 0, 3);
        }

        $rule->update([
            'name' => $validated['name'],
            'keywords' => $validated['keywords'] ?? '',
            'match_type' => $validated['match_type'],
            'reply_type' => $validated['reply_type'],
            'reply_text' => $validated['reply_text'],
            'buttons_json' => $buttons ?: null,
            'media_url' => $validated['media_url'] ?? null,
            'template_name' => $validated['template_name'] ?? null,
            'priority' => (int) ($validated['priority'] ?? 10),
            'is_active' => $request->boolean('is_active'),
            'is_fallback' => $request->boolean('is_fallback'),
        ]);

        return back()->with('success', 'Chatbot rule updated.');
    }

    public function destroyRule(ChatbotRule $rule): RedirectResponse
    {
        $rule->delete();
        return back()->with('success', 'Chatbot rule deleted.');
    }

    public function storeFlow(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'trigger_keyword' => 'required|string|max:120',
            'description' => 'nullable|string|max:255',
            'step_1_text' => 'required|string|max:1000',
            'step_1_buttons' => 'nullable|string|max:150',
            'step_2_text' => 'nullable|string|max:1000',
            'step_2_buttons' => 'nullable|string|max:150',
        ]);

        $steps = [];
        $steps[] = [
            'text' => $validated['step_1_text'],
            'buttons' => array_slice(array_values(array_filter(array_map('trim', explode(',', (string) ($validated['step_1_buttons'] ?? ''))))), 0, 3),
        ];
        if (! empty($validated['step_2_text'])) {
            $steps[] = [
                'text' => $validated['step_2_text'],
                'buttons' => array_slice(array_values(array_filter(array_map('trim', explode(',', (string) ($validated['step_2_buttons'] ?? ''))))), 0, 3),
            ];
        }

        AutomationFlow::create([
            'name' => $validated['name'],
            'trigger_keyword' => $validated['trigger_keyword'],
            'description' => $validated['description'] ?? null,
            'steps_json' => $steps,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return back()->with('success', 'Automation flow created.');
    }

    public function toggleFlow(AutomationFlow $flow): RedirectResponse
    {
        $flow->update(['is_active' => ! $flow->is_active]);
        return back()->with('success', 'Flow ' . ($flow->is_active ? 'enabled' : 'paused') . '.');
    }

    public function destroyFlow(AutomationFlow $flow): RedirectResponse
    {
        $flow->delete();
        return back()->with('success', 'Automation flow deleted.');
    }
}
