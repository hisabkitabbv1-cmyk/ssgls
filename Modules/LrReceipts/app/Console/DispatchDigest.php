<?php

namespace Modules\LrReceipts\Console;

use App\Domains\Accounts\Models\Company;
use App\Platform\Notifications\Application\NotificationCenter;
use App\Platform\Notifications\NotificationMessage;
use App\Support\Modules\ModuleSwitch;
use Illuminate\Console\Command;
use Modules\LrReceipts\Application\LrWorkspaceService;
use Modules\LrReceipts\Models\LrDispatchFollowup;

class DispatchDigest extends Command
{
    protected $signature = 'lr-receipts:dispatch-digest {company? : Only this company id}';

    protected $description = 'Send the daily transport exceptions and overdue follow-ups digest';

    public function handle(LrWorkspaceService $workspace, NotificationCenter $notifications): int
    {
        Company::query()->when($this->argument('company'), fn ($query, $id) => $query->whereKey($id))
            ->orderBy('id')->each(function (Company $company) use ($workspace, $notifications): void {
                if (! ModuleSwitch::on('LrReceipts', $company->id)) {
                    return;
                }
                $summary = $workspace->workspace((int) $company->id)['summary'];
                $overdueFollowUps = LrDispatchFollowup::query()->where('company_id', $company->id)
                    ->whereNull('resolved_at')->whereDate('due_date', '<', today())->count();
                if ($summary['attention'] === 0 && $overdueFollowUps === 0) {
                    return;
                }
                $sent = $notifications->send(new NotificationMessage(
                    type: 'lr_dispatch_digest',
                    companyId: (int) $company->id,
                    params: [
                        'attention' => (string) $summary['attention'],
                        'pod_missing' => (string) $summary['pod_missing'],
                        'follow_ups' => (string) $overdueFollowUps,
                    ],
                    url: '/admin/modules/lr-receipts/dispatch-board',
                ));
                $this->info("Company {$company->id}: {$sent} recipients");
            });

        return self::SUCCESS;
    }
}
