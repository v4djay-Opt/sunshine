<?php

use App\Http\Controllers\Web\WebAuthController;
use App\Http\Controllers\Web\WebBillingAdjustmentController;
use App\Http\Controllers\Web\WebClientAccountController;
use App\Http\Controllers\Web\WebClientDashboardController;
use App\Http\Controllers\Web\WebClientPortalController;
use App\Http\Controllers\Web\WebClientRechargeHistoryController;
use App\Http\Controllers\Web\WebDashboardController;
use App\Http\Controllers\Web\WebMetaConnectionController;
use App\Http\Controllers\Web\WebSystemResetController;
use App\Enums\UserRole;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;

Route::get('/', function (Request $request) {
    if (! $request->user()) {
        return redirect()->route('login');
    }

    return $request->user()->role === UserRole::Client
        ? redirect()->route('client.portal')
        : redirect()->route('admin.dashboard');
});

Route::middleware('guest')->group(function (): void {
    Route::get('/login', [WebAuthController::class, 'create'])->name('login');
    Route::post('/login', [WebAuthController::class, 'store'])->middleware('throttle:5,1')->name('login.store');
});

Route::middleware('auth')->post('/logout', [WebAuthController::class, 'destroy'])->name('logout');
Route::middleware(['auth', 'role:client'])->get('/portal', WebClientPortalController::class)->name('client.portal');
Route::middleware(['auth', 'role:client'])->get('/portal/recharges', WebClientRechargeHistoryController::class)->name('client.recharges');

Route::middleware(['auth', 'role:admin'])->group(function (): void {
    Route::get('/admin', WebClientDashboardController::class)->name('admin.dashboard');
    Route::get('/admin/campaigns', WebDashboardController::class)->name('admin.campaigns.index');
    Route::get('/admin/clients', [WebClientAccountController::class, 'index'])->name('admin.clients.index');
    Route::get('/admin/clients/{project}', [WebClientAccountController::class, 'show'])->name('admin.clients.show');

    Route::middleware('role:admin')->group(function (): void {
        Route::get('/admin/facebook', [WebMetaConnectionController::class, 'edit'])->name('admin.facebook.edit');
        Route::put('/admin/facebook', [WebMetaConnectionController::class, 'update'])->name('admin.facebook.update');
        Route::put('/admin/facebook/accounts/{account}', [WebMetaConnectionController::class, 'mapAccount'])->name('admin.facebook.accounts.map');
        Route::post('/admin/facebook/accounts/{account}/sync', [WebMetaConnectionController::class, 'syncNow'])->name('admin.facebook.accounts.sync');
        Route::get('/admin/system-reset', [WebSystemResetController::class, 'edit'])->name('admin.system-reset.edit');
        Route::delete('/admin/system-reset', [WebSystemResetController::class, 'destroy'])->name('admin.system-reset.destroy');
        Route::post('/admin/clients', [WebClientAccountController::class, 'store'])->name('admin.clients.store');
        Route::put('/admin/clients/{project}/status', [WebClientAccountController::class, 'toggleStatus'])->name('admin.clients.status');
        Route::delete('/admin/clients/{project}', [WebClientAccountController::class, 'destroy'])->name('admin.clients.destroy');
        Route::get('/admin/recharges', [WebClientAccountController::class, 'rechargeForm'])->name('admin.recharges.create');
        Route::put('/admin/campaigns/{campaign}/client', [WebClientAccountController::class, 'assignCampaign'])->name('admin.campaigns.client.update');
        Route::post('/admin/clients/{project}/recharges', [WebClientAccountController::class, 'recharge'])->name('admin.clients.recharge');
        Route::post('/admin/clients/{project}/users', [WebClientAccountController::class, 'createClientUser'])->name('admin.clients.users.store');
        Route::put('/admin/client-users/{user}', [WebClientAccountController::class, 'updateClientUser'])->name('admin.client-users.update');
        Route::get('/admin/campaigns/{campaign}/billing', [WebBillingAdjustmentController::class, 'edit'])
            ->name('admin.campaigns.billing.edit');
        Route::post('/admin/campaigns/{campaign}/billing/preview', [WebBillingAdjustmentController::class, 'preview'])
            ->name('admin.campaigns.billing.preview');
        Route::put('/admin/campaigns/{campaign}/billing', [WebBillingAdjustmentController::class, 'update'])
            ->name('admin.campaigns.billing.update');
    });
});
