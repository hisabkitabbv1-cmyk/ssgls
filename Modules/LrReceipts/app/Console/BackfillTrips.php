<?php

namespace Modules\LrReceipts\Console;

use App\Domains\Sales\Models\Invoice;
use App\Support\Modules\ModuleSwitch;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Modules\LrReceipts\Application\LegacyLrCutoff;
use Modules\LrReceipts\Application\TripBackfillService;
use Modules\LrReceipts\Models\LrTrackingAssignment;

class BackfillTrips extends Command
{
    protected $signature = 'lr-receipts:backfill-trips {company? : Company id; all enabled companies when omitted}';

    protected $description = 'Backfill Trips and repair legacy delivery, POD, stop, and tracking outcomes through 2026-12-26';

    public function handle(TripBackfillService $backfill): int
    {
        if (! Schema::hasTable('lr_trips') || ! Schema::hasTable('lr_journey_legs')) {
            $this->error('Trip tables are not installed.');

            return self::FAILURE;
        }
        $selected = $this->argument('company');
        $companyIds = $selected !== null ? collect([(int) $selected]) : Invoice::query()->where('type', Invoice::TYPE_LORRY_RECEIPT)
            ->pluck('company_id')->merge(LrTrackingAssignment::query()->pluck('company_id'))
            ->merge(Invoice::query()->where('type', Invoice::TYPE_LR_RECEIPT)->whereDate('invoice_date', '<=', LegacyLrCutoff::DATE)->pluck('company_id'))
            ->unique()->values();
        $totals = [
            'trips' => 0, 'legs' => 0, 'vehicles' => 0, 'tracking' => 0, 'renumbered' => 0, 'number_conflicts' => 0,
            'delivered' => 0, 'pod_exempt' => 0, 'pod_approved' => 0, 'tracking_stopped' => 0,
            'stops_completed' => 0, 'trips_completed' => 0,
        ];
        foreach ($companyIds as $companyId) {
            $companyId = (int) $companyId;
            if (! ModuleSwitch::on(ModuleSwitch::LR_RECEIPTS, $companyId)) {
                $this->line("Skipped disabled company {$companyId}.");

                continue;
            }
            $result = $backfill->backfillCompany($companyId);
            foreach ($totals as $key => $value) {
                $totals[$key] = $value + $result[$key];
            }
            $this->info("Company {$companyId}: ".json_encode($result));
        }
        $this->info('Backfill complete: '.json_encode($totals));

        return self::SUCCESS;
    }
}
