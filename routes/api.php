<?php

use App\Http\Controllers\Api\V1\WhatsAppApiController;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::post('/messages/send-text', [WhatsAppApiController::class, 'sendText']);
    Route::post('/messages/send-template', [WhatsAppApiController::class, 'sendTemplate']);
    Route::post('/contacts', [WhatsAppApiController::class, 'upsertContact']);
});
