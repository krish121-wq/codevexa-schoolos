<?php

namespace App\Console\Commands;

use App\Enums\SchoolStatus;
use App\Models\School;
use App\Services\AttendanceService;
use App\Support\TenantContext;
use Illuminate\Console\Command;

class DispatchAbsenceAlertsCommand extends Command
{
    protected $signature = 'attendance:dispatch-absence-alerts {--force : Ignore school cut-off time check} {--date= : Override date Y-m-d}';

    protected $description = 'Dispatch daily WhatsApp absence alerts after each school attendance cut-off time.';

    public function handle(AttendanceService $attendance, TenantContext $tenant): int
    {
        $force = (bool) $this->option('force');
        $dateOption = $this->option('date');
        $overrideDate = is_string($dateOption) && $dateOption !== '' ? $dateOption : null;

        $totalSent = 0;

        School::query()
            ->with('plan')
            ->where('status', SchoolStatus::Active->value)
            ->each(function (School $school) use ($attendance, $tenant, $force, $overrideDate, &$totalSent): void {
                $tz = $school->timezone ?: 'Asia/Kolkata';
                $nowLocal = now($tz);
                $cutoff = $school->attendance_cutoff_time ?: '10:00';

                if (! $force && $nowLocal->format('H:i') < $cutoff) {
                    return;
                }

                $count = $tenant->runAs($school, static fn (): int => $attendance->dispatchAbsenceAlertsForSchool($school, $overrideDate));
                $totalSent += $count;
            });

        $this->info("Dispatched {$totalSent} absence alert(s).");

        return self::SUCCESS;
    }
}
