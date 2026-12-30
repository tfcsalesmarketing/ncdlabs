<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\DeveloperController;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\QuickReplyController;
use App\Http\Controllers\SettingsController;
use App\Http\Controllers\TeamController;
use App\Http\Controllers\TemplateController;
use App\Http\Controllers\WebhookController;
use Illuminate\Foundation\Http\Middleware\VerifyCsrfToken;
use Illuminate\Support\Facades\Route;

// Auth
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Protected CRM Routes
Route::middleware('auth')->group(function () {
    Route::get('/', [DashboardController::class, 'index'])->name('dashboard');

    // Team Live Inbox
    Route::get('/inbox', [InboxController::class, 'index'])->name('inbox.index');
    Route::post('/inbox/{contact}/send-text', [InboxController::class, 'sendText'])->name('inbox.send-text');
    Route::post('/inbox/{contact}/send-media', [InboxController::class, 'sendMedia'])->name('inbox.send-media');
    Route::post('/inbox/{contact}/send-buttons', [InboxController::class, 'sendButtons'])->name('inbox.send-buttons');
    Route::post('/inbox/{contact}/send-template', [InboxController::class, 'sendTemplate'])->name('inbox.send-template');
    Route::post('/inbox/{contact}/meta', [InboxController::class, 'updateMeta'])->name('inbox.meta');
    Route::post('/inbox/{contact}/notes', [InboxController::class, 'storeNote'])->name('inbox.notes');
    Route::get('/inbox/{contact}/poll', [InboxController::class, 'pollMessages'])->name('inbox.poll');

    // Contacts & Tags
    Route::get('/contacts', [ContactController::class, 'index'])->name('contacts.index');
    Route::post('/contacts', [ContactController::class, 'store'])->name('contacts.store');
    Route::post('/contacts/import', [ContactController::class, 'importCsv'])->name('contacts.import');
    Route::get('/contacts/sample-csv', [ContactController::class, 'sampleCsv'])->name('contacts.sample-csv');
    Route::get('/contacts/export-csv', [ContactController::class, 'exportCsv'])->name('contacts.export-csv');
    Route::post('/contacts/bulk', [ContactController::class, 'bulkAction'])->name('contacts.bulk');
    Route::put('/contacts/{contact}', [ContactController::class, 'update'])->name('contacts.update');
    Route::delete('/contacts/{contact}', [ContactController::class, 'destroy'])->name('contacts.destroy');
    Route::post('/tags', [ContactController::class, 'storeTag'])->name('tags.store');
    Route::delete('/tags/{tag}', [ContactController::class, 'destroyTag'])->name('tags.destroy');

    // Templates
    Route::get('/templates', [TemplateController::class, 'index'])->name('templates.index');
    Route::post('/templates/sync', [TemplateController::class, 'sync'])->name('templates.sync');
    Route::post('/templates', [TemplateController::class, 'store'])->name('templates.store');
    Route::delete('/templates/{template}', [TemplateController::class, 'destroy'])->name('templates.destroy');

    // Broadcast Campaigns & Reports
    Route::get('/campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
    Route::post('/campaigns', [CampaignController::class, 'store'])->name('campaigns.store');
    Route::get('/campaigns/{campaign}', [CampaignController::class, 'show'])->name('campaigns.show');
    Route::post('/campaigns/{campaign}/send-batch', [CampaignController::class, 'sendBatch'])->name('campaigns.send-batch');
    Route::post('/campaigns/{campaign}/stop', [CampaignController::class, 'stop'])->name('campaigns.stop');
    Route::post('/campaigns/{campaign}/retry-failed', [CampaignController::class, 'retryFailed'])->name('campaigns.retry');
    Route::get('/campaigns/{campaign}/export', [CampaignController::class, 'exportCsv'])->name('campaigns.export');

    // Chatbot, Auto-Replies & Flows
    Route::get('/chatbot', [ChatbotController::class, 'index'])->name('chatbot.index');
    Route::post('/chatbot/auto-replies', [ChatbotController::class, 'saveAutoReplies'])->name('chatbot.auto-replies');
    Route::post('/chatbot/rules', [ChatbotController::class, 'storeRule'])->name('chatbot.rules.store');
    Route::put('/chatbot/rules/{rule}', [ChatbotController::class, 'updateRule'])->name('chatbot.rules.update');
    Route::delete('/chatbot/rules/{rule}', [ChatbotController::class, 'destroyRule'])->name('chatbot.rules.destroy');
    Route::post('/chatbot/flows', [ChatbotController::class, 'storeFlow'])->name('chatbot.flows.store');
    Route::post('/chatbot/flows/{flow}/toggle', [ChatbotController::class, 'toggleFlow'])->name('chatbot.flows.toggle');
    Route::delete('/chatbot/flows/{flow}', [ChatbotController::class, 'destroyFlow'])->name('chatbot.flows.destroy');

    // Quick Replies (Canned Responses)
    Route::get('/quick-replies', [QuickReplyController::class, 'index'])->name('quick-replies.index');
    Route::post('/quick-replies', [QuickReplyController::class, 'store'])->name('quick-replies.store');
    Route::put('/quick-replies/{quickReply}', [QuickReplyController::class, 'update'])->name('quick-replies.update');
    Route::delete('/quick-replies/{quickReply}', [QuickReplyController::class, 'destroy'])->name('quick-replies.destroy');

    // Team & Agents
    Route::get('/team', [TeamController::class, 'index'])->name('team.index');
    Route::post('/team', [TeamController::class, 'store'])->name('team.store');
    Route::put('/team/{user}', [TeamController::class, 'update'])->name('team.update');
    Route::delete('/team/{user}', [TeamController::class, 'destroy'])->name('team.destroy');

    // API Keys & Webhook Logs
    Route::get('/developers', [DeveloperController::class, 'index'])->name('developers.index');
    Route::post('/developers/keys', [DeveloperController::class, 'storeKey'])->name('developers.keys.store');
    Route::post('/developers/keys/{apiKey}/revoke', [DeveloperController::class, 'revokeKey'])->name('developers.keys.revoke');
    Route::delete('/developers/keys/{apiKey}', [DeveloperController::class, 'destroyKey'])->name('developers.keys.destroy');
    Route::post('/developers/logs/clear', [DeveloperController::class, 'clearLogs'])->name('developers.logs.clear');

    // API & Settings
    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/sync-profile', [SettingsController::class, 'syncProfile'])->name('settings.sync-profile');
    Route::post('/settings/test-connection', [SettingsController::class, 'testConnection'])->name('settings.test');
});

// Meta WhatsApp Cloud API Webhook (public)
Route::get('/webhook/whatsapp', [WebhookController::class, 'verify'])->name('webhook.verify');
Route::post('/webhook/whatsapp', [WebhookController::class, 'handle'])
    ->withoutMiddleware([VerifyCsrfToken::class])
    ->name('webhook.handle');
