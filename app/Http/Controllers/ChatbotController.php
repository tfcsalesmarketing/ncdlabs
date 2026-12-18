<?php

namespace App\Http\Controllers;

use App\Models\ChatbotRule;
use App\Models\Setting;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class ChatbotController extends Controller
{
    public function index(): View
    {
        $rules = ChatbotRule::orderByDesc('priority')->orderBy('id')->get();
        $auto = [
            'welcome_enabled' => Setting::getValue('welcome_enabled', '0') === '1',
            'welcome_message' => Setting::getValue('welcome_message', 'Welcome to NCD Laboratories! How can we help you today?'),
            'away_enabled' => Setting::getValue('away_enabled', '0') === '1',
            'away_message' => Setting::getValue('away_message', 'Thank you for contacting NCD Laboratories. Our team is currently offline and will respond during business hours.'),
            'business_hours_start' => Setting::getValue('business_hours_start', '09:00'),
            'business_hours_end' => Setting::getValue('business_hours_end', '19:00'),
        ];

        return view('chatbot.index', compact('rules', 'auto'));
    }

    public function saveAutoReplies(Request $request): RedirectResponse
    {
        $request->validate([
            'welcome_message' => 'nullable|string|max:2000',
            'away_message' => 'nullable|string|max:2000',
            'business_hours_start' => 'nullable|string|max:10',
            'business_hours_end' => 'nullable|string|max:10',
        ]);

        Setting::setValue('welcome_enabled', $request->boolean('welcome_enabled') ? '1' : '0');
        Setting::setValue('welcome_message', (string) $request->input('welcome_message', ''));
        Setting::setValue('away_enabled', $request->boolean('away_enabled') ? '1' : '0');
        Setting::setValue('away_message', (string) $request->input('away_message', ''));
        Setting::setValue('business_hours_start', (string) $request->input('business_hours_start', '09:00'));
        Setting::setValue('business_hours_end', (string) $request->input('business_hours_end', '19:00'));

        return back()->with('success', 'Welcome & Away messages saved.');
    }

    public function storeRule(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'keywords' => 'required|string|max:500',
            'match_type' => 'required|in:contains,exact',
            'reply_text' => 'required|string|max:4096',
            'priority' => 'nullable|integer|min:0|max:999',
        ]);

        $validated['priority'] = (int) ($validated['priority'] ?? 10);
        $validated['is_active'] = $request->boolean('is_active', true);

        ChatbotRule::create($validated);

        return back()->with('success', 'Chatbot rule added.');
    }

    public function updateRule(Request $request, ChatbotRule $rule): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:150',
            'keywords' => 'required|string|max:500',
            'match_type' => 'required|in:contains,exact',
            'reply_text' => 'required|string|max:4096',
            'priority' => 'nullable|integer|min:0|max:999',
        ]);

        $validated['priority'] = (int) ($validated['priority'] ?? 10);
        $validated['is_active'] = $request->boolean('is_active');

        $rule->update($validated);

        return back()->with('success', 'Chatbot rule updated.');
    }

    public function destroyRule(ChatbotRule $rule): RedirectResponse
    {
        $rule->delete();
        return back()->with('success', 'Chatbot rule deleted.');
    }
}
