<?php

namespace Modules\LrReceipts\Console;

use App\Domains\Sales\Models\Invoice;
use App\Support\Modules\ModuleSwitch;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;
use Modules\LrReceipts\Application\LrDispatchService;

class SyncDispatch extends Command
{
    protected $signature = 'lr-receipts:sync-dispatch
        {company? : Company id; all companies are repaired when omitted}
        {--lr=* : Restrict repair to specific LR invoice ids}';

    protected $description = 'Rebuild dispatch stages and history from current transport records';

    public function handle(LrDispatchService $dispatch): int
    {
        if (! Schema::hasTable('lr_dispatch_entries') || ! Schema::hasTable('lr_dispatch_events')) {
            $this->error('Dispatch tables are not installed.');

            return self::FAILURE;
        }

        $company = $this->argument('company');
        $lrIds = array_map('intval', (array) $this->option('lr'));
        $count = 0;

        if ($company !== null) {
            $companyId = (int) $company;
            if (ModuleSwitch::on(ModuleSwitch::LR_RECEIPTS, $companyId)) {
                $count = $lrIds !== []
                    ? $dispatch->syncLrs($companyId, $lrIds, null, 'console.repair')
                    : $dispatch->sync($companyId, null, 'console.repair');
            }
        } elseif ($lrIds !== []) {
            $groups = Invoice::query()->where('type', Invoice::TYPE_LR_RECEIPT)
                ->whereIn('id', $lrIds)->pluck('company_id', 'id');

            foreach ($groups->groupBy(fn ($companyId) => $companyId) as $companyId => $rows) {
                if (ModuleSwitch::on(ModuleSwitch::LR_RECEIPTS, (int) $companyId)) {
                    $count += $dispatch->syncLrs((int) $companyId, $rows->keys()->all(), null, 'console.repair');
                }
            }
        } else {
            $companyIds = Invoice::query()->where('type', Invoice::TYPE_LR_RECEIPT)
                ->distinct()->pluck('company_id');

            foreach ($companyIds as $companyId) {
                if (ModuleSwitch::on(ModuleSwitch::LR_RECEIPTS, (int) $companyId)) {
                    $count += $dispatch->sync((int) $companyId, null, 'console.repair');
                }
            }
        }

        $this->info("Synchronized {$count} LR dispatch records.");

        return self::SUCCESS;
    }
}
