<?php

use App\Platform\Http\Controllers\Api;
use App\Platform\Http\Middleware\AuthenticateLicense;
use App\Platform\Http\Middleware\EnsurePlatformEnabled;
use Illuminate\Support\Facades\Route;

/*
 * API de la plateforme pour les sites GeniusPress (/api/platform/v1), sans session ni cookie.
 * Authentification par clé de licence : « Authorization: Bearer gpl_… ».
 */
Route::middleware(EnsurePlatformEnabled::class)->name('platform.api.')->group(function () {
    Route::get('/catalog/prices', [Api\AccountController::class, 'prices'])->middleware('throttle:60,1')->name('prices');
    Route::post('/payments/{gateway}/webhook', Api\WebhookController::class)->middleware('throttle:120,1')->where('gateway', '[a-z0-9_-]{2,30}')->name('webhook');

    // Connexion d'un site au compte client (code à usage unique + secret du site), déconnexion.
    Route::post('/connect/token', [Api\ConnectController::class, 'token'])->middleware('throttle:20,1')->name('connect.token');
    Route::delete('/license', [Api\ConnectController::class, 'disconnect'])->middleware(['throttle:20,1', AuthenticateLicense::class])->name('connect.disconnect');

    Route::get('/account', [Api\AccountController::class, 'show'])->middleware(['throttle:60,1', AuthenticateLicense::class])->name('account');
    Route::post('/ai/messages', [Api\RelayController::class, 'messages'])->middleware(['throttle:platform-relay', AuthenticateLicense::class])->name('ai');
    Route::get('/templates/{template}/download', [Api\AccountController::class, 'template'])->middleware(['throttle:30,1', AuthenticateLicense::class])->name('template');
});
