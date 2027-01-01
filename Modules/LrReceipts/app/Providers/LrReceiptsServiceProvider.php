<?php

declare(strict_types=1);

namespace Modules\LrReceipts\Providers;

use App\Domains\Sales\Contracts\TransportDocumentAccess;
use App\Platform\Notifications\NotificationCatalogue;
use App\Platform\Notifications\NotificationType;
use Illuminate\Console\Scheduling\Schedule;
use Illuminate\Contracts\Foundation\Application;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Storage;
use InvoiceShelf\Modules\Contracts\DataCleanup;
use InvoiceShelf\Modules\Registry;
use InvoiceShelf\Modules\Support\ModuleServiceProvider;
use Modules\LrReceipts\Application\LrTransportDocumentAccess;
use Modules\LrReceipts\Console\BackfillTrips;
use Modules\LrReceipts\Console\DispatchDigest;
use Modules\LrReceipts\Console\SyncDispatch;
use Modules\LrReceipts\Events\LrFollowUpAssigned;
use Modules\LrReceipts\Events\LrPodSubmitted;
use Modules\LrReceipts\Lifecycle\DataCleanup as LrReceiptsDataCleanup;
use Modules\LrReceipts\Listeners\NotifyLrFollowUpAssignee;
use Modules\LrReceipts\Listeners\NotifyLrPodSubmitted;
use Modules\LrReceipts\Listeners\SynchronizeDispatchRecords;
use Modules\LrReceipts\Support\Abilities;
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
        $this->app->bind(TransportDocumentAccess::class, LrTransportDocumentAccess::class);
    }

    public function boot(): void
    {
        parent::boot();

        $modulePath = module_path($this->name);

        ModuleRegistration::register($modulePath);
        $this->commands([SyncDispatch::class, DispatchDigest::class, BackfillTrips::class]);
        $this->app->make(SynchronizeDispatchRecords::class)->register();
        Event::listen(LrFollowUpAssigned::class, NotifyLrFollowUpAssignee::class);
        Event::listen(LrPodSubmitted::class, NotifyLrPodSubmitted::class);
        $this->callAfterResolving(NotificationCatalogue::class, function (NotificationCatalogue $catalogue): void {
            $catalogue->register(new NotificationType('lr_dispatch_digest', NotificationType::GROUP_SALES, Registry::abilityId(Abilities::SLUG, Abilities::VIEW_DISPATCH_BOARD), mail: true));
            $catalogue->register(new NotificationType('lr_follow_up_assigned', NotificationType::GROUP_SALES, mail: true));
            $catalogue->register(new NotificationType('lr_pod_submitted', NotificationType::GROUP_SALES, Registry::abilityId(Abilities::SLUG, Abilities::REVIEW_POD)));
        });
        $this->callAfterResolving(Schedule::class, function (Schedule $schedule): void {
            $schedule->command('lr-receipts:dispatch-digest')->dailyAt('08:00')->withoutOverlapping();
        });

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
