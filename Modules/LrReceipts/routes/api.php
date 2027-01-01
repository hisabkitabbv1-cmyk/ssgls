<?php

/*
// HisabKitab feature — the module's HTTP surface.
//
// Every route sits behind the host stack: `api` gives the API group, `company`
// puts the active company on the request as the `company` header, `bouncer`
// scopes permissions to it, and each action then checks its own module
// ability. The paths are the ones the LR feature has always used, so the
// existing frontend keeps working during the move; the plan is to re-path
// them under the `lr-receipts` slug once the module pages serve the screens.
 */

use Illuminate\Support\Facades\Route;
use Modules\LrReceipts\Http\Controllers\ConsignmentLookupController;
use Modules\LrReceipts\Http\Controllers\DeliveryController;
use Modules\LrReceipts\Http\Controllers\DispatchOperationsController;
use Modules\LrReceipts\Http\Controllers\LorryPartyProfileController;
use Modules\LrReceipts\Http\Controllers\LrDispatchController;
use Modules\LrReceipts\Http\Controllers\LrDocumentsController;
use Modules\LrReceipts\Http\Controllers\LrTrackingController;
use Modules\LrReceipts\Http\Controllers\LrWorkspaceController;
use Modules\LrReceipts\Http\Controllers\TripController;
use Modules\LrReceipts\Http\Controllers\TripFinanceReportController;
use Modules\LrReceipts\Http\Controllers\TripTrackingController;
use Modules\LrReceipts\Http\Controllers\VehicleController;
use Modules\LrReceipts\Http\Middleware\CompanyModuleEnabled;

