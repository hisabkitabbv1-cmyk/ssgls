<?php

use App\Domains\Sales\Http\Controllers\CustomerPortal\AcceptEstimateController;
use App\Domains\Sales\Http\Controllers\CustomerPortal\EstimatesController;
use App\Domains\Sales\Http\Controllers\CustomerPortal\InvoicesController;
use App\Domains\Sales\Http\Controllers\CustomerPortal\LrReceiptsController;
use Illuminate\Support\Facades\Route;

Route::get('invoices', [InvoicesController::class, 'index']);
Route::get('invoices/{id}', [InvoicesController::class, 'show']);
Route::get('lr-receipts', [LrReceiptsController::class, 'index']);
Route::get('lr-receipts/tracking', [LrReceiptsController::class, 'tracking'])->middleware('throttle:20,1');
Route::get('lr-receipts/{id}', [LrReceiptsController::class, 'show']);
Route::post('lr-receipts/{id}/pod', [LrReceiptsController::class, 'storePod'])->middleware('throttle:10,1');
Route::get('lr-receipts/{id}/pod/{media}', [LrReceiptsController::class, 'showPod'])->whereNumber('media');
Route::post('/estimate/{estimate}/status', AcceptEstimateController::class);
Route::get('estimates', [EstimatesController::class, 'index']);
Route::get('estimates/{id}', [EstimatesController::class, 'show']);
