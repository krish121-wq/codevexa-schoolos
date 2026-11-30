<?php

namespace App\Console\Commands;

use App\Enums\SchoolStatus;
use App\Models\AcademicYear;
use App\Models\School;
use App\Models\SchoolClass;
use App\Services\FeeService;
use App\Support\TenantContext;
use Illuminate\Console\Command;

class GenerateInvoicesCommand extends Command
{
    protected $signature = 'fees:generate-invoices {--period= : Billing period label} {--due= : Due date Y-m-d}';

    protected $description = 'Auto-generate monthly fee invoices for active schools across their fee structures.';

    public function handle(FeeService $fees, TenantContext $tenant): int
    {
        $period = is_string($this->option('period')) && $this->option('period') !== ''
            ? $this->option('period')
            : now()->format('F Y');
        $dueDate = is_string($this->option('due')) && $this->option('due') !== ''
            ? $this->option('due')
            : now()->day(10)->toDateString();

        $total = 0;

        School::query()
            ->where('status', SchoolStatus::Active->value)
            ->each(function (School $school) use ($fees, $tenant, $period, $dueDate, &$total): void {
                if (! $school->hasModule('fees')) {
                    return;
                }

                $tenant->runAs($school, function () use ($school, $fees, $period, $dueDate, &$total): void {
                    $year = AcademicYear::query()->where('is_current', true)->first();
                    if ($year === null) {
                        return;
                    }

                    SchoolClass::query()
                        ->where('academic_year_id', $year->id)
                        ->each(function (SchoolClass $class) use ($school, $year, $fees, $period, $dueDate, &$total): void {
                            $total += $fees->generateInvoicesForClass($school, $year, $class, $period, $dueDate);
                        });
                });
            });

        $this->info("Generated {$total} invoice(s) for [{$period}].");

        return self::SUCCESS;
    }
}
