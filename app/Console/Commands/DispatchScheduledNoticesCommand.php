<?php

namespace App\Console\Commands;

use App\Enums\SchoolStatus;
use App\Models\Notice;
use App\Models\School;
use App\Services\NoticeService;
use App\Support\TenantContext;
use Illuminate\Console\Command;

class DispatchScheduledNoticesCommand extends Command
{
    protected $signature = 'notices:dispatch-scheduled';

    protected $description = 'Publish and dispatch due scheduled notices across active schools.';

    public function handle(NoticeService $notices, TenantContext $tenant): int
    {
        $total = 0;

        School::query()
            ->with('plan')
            ->where('status', SchoolStatus::Active->value)
            ->each(function (School $school) use ($notices, $tenant, &$total): void {
                $tenant->runAs($school, function () use ($notices, &$total): void {
                    Notice::query()
                        ->where('status', 'scheduled')
                        ->where('scheduled_at', '<=', now())
                        ->each(function (Notice $notice) use ($notices, &$total): void {
                            $total += $notices->dispatchNotice($notice);
                        });
                });
            });

        $this->info("Dispatched {$total} scheduled notice deliveries.");

        return self::SUCCESS;
    }
}
