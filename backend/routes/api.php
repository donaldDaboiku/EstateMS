<?php

use App\Http\Controllers\Api\V1\AuthController;
use App\Http\Controllers\Api\V1\BillingController;
use App\Http\Controllers\Api\V1\BlockController;
use App\Http\Controllers\Api\V1\DashboardController;
use App\Http\Controllers\Api\V1\EstateController;
use App\Http\Controllers\Api\V1\InvoiceController;
use App\Http\Controllers\Api\V1\LeaseController;
use App\Http\Controllers\Api\V1\PropertyUnitController;
use App\Http\Controllers\Api\V1\TenantController;
use Illuminate\Support\Facades\Route;

Route::get('/ping', fn () => response()->json(['status' => 'API OK', 'version' => 'v1']));

Route::prefix('v1')->group(function () {
    Route::post('/auth/register', [AuthController::class, 'register']);
    Route::post('/auth/login', [AuthController::class, 'login']);

    Route::middleware(['auth:sanctum', 'org.context'])->group(function () {
        Route::get('/auth/me', [AuthController::class, 'me']);
        Route::post('/auth/logout', [AuthController::class, 'logout']);

        Route::get('/dashboard', DashboardController::class);
        Route::apiResource('estates', EstateController::class);

        Route::scopeBindings()->group(function () {
            Route::apiResource('estates.blocks', BlockController::class);
            Route::apiResource('estates.units', PropertyUnitController::class)->parameters(['units' => 'unit']);
        });

        Route::apiResource('tenants', TenantController::class);
        Route::apiResource('leases', LeaseController::class)->only(['index', 'store', 'show']);
        Route::post('/leases/{lease}/terminate', [LeaseController::class, 'terminate']);
        Route::get('/leases/{lease}/renew-test', [LeaseController::class, 'renewTest']);
        Route::post('/leases/{lease}/renew', [LeaseController::class, 'renew']);

        Route::apiResource('invoices', InvoiceController::class)->only(['index', 'show']);
        Route::post('/leases/{lease}/invoices', [InvoiceController::class, 'generate']);
        Route::post('/invoices/{invoice}/payments', [InvoiceController::class, 'recordPayment']);

        Route::get('/billing/plans', [BillingController::class, 'plans']);
        Route::get('/billing/subscription', [BillingController::class, 'subscription']);
        Route::post('/billing/checkout', [BillingController::class, 'checkout']);
        Route::post('/billing/verify', [BillingController::class, 'verify']);
    });
});
