<?php

namespace App\Platform\Audit\Console;

use App\Domains\Accounts\Models\User;
use App\Domains\Receivables\Models\Payment;
use App\Domains\Sales\Models\Invoice;
use App\Platform\Audit\Application\AuditRecorder;
use App\Platform\Audit\Application\AuditSnapshot;
use App\Platform\Audit\Models\AuditEvent;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

#[Signature('audit:backfill-documents {--skip-dispatch : Do not import existing operational dispatch history}')]
#[Description('Record honest current-state snapshots for legacy documents and optionally import dispatch history')]
class BackfillAuditEvents extends Command
{
    public function handle(AuditRecorder $audit, AuditSnapshot $snapshots): int
    {
        $count = 0;
        $count += $this->backfillDocuments(Invoice::query(), $audit, $snapshots, 'invoice');
        $count += $this->backfillDocuments(Payment::query(), $audit, $snapshots, 'payment');

        if (! $this->option('skip-dispatch') && Schema::hasTable('lr_dispatch_events')) {
            DB::table('lr_dispatch_events')->orderBy('id')->chunkById(100, function (object $events) use ($audit, &$count): void {
                foreach ($events as $event) {
                    $lr = Invoice::query()->find($event->invoice_id);
                    if ($lr === null) {
                        continue;
                    }

                    $actor = $event->actor_id !== null ? User::query()->find($event->actor_id) : null;
                    $audit->action($lr, 'dispatch_status_changed', [
                        $audit->change('dispatch_status', $event->from_status, $event->to_status),
                    ], ['legacy_dispatch_event_id' => (int) $event->id], 'legacy.dispatch', Carbon::parse($event->changed_at),
                        $event->actor_id === null ? ['type' => 'system', 'id' => null, 'name' => 'System'] : [
                            'type' => 'user', 'id' => (int) $event->actor_id, 'name' => $actor?->name ?? "User {$event->actor_id}",
                        ], "lr-dispatch-event:{$event->id}");
                    $count++;
                }
            });
        }

        $this->info("Audit backfill complete: {$count} entries available.");

        return self::SUCCESS;
    }

    private function backfillDocuments(mixed $query, AuditRecorder $audit, AuditSnapshot $snapshots, string $type): int
    {
        $count = 0;
        $query->orderBy('id')->chunkById(100, function (object $records) use ($audit, $snapshots, $type, &$count): void {
            foreach ($records as $record) {
                $exists = AuditEvent::query()->where('subject_type', $record->getMorphClass())
                    ->where('subject_id', $record->id)->exists();
                if ($exists) {
                    continue;
                }

                $snapshot = $type === 'invoice' ? $snapshots->invoice($record) : $snapshots->payment($record);
                $audit->created($record, $snapshot, [
                    'record_created_at' => $record->created_at?->toISOString(),
                    'record_updated_at' => $record->updated_at?->toISOString(),
                ], 'legacy_snapshot', "{$type}:{$record->id}:legacy-snapshot", 'legacy.backfill');
                $count++;
            }
        });

        return $count;
    }
}
