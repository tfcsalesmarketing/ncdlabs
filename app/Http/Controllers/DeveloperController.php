<?php

namespace App\Http\Controllers;

use App\Models\ApiKey;
use App\Models\WebhookLog;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\View\View;

class DeveloperController extends Controller
{
    public function index(Request $request): View
    {
        $apiKeys = ApiKey::with('creator')->orderByDesc('id')->get();
        $eventType = (string) $request->query('event', '');

        $logQuery = WebhookLog::orderByDesc('id');
        if ($eventType !== '') {
            $logQuery->where('event_type', $eventType);
        }
        $logs = $logQuery->paginate(30)->withQueryString();

        return view('developers.index', compact('apiKeys', 'logs', 'eventType'));
    }

    public function storeKey(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'name' => 'required|string|max:120',
        ]);

        $plain = 'ncd_' . Str::random(40);
        ApiKey::create([
            'name' => $validated['name'],
            'token_prefix' => substr($plain, 0, 12),
            'token_hash' => hash('sha256', $plain),
            'is_active' => true,
            'created_by' => auth()->id(),
        ]);

        return back()->with('new_api_key', $plain)->with('success', 'API key created! Copy it now — it will not be shown again.');
    }

    public function revokeKey(ApiKey $apiKey): RedirectResponse
    {
        $apiKey->update(['is_active' => false]);
        return back()->with('success', 'API key revoked.');
    }

    public function destroyKey(ApiKey $apiKey): RedirectResponse
    {
        $apiKey->delete();
        return back()->with('success', 'API key deleted.');
    }

    public function clearLogs(): RedirectResponse
    {
        WebhookLog::truncate();
        return back()->with('success', 'Webhook logs cleared.');
    }
}
