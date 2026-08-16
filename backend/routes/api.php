<?php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\BillingSettingsController;
use App\Http\Controllers\Api\CalculationPreviewController;
use App\Http\Controllers\Api\CampaignIndexController;
use App\Http\Controllers\Api\CampaignShowController;
use App\Http\Controllers\Api\ClientWalletController;
use App\Http\Controllers\Api\DashboardSummaryController;
use App\Http\Controllers\Api\MetaSyncController;
use App\Http\Controllers\Api\PaymentController;
use App\Http\Controllers\Api\SyncStatusController;
use Illuminate\Support\Facades\Route;

Route::get('/health', fn () => response()->json([
    'success' => true,
    'data' => ['status' => 'ok'],
    'message' => null,
    'meta' => [],
]));

Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:5,1');

Route::middleware('auth:sanctum')->group(function (): void {
    Route::get('/user', [AuthController::class, 'me']);
    Route::post('/logout', [AuthController::class, 'logout']);

    Route::get('/dashboard/summary', DashboardSummaryController::class);
    Route::get('/campaigns', CampaignIndexController::class);
    Route::get('/campaigns/{campaign}', CampaignShowController::class);
    Route::get('/client/wallet', ClientWalletController::class)->middleware('role:client');

    Route::post('/campaigns/{campaign}/calculation-preview', CalculationPreviewController::class)
        ->middleware('role:admin,billing_operator');
    Route::put('/campaigns/{campaign}/billing-settings', BillingSettingsController::class)
        ->middleware('role:admin,billing_operator');

    Route::get('/payments', [PaymentController::class, 'index']);
    Route::post('/payments', [PaymentController::class, 'store'])
        ->middleware('role:admin,billing_operator');
    Route::post('/payments/{payment}/void', [PaymentController::class, 'voidPayment'])
        ->middleware('role:admin');

    Route::post('/meta/sync', [MetaSyncController::class, 'store'])
        ->middleware('role:admin');
    Route::get('/sync-status', [SyncStatusController::class, 'index']);
});
