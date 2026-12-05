<?php

declare(strict_types=1);

namespace Modules\LrReceipts\Providers;

use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Storage;
use InvoiceShelf\Modules\Contracts\DataCleanup;
use InvoiceShelf\Modules\Support\ModuleServiceProvider;
use Modules\LrReceipts\Lifecycle\DataCleanup as LrReceiptsDataCleanup;
use Modules\LrReceipts\Support\ModuleRegistration;

/**
 * HisabKitab receipt documents module: invoice receipts, LR receipts, lorry
 * receipts, party profiles, proofs of delivery and the LR dispatch board.
 */
class LrReceiptsServiceProvider extends ModuleServiceProvider
{
    protected string $name = 'LrReceipts';

    protected string $nameLower = 'lr-receipts';

    public function register(): void
    {
        parent::register();

        $this->app->bind(DataCleanup::class, fn (Application $app): DataCleanup => new LrReceiptsDataCleanup);
    }

    public function boot(): void
    {
        parent::boot();

        $modulePath = module_path($this->name);

        ModuleRegistration::register($modulePath);

        $this->loadRoutesFrom($modulePath.'/routes/api.php');

        // Receipt PDF templates live with the module and are published to the
        // host's pdf_templates disk, where GeneratesPdfTrait / resolveView
        // look them up. Publishing on boot keeps an updated blade one deploy
        // away without touching host files.
        $this->publishPdfTemplates($modulePath, 'invoice', [
            'invoice_receipt.blade.php',
            'lorry_receipt.blade.php',
            'lr_receipt.blade.php',
        ]);

        $this->publishPdfTemplates($modulePath, 'reports', [
            'sales-lr.blade.php',
        ]);
    }

    /**
     * Copy the module's PDF templates into the host pdf_templates disk.
     *
     * The disk's root (storage/app/templates/pdf by configuration) is the one
     * place resolveView() and the template picker both read, so the publish
     * goes through the disk rather than a hard-coded path.
     *
     * @param  list<string>  $templates
     */
    private function publishPdfTemplates(string $modulePath, string $kind, array $templates): void
    {
        $disk = Storage::disk('pdf_templates');

        foreach ($templates as $template) {
            $source = $modulePath.'/resources/views/pdf/'.$kind.'/'.$template;

            if (! is_file($source)) {
                continue;
            }

            $target = $kind.'/'.$template;

            if (! $disk->exists($target) || $disk->lastModified($target) < filemtime($source)) {
                $disk->put($target, file_get_contents($source));
            }
        }
    }
}