Route::prefix('api/v1')->middleware(['api', 'auth:sanctum', 'company', 'bouncer', CompanyModuleEnabled::class])->group(function (): void {
    // The lorry party profiles the challan form auto-fills the Owner, Driver
    // and Broker details from. Write endpoints create or update a profile,
    // linking (or creating) the real customer record behind the party.
    Route::get('/lorry-party-profiles', [LorryPartyProfileController::class, 'index']);
    Route::post('/lorry-party-profiles', [LorryPartyProfileController::class, 'store']);
    Route::put('/lorry-party-profiles/{profileId}', [LorryPartyProfileController::class, 'update']);

    // Consignment lines already booked on LR receipts, for the invoice
    // receipt form's consignment-number autofill.
    Route::get('/consignments/lookup', [ConsignmentLookupController::class, 'lookup']);

    // The LR dispatch board and its operational/trip/financial workspace.
    Route::get('/lr-dispatch/board', [LrDispatchController::class, 'index']);
    Route::get('/lr-dispatch/workspace', [LrWorkspaceController::class, 'index']);
    Route::get('/lr-dispatch/lrs/{invoice}', [LrWorkspaceController::class, 'show'])->whereNumber('invoice');
    Route::put('/lr-dispatch/lrs/{invoice}/follow-up', [LrWorkspaceController::class, 'followUp'])->whereNumber('invoice');

    // Live vehicle tracking is attached to a Lorry trip; linked LRs share it.
    Route::get('/lr-tracking/live', [LrTrackingController::class, 'index']);
    Route::get('/lr-tracking/devices', [LrTrackingController::class, 'devices']);
    Route::post('/lr-tracking/devices', [LrTrackingController::class, 'storeDevice']);
    Route::get('/lr-tracking/lrs/{lr}', [LrTrackingController::class, 'showLr'])->whereNumber('lr');
    Route::get('/lr-tracking/lorries/{lorry}/history', [LrTrackingController::class, 'history'])->whereNumber('lorry');
    Route::post('/lr-tracking/lorries/{lorry}/start', [LrTrackingController::class, 'start'])->whereNumber('lorry');
    Route::post('/lr-tracking/lorries/{lorry}/stop', [LrTrackingController::class, 'stop'])->whereNumber('lorry');

    // Related documents for one LR receipt: its chain and its proof of delivery.
    Route::get('/invoices/{invoice}/related-documents', [LrDocumentsController::class, 'show']);
    Route::post('/invoices/{invoice}/pod', [LrDocumentsController::class, 'storePod']);
    Route::get('/invoices/{invoice}/pod/{media}', [LrDocumentsController::class, 'showPod'])->whereNumber('media');
    Route::post('/invoices/{invoice}/pod/{media}/review', [LrDocumentsController::class, 'reviewPod'])->whereNumber('media');
    Route::delete('/invoices/{invoice}/pod/{media}', [LrDocumentsController::class, 'destroyPod'])->whereNumber('media');

    Route::prefix('lr-receipts')->group(function (): void {
        Route::get('/dispatch/board', [DispatchOperationsController::class, 'board']);
        Route::get('/lrs/eligible', [DispatchOperationsController::class, 'eligible']);
        Route::get('/vehicles', [VehicleController::class, 'index']);
        Route::post('/vehicles', [VehicleController::class, 'store']);
        Route::patch('/vehicles/{vehicle}', [VehicleController::class, 'update'])->whereNumber('vehicle');
        Route::get('/trips', [TripController::class, 'index']);
        Route::post('/trips', [TripController::class, 'store']);
        Route::get('/trips/{trip}', [TripController::class, 'show'])->whereNumber('trip');
        Route::get('/trips/{trip}/lrs', [TripController::class, 'cards'])->whereNumber('trip');
        Route::get('/trips/{trip}/hisabkitabb', [TripController::class, 'hisabkitabb'])->whereNumber('trip');
        Route::get('/trips/{trip}/finance-report', TripFinanceReportController::class)->whereNumber('trip');
        Route::patch('/trips/{trip}', [TripController::class, 'update'])->whereNumber('trip');
        Route::post('/trips/{trip}/dispatch', [TripController::class, 'dispatchTrip'])->whereNumber('trip');
        Route::post('/trips/{trip}/complete', [TripController::class, 'complete'])->whereNumber('trip');
        Route::post('/trips/{trip}/cancel', [TripController::class, 'cancel'])->whereNumber('trip');
        Route::put('/trips/{trip}/stops', [TripController::class, 'stops'])->whereNumber('trip');
        Route::post('/trips/{trip}/assignments', [TripController::class, 'assignments'])->whereNumber('trip');
        Route::get('/trips/{trip}/lorry-prefill', [TripController::class, 'lorryPrefill'])->whereNumber('trip');
        Route::get('/trips/{trip}/lorry-details', [TripController::class, 'lorryDetails'])->whereNumber('trip');
        Route::post('/trips/{trip}/expenses', [TripController::class, 'storeExpense'])->whereNumber('trip');
        Route::post('/stops/{stop}/arrive', [DeliveryController::class, 'arrive'])->whereNumber('stop');
        Route::post('/stops/{stop}/deliver', [DeliveryController::class, 'bulk'])->whereNumber('stop');
        Route::get('/lrs/{lr}/journey', [DeliveryController::class, 'journey'])->whereNumber('lr');
        Route::post('/lrs/{lr}/transfers', [DeliveryController::class, 'transfer'])->whereNumber('lr');
        Route::post('/journey-legs/{leg}/delivery', [DeliveryController::class, 'record'])->whereNumber('leg');
        Route::post('/journey-legs/{leg}/exception', [DeliveryController::class, 'exception'])->whereNumber('leg');
        Route::get('/tracking/live', [TripTrackingController::class, 'live']);
        Route::get('/trips/{trip}/tracking', [TripTrackingController::class, 'show'])->whereNumber('trip');
        Route::post('/trips/{trip}/tracking/start', [TripTrackingController::class, 'start'])->whereNumber('trip');
        Route::post('/trips/{trip}/tracking/stop', [TripTrackingController::class, 'stop'])->whereNumber('trip');
        Route::get('/trips/{trip}/tracking/history', [TripTrackingController::class, 'history'])->whereNumber('trip');
    });
});
