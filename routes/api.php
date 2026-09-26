<?php

use App\Http\Controllers\Api\ActivationController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\ProjectController;
use Illuminate\Support\Facades\Route;

Route::post('/login', [AuthController::class, 'login']);

Route::post('/activate/{user}', [ActivationController::class, 'activate'])
    ->middleware('signed')
    ->name('client.activate');

Route::middleware('auth:sanctum')->group(function () {
    Route::post('/logout', [AuthController::class, 'logout']);
    Route::get('/user', [AuthController::class, 'me']);
    Route::patch('/user/password', [AuthController::class, 'updatePassword']);

    Route::get('/projects', [ProjectController::class, 'index']);
    Route::post('/projects', [ProjectController::class, 'store']);
    Route::patch('/projects/{project}', [ProjectController::class, 'update']);
    Route::delete('/projects/{project}', [ProjectController::class, 'destroy']);
    Route::post('/projects/{project}/adjustments', [\App\Http\Controllers\Api\AdjustmentController::class, 'store']);
    Route::get('/projects/{project}/adjustments', [\App\Http\Controllers\Api\AdjustmentController::class, 'index']);
    Route::patch('/adjustments/{adjustment}', [\App\Http\Controllers\Api\AdjustmentController::class, 'update']);
    Route::post('/projects/{project}/time-logs', [\App\Http\Controllers\Api\TimeLogController::class, 'store']);
    Route::get('/projects/{project}/profitability', [\App\Http\Controllers\Api\TimeLogController::class, 'showProfitability']);
    Route::post('/quotations/{quotation}/accept', [\App\Http\Controllers\Api\QuotationController::class, 'accept']);
    Route::post('/projects/{project}/start-development', [\App\Http\Controllers\Api\ProjectStatusController::class, 'startDevelopment']);
    Route::get('/projects/{project}/contract/download', [\App\Http\Controllers\Api\ContractController::class, 'download']);
    Route::get('/projects/{project}/invoice', [\App\Http\Controllers\Api\InvoiceController::class, 'show']);

    // Admin Routes
    Route::prefix('admin')->group(function () {
        Route::get('/dashboard', [\App\Http\Controllers\Api\Admin\DashboardController::class, 'index']);

        Route::post('/clients/{user}/reset-password', [\App\Http\Controllers\Api\Admin\ClientController::class, 'resetPassword']);
        Route::apiResource('clients', \App\Http\Controllers\Api\Admin\ClientController::class)->only(['index', 'store', 'update', 'destroy'])->parameters(['clients' => 'user']);

        Route::post('/team/{user}/reset-password', [\App\Http\Controllers\Api\Admin\TeamController::class, 'resetPassword']);
        Route::apiResource('team', \App\Http\Controllers\Api\Admin\TeamController::class)->only(['index', 'store', 'update', 'destroy'])->parameters(['team' => 'user']);
    });
});
