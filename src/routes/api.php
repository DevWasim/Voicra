<?php

use App\Http\Controllers\AudioSampleController;
use App\Http\Controllers\ChatExportController;
use App\Http\Controllers\ConversationController;
use App\Http\Controllers\OnboardingController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\PersonaController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Voicra API Routes
|--------------------------------------------------------------------------
| All routes require Sanctum authentication unless noted.
*/

Route::middleware('auth')->group(function () {

    // ─── Personas ───────────────────────────────────────
    Route::post('/personas', [PersonaController::class, 'store']);
    Route::get('/personas/{id}/status', [PersonaController::class, 'status']);
    Route::post('/personas/{id}/manual-memories', [PersonaController::class, 'storeManualMemories']);
    Route::delete('/personas/{id}', [PersonaController::class, 'destroy']);

    // ─── Audio Samples ──────────────────────────────────
    Route::post('/personas/{id}/audio-samples', [AudioSampleController::class, 'store']);

    // ─── Chat Exports (WhatsApp / Messenger) ────────────
    Route::post('/personas/{id}/chat-exports', [ChatExportController::class, 'store']);

    // ─── Onboarding ─────────────────────────────────────
    Route::post('/personas/{id}/consent', [OnboardingController::class, 'submitConsent']);
    Route::post('/personas/{id}/build', [OnboardingController::class, 'startBuild']);
    Route::post('/personas/{id}/finalize', [OnboardingController::class, 'finalize']);

    // ─── Conversations ──────────────────────────────────
    // --- Payment ---
    Route::post('/checkout/session', [PaymentController::class, 'createCheckoutSession']);
    Route::post('/billing/portal', [PaymentController::class, 'portal']);

    Route::post('/conversations', [ConversationController::class, 'store']);
    Route::post('/conversations/{id}/messages', [ConversationController::class, 'sendMessage']);
    Route::get('/conversations/{id}/audio/{messageId}', [ConversationController::class, 'audioUrl']);
    Route::get('/conversations/{id}/audio/{messageId}/stream', [ConversationController::class, 'audioStream']);

    // ─── Live Call ──────────────────────────────────────
    Route::post('/live-call/start', [\App\Http\Controllers\LiveCallController::class, 'start']);
    Route::post('/live-call/speech-chunk', [\App\Http\Controllers\LiveCallController::class, 'speechChunk']);
    Route::post('/live-call/speech-text', [\App\Http\Controllers\LiveCallController::class, 'speechText']);
    Route::post('/live-call/interrupted', [\App\Http\Controllers\LiveCallController::class, 'interrupted']);
    Route::post('/live-call/save', [\App\Http\Controllers\LiveCallController::class, 'save']);
});
