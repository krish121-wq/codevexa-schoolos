<?php

namespace App\Console\Commands;

use App\Enums\SchoolStatus;
use App\Models\School;
use App\Models\Student;
use App\Services\DpdpService;
use App\Support\TenantContext;
use Illuminate\Console\Command;

class DpdpPurgeCommand extends Command
{
    protected $signature = 'schoolos:dpdp-purge';

    protected $description = 'Enforce DPDP Act data retention windows and process pending student erasure requests.';

    public function handle(DpdpService $dpdp, TenantContext $tenant): int
    {
        $purged = 0;

        School::query()
            ->where('status', SchoolStatus::Active->value)
            ->each(function (School $school) use ($dpdp, $tenant, &$purged): void {
                $cutoff = now()->subDays(max(30, $school->data_retention_days));

                $tenant->runAs($school, function () use ($dpdp, $cutoff, &$purged): void {
                    Student::query()
                        ->where('status', '!=', 'erased')
                        ->where(function ($q) use ($cutoff): void {
                            $q->whereNotNull('dpdp_erasure_requested_at')
                                ->orWhere(function ($q2) use ($cutoff): void {
                                    $q2->whereIn('status', ['transferred', 'left', 'alumni'])
                                        ->where('updated_at', '<', $cutoff);
                                });
                        })
                        ->each(function (Student $student) use ($dpdp, &$purged): void {
                            $dpdp->eraseStudentPii($student, 'Automated DPDP retention policy');
                            $purged++;
                        });
                });
            });

        $this->info("Anonymized {$purged} student record(s) under DPDP retention policy.");

        return self::SUCCESS;
    }
}
