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

    // The LR dispatch board: read only, stages follow the records.
    Route::get('/lr-dispatch/board', [LrDispatchController::class, 'index']);

    // Related documents for one LR receipt: its chain and its proof of delivery.
    Route::get('/invoices/{invoice}/related-documents', [LrDocumentsController::class, 'show']);
    Route::post('/invoices/{invoice}/pod', [LrDocumentsController::class, 'storePod']);
    Route::get('/invoices/{invoice}/pod/{media}', [LrDocumentsController::class, 'showPod'])->whereNumber('media');
    Route::delete('/invoices/{invoice}/pod/{media}', [LrDocumentsController::class, 'destroyPod'])->whereNumber('media');
});
