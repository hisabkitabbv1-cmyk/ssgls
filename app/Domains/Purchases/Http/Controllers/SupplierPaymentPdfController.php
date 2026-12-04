<?php

// HisabKitab feature

namespace App\Domains\Purchases\Http\Controllers;

use App\Domains\Purchases\Application\SupplierPaymentReceiptService;
use App\Domains\Purchases\Models\SupplierPayment;
use App\Platform\Http\Controller;
use App\Platform\Pdf\Http\DocumentPdfAccess;
use Illuminate\Http\Request;

/**
 * Serves the receipt behind a supplier payment's hash, to a member of the
 * company who may view it — the supplier payment's mirror of the customer
 * payment's PDF.
 */
class SupplierPaymentPdfController extends Controller
{
    public function __construct(
        private readonly SupplierPaymentReceiptService $receipts,
    ) {}

    public function __invoke(Request $request, SupplierPayment $supplierPayment): mixed
    {
        DocumentPdfAccess::authorize($supplierPayment);

        if ($request->has('preview')) {
            return $this->receipts->getPdfData($supplierPayment);
        }

        $receipt = $this->receipts->getPdfData($supplierPayment)->output();

        return response($receipt, 200)
            ->header('Content-Type', 'application/pdf')
            ->header('Content-Disposition', sprintf('inline; filename="%s.pdf"', $supplierPayment->number));
    }
}
