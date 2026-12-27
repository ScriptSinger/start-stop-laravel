<?php

use App\Http\Controllers\Api\BatterySelectionController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\TelegramWebhookController;
use App\Http\Middleware\AuthenticateCatalog;
use Illuminate\Support\Facades\Route;

Route::post('/telegram/webhook', TelegramWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('telegram.webhook');

Route::prefix('v1')->middleware(['throttle:60,1,catalog', AuthenticateCatalog::class])->group(function (): void {
    Route::get('products', [CatalogController::class, 'index'])->name('catalog.products');
    Route::get('products/{id}', [CatalogController::class, 'show'])->whereNumber('id')->name('catalog.product');
    Route::get('batteries', BatterySelectionController::class)->name('catalog.batteries');
    Route::get('services', [CatalogController::class, 'services'])->name('catalog.services');
});
