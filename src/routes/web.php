<?php

use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| Voicra Web Routes
|--------------------------------------------------------------------------
*/

// Public pages
Route::get('/', [\App\Http\Controllers\PricingController::class, 'welcome'])->name('home');
Route::get('/pricing', [\App\Http\Controllers\PricingController::class, 'index'])->name('pricing');
Route::get('/checkout/intent/{planSlug}/{period}', [\App\Http\Controllers\CheckoutIntentController::class, 'show'])->name('checkout.intent');
Route::view('/ethics', 'ethics')->name('ethics');

// Public checkout-intent: captures which plan/period a visitor wants before auth.
Route::get('/checkout/intent/{planSlug}/{period}', [\App\Http\Controllers\CheckoutIntentController::class, 'show'])->name('checkout.intent');

// Language switcher
Route::get('/locale/{locale}', function (string $locale, \Illuminate\Http\Request $request) {
    $supported = ['en', 'uz'];
    if (in_array($locale, $supported, true)) {
        $request->session()->put('locale', $locale);
        cookie()->queue('locale', $locale, 60 * 24 * 365);
    }
    return redirect($request->headers->get('referer') ?: '/');
})->name('locale.switch');

// Auth
Route::middleware('guest')->group(function () {
    Route::get('/login', \App\Livewire\Auth\Login::class)->name('login');
    Route::get('/register', \App\Livewire\Auth\Register::class)->name('register');
});

Route::post('/logout', function (\Illuminate\Http\Request $request) {
    \Illuminate\Support\Facades\Auth::logout();
    $request->session()->invalidate();
    $request->session()->regenerateToken();
    return redirect('/');
})->name('logout')->middleware('auth');

// Paddle webhook route is auto-registered by laravel/cashier-paddle
// at POST /paddle/webhook with signature verification middleware

Route::get('/voicra-admin/invitations/{invitation}/{token}', [\App\Http\Controllers\AdminInvitationController::class, 'show'])
    ->name('admin.invitation.accept');

Route::post('/voicra-admin/invitations/{invitation}/{token}', [\App\Http\Controllers\AdminInvitationController::class, 'accept'])
    ->name('admin.invitation.accept.post');

// Authenticated Livewire pages
Route::middleware(['auth', 'verified'])->group(function () {
    // Dashboard
    Route::get('/dashboard', \App\Livewire\PersonaDashboard::class)->name('dashboard');

    // Onboarding wizard
    Route::get('/onboarding/create', \App\Livewire\Onboarding\CreateMemorial::class)->name('onboarding.create');
    Route::get('/onboarding/{personaId}/voice', \App\Livewire\Onboarding\ShareVoice::class)->name('onboarding.voice');
    Route::get('/onboarding/{personaId}/words', \App\Livewire\Onboarding\ShareWords::class)->name('onboarding.words');
    Route::get('/onboarding/{personaId}/consent', \App\Livewire\Onboarding\ConsentEthics::class)->name('onboarding.consent');
    Route::get('/onboarding/{personaId}/building', \App\Livewire\Onboarding\BuildingMemorial::class)->name('onboarding.building');

    // Conversation
    Route::get('/chat/{personaId}', \App\Livewire\ConversationChat::class)->name('chat');

    // Voice Conversations
    Route::get('/conversations', \App\Livewire\Conversations\ConversationIndex::class)->name('conversations.index');
    Route::get('/conversations/{conversationId}', \App\Livewire\Conversations\ConversationShow::class)->name('conversations.show');
    
    // Settings
    Route::get('/settings', \App\Livewire\Settings\SettingsPage::class)->name('settings.index');
    Route::get('/billing/checkout', [\App\Http\Controllers\CheckoutIntentController::class, 'launch'])->name('billing.checkout');

    // Billing checkout launch — reads stored checkout intent and fires Paddle overlay.
    Route::get('/billing/checkout', [\App\Http\Controllers\CheckoutIntentController::class, 'launch'])->name('billing.checkout');

    // Audio proxy — streams audio from Minio through Laravel (browser can't reach minio:9000)
    Route::get('/audio-stream/{messageId}', [\App\Http\Controllers\ConversationController::class, 'audioStream'])->name('audio.stream');

    // Voice pipeline polling endpoints
    Route::get('/voice/progress/{personaId}', [\App\Http\Controllers\ProgressController::class, 'cloneProgress'])->name('voice.progress');
    Route::get('/voice/enhance/{personaId}', [\App\Http\Controllers\ProgressController::class, 'enhanceStatus'])->name('voice.enhance.status');

    // Proxy media (images, avatars) to avoid exposing MinIO or dealing with mismatched signatures
    Route::get('/media/{path}', [\App\Http\Controllers\MediaController::class, 'stream'])
        ->where('path', '.*')
        ->name('media.stream');
});
