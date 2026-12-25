<?php

namespace Modules\LrReceipts\Listeners;

use App\Domains\Accounts\Models\User;
use App\Domains\Sales\Models\Invoice;
use App\Platform\Notifications\Application\NotificationCenter;
use App\Platform\Notifications\NotificationMessage;
use Modules\LrReceipts\Events\LrFollowUpAssigned;
use Throwable;

/** Deliver a personal bell/email notice without failing the follow-up save. */
final class NotifyLrFollowUpAssignee
{
    public function __construct(private readonly NotificationCenter $notifications) {}

    public function handle(LrFollowUpAssigned $event): void
    {
        try {
            $lr = Invoice::query()->with('items')->find($event->invoiceId);
            $assignee = User::query()->find($event->assigneeId);

            if ($lr === null || $assignee === null || (int) $lr->company_id !== $event->companyId) {
                return;
            }

            $actor = User::query()->find($event->actorId);
            $line = $lr->items->first();
            $from = $lr->tr_from_name ?: $line?->tr_from_name;
            $to = $lr->tr_to_name ?: $line?->tr_to_name;
            $route = $from && $to ? "{$from} → {$to}" : ($from ?: $to ?: '—');

            $this->notifications->send(new NotificationMessage(
                type: 'lr_follow_up_assigned',
                companyId: $event->companyId,
                subject: $lr,
                params: [
                    'number' => (string) $lr->invoice_number,
                    'route' => $route,
                    'assigned_by' => (string) ($actor?->name ?: 'System'),
                ],
                url: "/admin/modules/lr-receipts/dispatch-board/{$lr->id}/related-documents",
            ), $assignee);
        } catch (Throwable $error) {
            report($error);
        }
    }
}
