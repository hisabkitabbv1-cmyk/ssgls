<?php

namespace Modules\LrReceipts\Listeners;

use App\Domains\Sales\Models\Invoice;
use App\Platform\Notifications\Application\NotificationCenter;
use App\Platform\Notifications\NotificationMessage;
use Modules\LrReceipts\Events\LrPodSubmitted;
use Spatie\MediaLibrary\MediaCollections\Models\Media;
use Throwable;

/** Tell dispatch staff that a customer POD is waiting for their review. */
final class NotifyLrPodSubmitted
{
    public function __construct(private readonly NotificationCenter $notifications) {}

    public function handle(LrPodSubmitted $event): void
    {
        try {
            $lr = Invoice::query()->find($event->invoiceId);
            $media = Media::query()->find($event->mediaId);

            if ($lr === null || $media === null || (int) $lr->company_id !== $event->companyId) {
                return;
            }

            $this->notifications->send(new NotificationMessage(
                type: 'lr_pod_submitted',
                companyId: $event->companyId,
                subject: $lr,
                params: ['number' => (string) $lr->invoice_number, 'file' => $media->file_name],
                url: "/admin/modules/lr-receipts/dispatch-board/{$lr->id}/related-documents",
            ));
        } catch (Throwable $error) {
            report($error);
        }
    }
}
