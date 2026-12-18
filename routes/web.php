<?php

use App\Http\Controllers\AuthController;
use App\Http\Controllers\CampaignController;
use App\Http\Controllers\ChatbotController;
use App\Http\Controllers\ContactController;
use App\Http\Controllers\DashboardController;
use App\Http\Controllers\InboxController;
use App\Http\Controllers\SettingsController;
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

    Route::get('/inbox', [InboxController::class, 'index'])->name('inbox.index');
    Route::post('/inbox/{contact}/send-text', [InboxController::class, 'sendText'])->name('inbox.send-text');
    Route::post('/inbox/{contact}/send-template', [InboxController::class, 'sendTemplate'])->name('inbox.send-template');
    Route::get('/inbox/{contact}/poll', [InboxController::class, 'pollMessages'])->name('inbox.poll');

    Route::get('/contacts', [ContactController::class, 'index'])->name('contacts.index');
    Route::post('/contacts', [ContactController::class, 'store'])->name('contacts.store');
    Route::put('/contacts/{contact}', [ContactController::class, 'update'])->name('contacts.update');
    Route::delete('/contacts/{contact}', [ContactController::class, 'destroy'])->name('contacts.destroy');

    Route::get('/templates', [TemplateController::class, 'index'])->name('templates.index');
    Route::post('/templates/sync', [TemplateController::class, 'sync'])->name('templates.sync');
    Route::post('/templates', [TemplateController::class, 'store'])->name('templates.store');
    Route::delete('/templates/{template}', [TemplateController::class, 'destroy'])->name('templates.destroy');

    Route::get('/campaigns', [CampaignController::class, 'index'])->name('campaigns.index');
    Route::post('/campaigns', [CampaignController::class, 'store'])->name('campaigns.store');

    Route::get('/chatbot', [ChatbotController::class, 'index'])->name('chatbot.index');
    Route::post('/chatbot/auto-replies', [ChatbotController::class, 'saveAutoReplies'])->name('chatbot.auto-replies');
    Route::post('/chatbot/rules', [ChatbotController::class, 'storeRule'])->name('chatbot.rules.store');
    Route::put('/chatbot/rules/{rule}', [ChatbotController::class, 'updateRule'])->name('chatbot.rules.update');
    Route::delete('/chatbot/rules/{rule}', [ChatbotController::class, 'destroyRule'])->name('chatbot.rules.destroy');

    Route::get('/settings', [SettingsController::class, 'index'])->name('settings.index');
    Route::post('/settings', [SettingsController::class, 'update'])->name('settings.update');
    Route::post('/settings/sync-profile', [SettingsController::class, 'syncProfile'])->name('settings.sync-profile');
});

// Meta WhatsApp Cloud API Webhook (public)
Route::get('/webhook/whatsapp', [WebhookController::class, 'verify'])->name('webhook.verify');
Route::post('/webhook/whatsapp', [WebhookController::class, 'handle'])
    ->withoutMiddleware([VerifyCsrfToken::class])
    ->name('webhook.handle');
