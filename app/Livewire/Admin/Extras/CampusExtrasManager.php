<?php

namespace App\Livewire\Admin\Extras;

use App\Enums\SystemRole;
use App\Models\Certificate;
use App\Models\FeedbackTicket;
use App\Models\InventoryItem;
use App\Models\InventoryTransaction;
use App\Models\LibraryBook;
use App\Models\LibraryIssue;
use App\Models\PayrollRun;
use App\Models\Payslip;
use App\Models\PrivateFile;
use App\Models\StaffProfile;
use App\Models\Student;
use App\Models\StudentTransport;
use App\Models\TransportRoute;
use App\Models\User;
use App\Services\CertificateService;
use App\Services\FileStorageService;
use App\Support\TenantContext;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('components.layouts.admin')]
#[Title('Campus Services, Add-ons & Certificates')]
class CampusExtrasManager extends Component
{
    public string $tab = 'certificates';

    // Certificates
    public ?int $certStudentId = null;

    public string $certType = 'bonafide';

    // Transport
    public string $routeName = '';

    public string $vehicleNo = '';

    public string $driverName = '';

    public string $driverPhone = '';

    public float $routeFee = 1200;

    public ?int $assignStudentId = null;

    public ?int $assignRouteId = null;

    // Library
    public string $bookTitle = '';

    public string $bookAuthor = '';

    public string $bookCategory = 'General';

    public int $bookCopies = 3;

    public ?int $issueBookId = null;

    public ?int $issueStudentId = null;

    // Inventory
    public string $invName = '';

    public string $invCategory = 'Stationery';

    public int $invQty = 50;

    public float $invPrice = 100;

    // Payroll
    public string $payrollMonth = '';

    public function mount(TenantContext $tenant): void
    {
        $user = auth()->user();
        abort_unless($user !== null && ! $user->hasAnyRole([SystemRole::Parent->value, SystemRole::Student->value]), 403);

        $this->certStudentId = Student::query()->where('status', 'active')->value('id');
        $this->assignStudentId = $this->certStudentId;
        $this->assignRouteId = TransportRoute::query()->value('id');
        $this->issueBookId = LibraryBook::query()->where('available_copies', '>', 0)->value('id');
        $this->issueStudentId = $this->certStudentId;
        $this->payrollMonth = now()->format('Y-m');
    }

    public function issueCertificate(TenantContext $tenant, CertificateService $service): void
    {
        abort_unless(auth()->user()?->can('certificates.issue') === true, 403);
        $school = $tenant->school();
        abort_if($school === null || $this->certStudentId === null, 404);

        $student = Student::query()->findOrFail($this->certStudentId);
        $cert = $service->issue($school, $student, $this->certType, [], auth()->id());
        $this->dispatch('notify', message: "Generated {$cert->certificate_no} PDF with QR code.", type: 'success');
    }

    public function createRoute(TenantContext $tenant): void
    {
        abort_unless(auth()->user()?->can('transport.manage') === true && $tenant->isModuleEnabled('transport'), 403);
        $schoolId = $tenant->id();
        abort_if($schoolId === null, 403);

        $validated = $this->validate([
            'routeName' => ['required', 'string', 'max:100'],
            'vehicleNo' => ['nullable', 'string', 'max:32'],
            'driverName' => ['nullable', 'string', 'max:100'],
            'driverPhone' => ['nullable', 'string', 'max:20'],
            'routeFee' => ['required', 'numeric', 'min:0'],
        ]);

        TransportRoute::query()->create([
            'school_id' => $schoolId,
            'name' => $validated['routeName'],
            'vehicle_no' => $validated['vehicleNo'] ?: null,
            'driver_name' => $validated['driverName'] ?: null,
            'driver_phone_encrypted' => $validated['driverPhone'] ?: null,
            'fee_amount' => (float) $validated['routeFee'],
        ]);

        $this->reset(['routeName', 'vehicleNo', 'driverName', 'driverPhone']);
        $this->dispatch('notify', message: __('Transport route saved.'), type: 'success');
    }

    public function assignTransport(TenantContext $tenant): void
    {
        abort_unless(auth()->user()?->can('transport.manage') === true && $tenant->isModuleEnabled('transport'), 403);
        $schoolId = $tenant->id();
        abort_if($schoolId === null || $this->assignStudentId === null || $this->assignRouteId === null, 404);

        StudentTransport::query()->updateOrCreate(
            ['student_id' => $this->assignStudentId, 'route_id' => $this->assignRouteId],
            ['school_id' => $schoolId]
        );

        $this->dispatch('notify', message: __('Student assigned to transport route.'), type: 'success');
    }

