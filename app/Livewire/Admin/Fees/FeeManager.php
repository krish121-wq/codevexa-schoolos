<?php

namespace App\Livewire\Admin\Fees;

use App\Enums\InvoiceStatus;
use App\Models\AcademicYear;
use App\Models\FeeDiscount;
use App\Models\FeeHead;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\FeeStructure;
use App\Models\PrivateFile;
use App\Models\SchoolClass;
use App\Services\FeeService;
use App\Services\FileStorageService;
use App\Support\TenantContext;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.admin')]
#[Title('Fee Management & Collections')]
class FeeManager extends Component
{
    use WithPagination;

    public string $tab = 'collect';

    public string $search = '';

    public string $statusFilter = 'open';

    // Collect Payment Modal
    public ?int $payingInvoiceId = null;

    public float $payAmount = 0.0;

    public string $payMode = 'cash';

    public string $payReference = '';

    // Fee Head & Structure
    public string $headName = '';

    public string $headType = 'tuition';

    public ?int $structClassId = null;

    public ?int $structHeadId = null;

    public float $structAmount = 0.0;

    public float $structLatePerDay = 20.0;

    // Bulk Invoice Gen
    public ?int $genClassId = null;

    public string $genPeriod = '';

    public string $genDueDate = '';

    // Discount
    public string $discName = '';

    public string $discType = 'percent';

    public float $discValue = 10.0;

    // Refund modal
    public ?int $refundPaymentId = null;

    public float $refundAmount = 0.0;

