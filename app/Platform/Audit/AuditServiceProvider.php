<?php

namespace App\Platform\Audit;

use App\Platform\Audit\Application\AuditContext;
use App\Platform\Audit\Console\BackfillAuditEvents;
use Illuminate\Support\ServiceProvider;

class AuditServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(AuditContext::class);
    }

    public function boot(): void
    {
        $this->commands([BackfillAuditEvents::class]);
    }
}
