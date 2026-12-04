<?php

// HisabKitab feature
use App\Domains\Purchases\Http\Controllers\SupplierPaymentPdfController;
use Illuminate\Support\Facades\Route;

Route::get('/supplier-payments/pdf/{supplierPayment:unique_hash}', SupplierPaymentPdfController::class);