    public function addBook(TenantContext $tenant): void
    {
        abort_unless(auth()->user()?->can('library.manage') === true && $tenant->isModuleEnabled('library'), 403);
        $schoolId = $tenant->id();
        abort_if($schoolId === null, 403);

        $validated = $this->validate([
            'bookTitle' => ['required', 'string', 'max:300'],
            'bookAuthor' => ['nullable', 'string', 'max:200'],
            'bookCategory' => ['required', 'string', 'max:100'],
            'bookCopies' => ['required', 'integer', 'min:1', 'max:500'],
        ]);

        $book = LibraryBook::query()->create([
            'school_id' => $schoolId,
            'title' => $validated['bookTitle'],
            'author' => $validated['bookAuthor'] ?: null,
            'category' => $validated['bookCategory'],
            'total_copies' => $validated['bookCopies'],
            'available_copies' => $validated['bookCopies'],
        ]);

        $this->issueBookId = $book->id;
        $this->reset(['bookTitle', 'bookAuthor']);
        $this->dispatch('notify', message: __('Book added to library catalog.'), type: 'success');
    }

    public function issueBook(TenantContext $tenant): void
    {
        abort_unless(auth()->user()?->can('library.manage') === true && $tenant->isModuleEnabled('library'), 403);
        $schoolId = $tenant->id();
        abort_if($schoolId === null || $this->issueBookId === null || $this->issueStudentId === null, 404);

        $book = LibraryBook::query()->findOrFail($this->issueBookId);
        if ($book->available_copies < 1) {
            $this->dispatch('notify', message: __('No available copies left.'), type: 'error');

            return;
        }

        DB::transaction(function () use ($schoolId, $book): void {
            LibraryIssue::query()->create([
                'school_id' => $schoolId,
                'book_id' => $book->id,
                'student_id' => $this->issueStudentId,
                'issued_date' => now()->toDateString(),
                'due_date' => now()->addDays(14)->toDateString(),
            ]);
            $book->decrement('available_copies');
        });

        $this->dispatch('notify', message: __('Book issued for 14 days.'), type: 'success');
    }

    public function returnBook(int $issueId): void
    {
        abort_unless(auth()->user()?->can('library.manage') === true, 403);

        DB::transaction(function () use ($issueId): void {
            /** @var LibraryIssue $issue */
            $issue = LibraryIssue::query()->with('book')->findOrFail($issueId);
            if ($issue->returned_date !== null) {
                return;
            }
            $overdueDays = max(0, (int) $issue->due_date->diffInDays(now(), false));
            $issue->update([
                'returned_date' => now()->toDateString(),
                'fine_amount' => round($overdueDays * 5.0, 2),
            ]);
            $issue->book?->increment('available_copies');
        });

        $this->dispatch('notify', message: __('Book returned cleanly.'), type: 'success');
    }

    public function addInventoryItem(TenantContext $tenant): void
    {
        abort_unless(auth()->user()?->can('inventory.manage') === true && $tenant->isModuleEnabled('inventory'), 403);
        $schoolId = $tenant->id();
        abort_if($schoolId === null, 403);

        $validated = $this->validate([
            'invName' => ['required', 'string', 'max:200'],
            'invCategory' => ['required', 'string', 'max:100'],
            'invQty' => ['required', 'integer', 'min:0'],
            'invPrice' => ['required', 'numeric', 'min:0'],
        ]);

        $item = InventoryItem::query()->create([
            'school_id' => $schoolId,
            'name' => $validated['invName'],
            'category' => $validated['invCategory'],
            'unit' => 'pcs',
            'quantity' => $validated['invQty'],
            'unit_price' => (float) $validated['invPrice'],
        ]);

        InventoryTransaction::query()->create([
            'school_id' => $schoolId,
            'item_id' => $item->id,
            'type' => 'in',
            'quantity' => $validated['invQty'],
            'notes' => 'Opening stock',
            'performed_by_id' => auth()->id(),
        ]);

        $this->reset('invName');
        $this->dispatch('notify', message: __('Inventory item stocked.'), type: 'success');
    }

