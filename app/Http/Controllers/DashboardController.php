<?php

namespace App\Http\Controllers;

use App\Models\ChatbotRule;
use App\Models\Contact;
use App\Models\WhatsAppCampaign;
use App\Models\WhatsAppMessage;
use App\Models\WhatsAppTemplate;
use App\Services\WhatsAppCloudService;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(WhatsAppCloudService $wa): View
    {
        $totalContacts = Contact::count();
        $optedInContacts = Contact::where('opted_in', true)->count();
        $openChats = Contact::where('conversation_status', 'open')->count();
        $unreadChats = Contact::where('unread_count', '>', 0)->count();

        $totalSent = WhatsAppMessage::where('direction', 'outbound')->where('is_internal_note', false)->count();
        $totalDelivered = WhatsAppMessage::where('direction', 'outbound')->whereIn('status', ['delivered', 'read'])->count();
        $totalRead = WhatsAppMessage::where('direction', 'outbound')->where('status', 'read')->count();
        $totalFailed = WhatsAppMessage::where('direction', 'outbound')->where('status', 'failed')->count();
        $totalInbound = WhatsAppMessage::where('direction', 'inbound')->count();

        $deliveryRate = $totalSent > 0 ? round(($totalDelivered / $totalSent) * 100, 1) : 0;
        $readRate = $totalDelivered > 0 ? round(($totalRead / $totalDelivered) * 100, 1) : 0;
        $optInRate = $totalContacts > 0 ? round(($optedInContacts / $totalContacts) * 100, 1) : 0;

        $approvedTemplates = WhatsAppTemplate::where('status', 'APPROVED')->count();
        $activeRules = ChatbotRule::where('is_active', true)->count();

        // 14-day message volume chart
        $days = collect(range(13, 0))->map(fn ($i) => now()->subDays($i)->format('Y-m-d'));
        $rawDaily = WhatsAppMessage::select(
            DB::raw('DATE(created_at) as d'),
            'direction',
            DB::raw('COUNT(*) as c')
        )
            ->where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->where('is_internal_note', false)
            ->groupBy('d', 'direction')
            ->get();

        $chartLabels = $days->map(fn ($d) => \Carbon\Carbon::parse($d)->format('d M'))->values();
        $chartInbound = $days->map(fn ($d) => (int) ($rawDaily->where('d', $d)->where('direction', 'inbound')->first()?->c ?? 0))->values();
        $chartOutbound = $days->map(fn ($d) => (int) ($rawDaily->where('d', $d)->where('direction', 'outbound')->first()?->c ?? 0))->values();

        $recentContacts = Contact::with('assignee')
            ->orderByDesc('last_message_at')
            ->orderByDesc('id')
            ->limit(6)
            ->get();

        $recentCampaigns = WhatsAppCampaign::orderByDesc('id')->limit(5)->get();
        $apiConfigured = $wa->isConfigured();

        return view('dashboard', compact(
            'totalContacts',
            'optedInContacts',
            'openChats',
            'unreadChats',
            'totalSent',
            'totalDelivered',
            'totalRead',
            'totalFailed',
            'totalInbound',
            'deliveryRate',
            'readRate',
            'optInRate',
            'approvedTemplates',
            'activeRules',
            'chartLabels',
            'chartInbound',
            'chartOutbound',
            'recentContacts',
            'recentCampaigns',
            'apiConfigured'
        ));
    }
}
