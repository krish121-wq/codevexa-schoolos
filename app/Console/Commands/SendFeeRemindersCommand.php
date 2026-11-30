<?php

namespace App\Console\Commands;

use App\Enums\SchoolStatus;
use App\Models\School;
use App\Services\FeeService;
use App\Support\TenantContext;
use Illuminate\Console\Command;

class SendFeeRemindersCommand extends Command
{
    protected $signature = 'fees:send-reminders';

    protected $description = 'Apply overdue late fees and send scheduled WhatsApp payment reminders.';

    public function handle(FeeService $fees, TenantContext $tenant): int
    {
        $total = 0;

        School::query()
            ->with('plan')
            ->where('status', SchoolStatus::Active->value)
            ->each(function (School $school) use ($fees, $tenant, &$total): void {
                $count = $tenant->runAs($school, static function () use ($fees, $school): int {
                    $fees->applyOverdueLateFees($school);

                    return $fees->sendRemindersForSchool($school);
                });
                $total += $count;
            });

        $this->info("Dispatched {$total} fee reminder(s).");

        return self::SUCCESS;
    }
}
