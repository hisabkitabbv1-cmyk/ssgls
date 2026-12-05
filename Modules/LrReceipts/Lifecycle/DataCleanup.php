<?php

declare(strict_types=1);

namespace Modules\LrReceipts\Lifecycle;

use Illuminate\Support\Facades\Storage;
use InvoiceShelf\Modules\Contracts\DataCleanup as DataCleanupContract;

/**
 * Removes the module's published PDF templates and any module data when the
 * host asks to remove module data. Receipt documents themselves are invoices
 * in the host tables, so they are not deleted here — a document someone billed
 * survives an uninstall.
 */
final class DataCleanup implements DataCleanupContract
{
    /** The receipt PDF templates the module publishes on boot. */
    private const PDF_TEMPLATES = [
        'invoice' => ['invoice_receipt.blade.php', 'lorry_receipt.blade.php', 'lr_receipt.blade.php'],
        'reports' => ['sales-lr.blade.php'],
    ];

    public function cleanup(): void
    {
        $disk = Storage::disk('pdf_templates');

        foreach (self::PDF_TEMPLATES as $kind => $templates) {
            foreach ($templates as $template) {
                $disk->delete($kind.'/'.$template);
            }
        }
    }
}
