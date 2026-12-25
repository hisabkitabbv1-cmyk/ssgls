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
use Modules\LrReceipts\Http\Controllers\LorryPartyProfileController;
use Modules\LrReceipts\Http\Controllers\LrDispatchController;
use Modules\LrReceipts\Http\Controllers\LrDocumentsController;
use Modules\LrReceipts\Http\Controllers\LrTrackingController;
use Modules\LrReceipts\Http\Controllers\LrWorkspaceController;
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
});
