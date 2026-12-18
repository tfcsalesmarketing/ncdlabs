<?php

namespace App\Http\Controllers;

use App\Models\Contact;
use App\Models\WhatsAppCampaign;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppTemplate;
use App\Services\WhatsAppCloudService;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(WhatsAppCloudService $wa): View
    {
        $stats = [
            'contacts' => Contact::count(),
            'unread_chats' => Contact::where('unread_count', '>', 0)->count(),
            'messages_today' => WhatsAppMessage::whereDate('created_at', today())->count(),
            'templates' => WhatsAppTemplate::count(),
            'campaigns' => WhatsAppCampaign::count(),
            'is_configured' => $wa->isConfigured(),
        ];

        $recentContacts = Contact::orderByDesc('last_message_at')->orderByDesc('id')->limit(6)->get();

        return view('dashboard', compact('stats', 'recentContacts'));
    }
}