    public function runMonthlyPayroll(TenantContext $tenant): void
    {
        abort_unless(auth()->user()?->can('staff.manage') === true && $tenant->isModuleEnabled('staff_payroll'), 403);
        $schoolId = $tenant->id();
        abort_if($schoolId === null, 403);

        $profiles = StaffProfile::query()->where('is_active', true)->get();
        if ($profiles->isEmpty()) {
            $users = User::query()->where('school_id', $schoolId)->where('is_active', true)->get()
                ->filter(static fn (User $u): bool => ! $u->hasAnyRole([SystemRole::Parent->value, SystemRole::Student->value]));

            foreach ($users as $idx => $u) {
                $profiles->push(StaffProfile::query()->create([
                    'school_id' => $schoolId,
                    'user_id' => $u->id,
                    'employee_code' => 'EMP-'.str_pad((string) ($idx + 1), 3, '0', STR_PAD_LEFT),
                    'designation' => $u->getRoleNames()->first() ?? 'Staff',
                    'base_salary' => 32000,
                    'allowances' => 4000,
                    'deductions' => 1500,
                ]));
            }
        }

        $totalPayout = 0.0;
        DB::transaction(function () use ($schoolId, $profiles, &$totalPayout): void {
            /** @var PayrollRun $run */
            $run = PayrollRun::query()->firstOrCreate(
                ['school_id' => $schoolId, 'month_label' => $this->payrollMonth],
                ['status' => 'processed', 'processed_by_id' => auth()->id(), 'processed_at' => now()]
            );

            foreach ($profiles as $profile) {
                $gross = round($profile->base_salary + $profile->allowances, 2);
                $net = $profile->netPay();
                $totalPayout += $net;

                Payslip::query()->updateOrCreate(
                    ['payroll_run_id' => $run->id, 'staff_profile_id' => $profile->id],
                    [
                        'school_id' => $schoolId,
                        'gross_salary' => $gross,
                        'deductions' => $profile->deductions,
                        'net_salary' => $net,
                        'status' => 'paid',
                        'paid_at' => now(),
                    ]
                );
            }
            $run->update(['total_payout' => round($totalPayout, 2)]);
        });

        $this->dispatch('notify', message: "Payroll processed for {$this->payrollMonth} (₹".number_format($totalPayout, 2).').', type: 'success');
    }

    public function resolveTicket(int $ticketId): void
    {
        $tk = FeedbackTicket::query()->findOrFail($ticketId);
        $tk->update([
            'status' => 'resolved',
            'assigned_to_id' => auth()->id(),
            'resolution_notes' => 'Resolved by school administration.',
            'resolved_at' => now(),
        ]);
        $this->dispatch('notify', message: __('Ticket marked resolved.'), type: 'success');
    }

    public function render(TenantContext $tenant, FileStorageService $files): View
    {
        $school = $tenant->school();
        abort_if($school === null, 404);

        $certs = Certificate::query()->with('student')->latest('id')->take(20)->get();
        $certLinks = [];
        foreach ($certs as $c) {
            if (! empty($c->file_id)) {
                $f = PrivateFile::query()->find($c->file_id);
                if ($f !== null) {
                    $certLinks[$c->id] = $files->signedUrl($f);
                }
            }
        }

        return view('livewire.admin.extras.campus-extras-manager', [
            'school' => $school,
            'students' => Student::query()->where('status', 'active')->orderBy('full_name')->take(200)->get(),
            'certificates' => $certs,
            'certLinks' => $certLinks,
            'routes' => $school->hasModule('transport') ? TransportRoute::query()->withCount('assignments')->get() : collect(),
            'transportAssignments' => $school->hasModule('transport') ? StudentTransport::query()->with(['student', 'route'])->latest('id')->take(20)->get() : collect(),
            'books' => $school->hasModule('library') ? LibraryBook::query()->latest('id')->get() : collect(),
            'bookIssues' => $school->hasModule('library') ? LibraryIssue::query()->with(['book', 'student'])->latest('id')->take(20)->get() : collect(),
            'inventory' => $school->hasModule('inventory') ? InventoryItem::query()->latest('id')->get() : collect(),
            'payrollRuns' => $school->hasModule('staff_payroll') ? PayrollRun::query()->withCount('payslips')->latest('id')->get() : collect(),
            'tickets' => FeedbackTicket::query()->with(['submittedBy', 'student'])->latest('id')->take(30)->get(),
        ]);
    }
}