    public string $refundReason = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('fees.view') === true, 403);

        $firstClass = SchoolClass::query()->orderBy('sort_order')->value('id');
        $this->structClassId = $firstClass;
        $this->genClassId = $firstClass;
        $this->structHeadId = FeeHead::query()->value('id');
        $this->genPeriod = now()->format('F Y');
        $this->genDueDate = now()->addDays(10)->toDateString();
    }

    public function openCollect(int $invoiceId): void
    {
        abort_unless(auth()->user()?->can('fees.collect') === true, 403);
        $inv = FeeInvoice::query()->findOrFail($invoiceId);
        $this->payingInvoiceId = $inv->id;
        $this->payAmount = $inv->balanceDue();
        $this->payMode = 'cash';
        $this->payReference = '';
        $this->dispatch('open-modal', name: 'collect-modal');
    }

    public function submitPayment(FeeService $fees): void
    {
        abort_unless(auth()->user()?->can('fees.collect') === true, 403);
        if ($this->payingInvoiceId === null) {
            return;
        }

        $validated = $this->validate([
            'payAmount' => ['required', 'numeric', 'min:1'],
            'payMode' => ['required', 'in:cash,upi,cheque,dd,bank_transfer'],
            'payReference' => ['nullable', 'string', 'max:100'],
        ]);

        $invoice = FeeInvoice::query()->findOrFail($this->payingInvoiceId);
        $payment = $fees->recordPayment(
            invoice: $invoice,
            amount: (float) $validated['payAmount'],
            mode: $validated['payMode'],
            meta: ['reference_no' => $validated['payReference'] ?: null],
            collectedById: (int) auth()->id(),
        );

        $this->dispatch('close-modal', 'collect-modal');
        $this->dispatch('notify', message: "Receipt {$payment->receipt_no} issued & WhatsApp sent.", type: 'success');
    }

    public function createHead(TenantContext $tenant): void
    {
        abort_unless(auth()->user()?->can('fees.manage_structure') === true, 403);
        $schoolId = $tenant->id();
        abort_if($schoolId === null, 403);

        $validated = $this->validate([
            'headName' => ['required', 'string', 'max:100'],
            'headType' => ['required', 'in:tuition,transport,exam,library,one_time,misc'],
        ]);

        FeeHead::query()->create([
            'school_id' => $schoolId,
            'name' => $validated['headName'],
            'type' => $validated['headType'],
        ]);

        $this->reset('headName');
        $this->structHeadId = FeeHead::query()->latest('id')->value('id');
        $this->dispatch('notify', message: __('Fee head created.'), type: 'success');
    }

    public function saveStructure(TenantContext $tenant): void
    {
        abort_unless(auth()->user()?->can('fees.manage_structure') === true, 403);
        $schoolId = $tenant->id();
        $year = AcademicYear::query()->where('is_current', true)->first();
        abort_if($schoolId === null || $year === null, 404);

        $validated = $this->validate([
            'structClassId' => ['required', 'integer', 'exists:school_classes,id'],
            'structHeadId' => ['required', 'integer', 'exists:fee_heads,id'],
            'structAmount' => ['required', 'numeric', 'min:1'],
            'structLatePerDay' => ['required', 'numeric', 'min:0'],
        ]);

        FeeStructure::query()->updateOrCreate(
            [
                'school_id' => $schoolId,
                'academic_year_id' => $year->id,
                'school_class_id' => $validated['structClassId'],
                'fee_head_id' => $validated['structHeadId'],
            ],
            [
                'amount' => (float) $validated['structAmount'],
                'late_fee_grace_days' => 3,
                'late_fee_per_day' => (float) $validated['structLatePerDay'],
            ]
        );

        $this->dispatch('notify', message: __('Class fee structure saved.'), type: 'success');
    }

    public function generateClassInvoices(TenantContext $tenant, FeeService $fees): void
    {
        abort_unless(auth()->user()?->can('fees.manage_structure') === true, 403);
        $school = $tenant->school();
        $year = AcademicYear::query()->where('is_current', true)->first();
        abort_if($school === null || $year === null || $this->genClassId === null, 404);

        $this->validate([
            'genPeriod' => ['required', 'string', 'max:50'],
            'genDueDate' => ['required', 'date'],
        ]);

        $class = SchoolClass::query()->findOrFail($this->genClassId);
        $created = $fees->generateInvoicesForClass($school, $year, $class, $this->genPeriod, $this->genDueDate);
        $this->dispatch('notify', message: "Generated {$created} fee invoice(s) for {$class->displayName()}.", type: 'success');
    }

    public function sendDueReminders(TenantContext $tenant, FeeService $fees): void
    {
        abort_unless(auth()->user()?->can('fees.collect') === true, 403);
        $school = $tenant->school();
        abort_if($school === null, 404);

        $fees->applyOverdueLateFees($school);
        $sent = $fees->sendRemindersForSchool($school);
        $this->dispatch('notify', message: "Sent {$sent} fee reminder(s) via WhatsApp.", type: 'success');
    }

    public function createDiscount(TenantContext $tenant): void
    {
        abort_unless(auth()->user()?->can('fees.manage_structure') === true, 403);
        $schoolId = $tenant->id();
        abort_if($schoolId === null, 403);

        $validated = $this->validate([
            'discName' => ['required', 'string', 'max:100'],
            'discType' => ['required', 'in:percent,amount'],
            'discValue' => ['required', 'numeric', 'min:0.1'],
        ]);

        FeeDiscount::query()->create([
            'school_id' => $schoolId,
            'name' => $validated['discName'],
            'type' => $validated['discType'],
            'value' => (float) $validated['discValue'],
        ]);

        $this->reset('discName');
        $this->dispatch('notify', message: __('Discount scheme added.'), type: 'success');
    }

    public function openRefund(int $paymentId): void
    {
        abort_unless(auth()->user()?->can('fees.refund') === true, 403);
        $payment = FeePayment::query()->findOrFail($paymentId);
        $this->refundPaymentId = $payment->id;
        $this->refundAmount = $payment->amount;
        $this->refundReason = '';
        $this->dispatch('open-modal', name: 'refund-modal');
    }

    public function submitRefund(FeeService $fees): void
    {
        abort_unless(auth()->user()?->can('fees.refund') === true, 403);
        if ($this->refundPaymentId === null) {
            return;
        }

        $validated = $this->validate([
            'refundAmount' => ['required', 'numeric', 'min:1'],
            'refundReason' => ['required', 'string', 'max:255'],
        ]);

        $payment = FeePayment::query()->findOrFail($this->refundPaymentId);
        $fees->issueRefund($payment, (float) $validated['refundAmount'], $validated['refundReason'], (int) auth()->id());

        $this->dispatch('close-modal', 'refund-modal');
        $this->dispatch('notify', message: __('Refund processed & ledger updated.'), type: 'warning');
    }

    public function receiptUrl(FeePayment $payment, FileStorageService $files): ?string
    {
        if (empty($payment->receipt_path)) {
            return null;
        }
        $file = PrivateFile::query()->find($payment->receipt_path);

        return $file !== null ? $files->signedUrl($file) : null;
    }

    public function exportDefaultersCsv(): StreamedResponse
    {
        abort_unless(auth()->user()?->can('fees.view') === true, 403);
        $defaulters = FeeInvoice::query()
            ->with('student.schoolClass')
            ->whereIn('status', [InvoiceStatus::Due->value, InvoiceStatus::Partial->value, InvoiceStatus::Overdue->value])
            ->orderBy('due_date')
            ->get();

        return response()->streamDownload(static function () use ($defaulters): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fputcsv($out, ['Invoice No', 'Admission No', 'Student', 'Class', 'Due Date', 'Net Amount', 'Paid', 'Balance']);
            foreach ($defaulters as $inv) {
                fputcsv($out, [
                    $inv->invoice_no,
                    $inv->student?->admission_no,
                    $inv->student?->full_name,
                    $inv->student?->schoolClass?->displayName(),
                    $inv->due_date->toDateString(),
                    $inv->net_amount,
                    $inv->paid_amount,
                    $inv->balanceDue(),
                ]);
            }
            fclose($out);
        }, 'fee-defaulters.csv', ['Content-Type' => 'text/csv']);
    }

    public function exportDaybookPdf(TenantContext $tenant): StreamedResponse
    {
        abort_unless(auth()->user()?->can('fees.view') === true, 403);
        $school = $tenant->school();
        abort_if($school === null, 404);

        $payments = FeePayment::query()->with(['student', 'invoice'])->latest('paid_at')->take(100)->get();
        $total = $payments->where('status', 'captured')->sum('amount');

        $html = '<h2>'.$school->name.' — Fee Collection Day-Book</h2><p>Total Captured: Rs. '.number_format((float) $total, 2).'</p><table border="1" cellspacing="0" cellpadding="6" width="100%"><tr><th>Receipt</th><th>Student</th><th>Mode</th><th>Amount</th><th>Date</th></tr>';
        foreach ($payments as $p) {
            $studentName = $p->student !== null ? $p->student->full_name : '';
            $html .= '<tr><td>'.$p->receipt_no.'</td><td>'.$studentName.'</td><td>'.strtoupper($p->payment_mode).'</td><td>Rs. '.number_format($p->amount, 2).'</td><td>'.$p->paid_at->format('d M Y').'</td></tr>';
        }
        $html .= '</table>';

        $pdf = Pdf::loadHTML($html)->setPaper('a4')->output();

        return response()->streamDownload(static function () use ($pdf): void {
            echo $pdf;
        }, 'fee-daybook.pdf', ['Content-Type' => 'application/pdf']);
    }

    public function render(FileStorageService $files): View
    {
        $invoiceQuery = FeeInvoice::query()->with(['student.schoolClass', 'payments']);
        if ($this->search !== '') {
            $term = '%'.$this->search.'%';
            $invoiceQuery->where(static function ($q) use ($term): void {
                $q->where('invoice_no', 'like', $term)
                    ->orWhereHas('student', static fn ($sq) => $sq->where('full_name', 'like', $term)->orWhere('admission_no', 'like', $term));
            });
        }

        if ($this->statusFilter === 'open') {
            $invoiceQuery->whereIn('status', [InvoiceStatus::Due->value, InvoiceStatus::Partial->value, InvoiceStatus::Overdue->value]);
        } elseif ($this->statusFilter === 'paid') {
            $invoiceQuery->where('status', InvoiceStatus::Paid->value);
        }

        $payments = FeePayment::query()->with(['student', 'invoice', 'collectedBy'])->latest('paid_at')->take(40)->get();
        $receiptLinks = [];
        foreach ($payments as $p) {
            if (! empty($p->receipt_path)) {
                $f = PrivateFile::query()->find($p->receipt_path);
                if ($f !== null) {
                    $receiptLinks[$p->id] = $files->signedUrl($f);
                }
            }
        }

        return view('livewire.admin.fees.fee-manager', [
            'invoices' => $invoiceQuery->latest('id')->paginate(15),
            'payments' => $payments,
            'receiptLinks' => $receiptLinks,
            'heads' => FeeHead::query()->get(),
            'structures' => FeeStructure::query()->with(['schoolClass', 'feeHead'])->get(),
            'discounts' => FeeDiscount::query()->get(),
            'classes' => SchoolClass::query()->orderBy('sort_order')->get(),
            'daybookTotal' => FeePayment::query()->where('status', 'captured')->whereDate('paid_at', now()->toDateString())->sum('amount'),
            'monthTotal' => FeePayment::query()->where('status', 'captured')->whereMonth('paid_at', now()->month)->sum('amount'),
            'outstandingTotal' => FeeInvoice::query()->whereIn('status', [InvoiceStatus::Due->value, InvoiceStatus::Partial->value, InvoiceStatus::Overdue->value])->selectRaw('COALESCE(SUM(net_amount - paid_amount), 0) as due')->value('due') ?? 0,
        ]);
    }
}
