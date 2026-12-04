<?php

use App\Domains\Sales\Http\Controllers\Company\ConsignmentLookupController;
use App\Domains\Sales\Http\Controllers\Company\EstimatesController;
use App\Domains\Sales\Http\Controllers\Company\EstimateTemplatesController;
use App\Domains\Sales\Http\Controllers\Company\InvoiceRemindersController;
use App\Domains\Sales\Http\Controllers\Company\InvoicesController;
use App\Domains\Sales\Http\Controllers\Company\InvoiceTemplatesController;
use App\Domains\Sales\Http\Controllers\Company\LorryPartyProfileController;
use App\Domains\Sales\Http\Controllers\Company\LrDispatchController;
use App\Domains\Sales\Http\Controllers\Company\LrDocumentsController;
use App\Domains\Sales\Http\Controllers\Company\RecurringInvoiceController;
use App\Domains\Sales\Http\Controllers\Company\RecurringInvoiceFrequencyController;
use App\Domains\Sales\Http\Controllers\Company\ReminderSettingsController;
use App\Domains\Sales\Http\Controllers\Company\SerialNumberController;
use Illuminate\Support\Facades\Route;

Route::get('/next-number', [SerialNumberController::class, 'nextNumber']);
Route::get('/number-placeholders', [SerialNumberController::class, 'placeholders']);

// Hisabkitabb feature v1 changes — the lorry party profiles the challan
// form auto-fills the Owner, Driver, and Broker details from. Write
// endpoints create or update a profile, linking (or creating) the real
// customer record behind the party.
Route::get('/lorry-party-profiles', [LorryPartyProfileController::class, 'index']);
Route::post('/lorry-party-profiles', [LorryPartyProfileController::class, 'store']);
Route::put('/lorry-party-profiles/{profileId}', [LorryPartyProfileController::class, 'update']);

// Hisabkitabb feature v1 changes — consignment lines already booked on LR
// receipts, for the invoice receipt form's consignment-number autofill.
Route::get('/consignments/lookup', [ConsignmentLookupController::class, 'lookup']);

// Hisabkitabb v1 — the LR dispatch board: read only, stages follow the records.
Route::get('/lr-dispatch/board', [LrDispatchController::class, 'index']);

Route::get('/invoices/{invoice}/send/preview', [InvoicesController::class, 'sendPreview']);
Route::post('/invoices/{invoice}/send', [InvoicesController::class, 'send']);
Route::post('/invoices/{invoice}/clone', [InvoicesController::class, 'clone']);
Route::post('/invoices/{invoice}/convert-to-estimate', [InvoicesController::class, 'convertToEstimate']);
Route::post('/invoices/{invoice}/credit-note', [InvoicesController::class, 'createCreditNote']);
Route::post('/invoices/{invoice}/status', [InvoicesController::class, 'changeStatus']);
// Related Documents for one LR receipt: its chain and its proof of delivery.
Route::get('/invoices/{invoice}/related-documents', [LrDocumentsController::class, 'show']);
Route::post('/invoices/{invoice}/pod', [LrDocumentsController::class, 'storePod']);
Route::get('/invoices/{invoice}/pod/{media}', [LrDocumentsController::class, 'showPod'])->whereNumber('media');
Route::delete('/invoices/{invoice}/pod/{media}', [LrDocumentsController::class, 'destroyPod'])->whereNumber('media');
Route::get('/invoices/{invoice}/reminders', [InvoiceRemindersController::class, 'show']);
Route::post('/invoices/{invoice}/reminders', [InvoiceRemindersController::class, 'store']);
Route::put('/invoices/{invoice}/reminders', [InvoiceRemindersController::class, 'update']);
Route::get('/company/payment-reminders', [ReminderSettingsController::class, 'show']);
Route::put('/company/payment-reminders', [ReminderSettingsController::class, 'update']);

// Two collection-level endpoints that are not resource verbs. Both are
// declared ahead of the resource, so neither literal segment can ever be
// read as an {invoice} key.
Route::prefix('invoices')->group(function (): void {
    Route::post('delete', [InvoicesController::class, 'delete']);
    Route::get('templates', InvoiceTemplatesController::class);
});
Route::apiResources(['invoices' => InvoicesController::class]);

// Recurring templates: first the fixed cron presets the editor offers, then
// the same bulk-delete-before-the-resource ordering.
Route::get('recurring-invoice-frequency', RecurringInvoiceFrequencyController::class);
Route::post('recurring-invoices/delete', [RecurringInvoiceController::class, 'delete']);
Route::post('recurring-invoices/{recurringInvoice}/actions', [RecurringInvoiceController::class, 'action']);
// Schedules are deleted in bulk through recurring-invoices/delete.
Route::apiResource('recurring-invoices', RecurringInvoiceController::class)->except('destroy');

Route::get('/estimates/{estimate}/send/preview', [EstimatesController::class, 'sendPreview']);
Route::post('/estimates/{estimate}/send', [EstimatesController::class, 'send']);
Route::post('/estimates/{estimate}/clone', [EstimatesController::class, 'clone']);
Route::post('/estimates/{estimate}/status', [EstimatesController::class, 'changeStatus']);
Route::post('/estimates/{estimate}/convert-to-invoice', [EstimatesController::class, 'convertToInvoice']);

// As for invoices, ahead of the resource — here the templates listing comes
// first, which is the order this file has always used for offers.
Route::prefix('estimates')->group(function (): void {
    Route::get('templates', EstimateTemplatesController::class);
    Route::post('delete', [EstimatesController::class, 'delete']);
});
Route::apiResources(['estimates' => EstimatesController::class]);
