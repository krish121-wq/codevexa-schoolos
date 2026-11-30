<?php

namespace App\Livewire\Admin\Reports;

use App\Enums\AdmissionStage;
use App\Enums\InvoiceStatus;
use App\Enums\WhatsAppMessageStatus;
use App\Models\Admission;
use App\Models\AttendanceEntry;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\Student;
use App\Models\WhatsAppMessage;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Facades\DB;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Symfony\Component\HttpFoundation\StreamedResponse;

#[Layout('components.layouts.admin')]
#[Title('Analytics & Reports')]
class AnalyticsDashboard extends Component
{
    public string $fromDate = '';

    public string $toDate = '';

    public function mount(): void
    {
        abort_unless(auth()->user()?->can('reports.view') === true, 403);
        $this->fromDate = now()->subDays(30)->toDateString();
        $this->toDate = now()->toDateString();
    }

    public function exportFeesCsv(): StreamedResponse
    {
        abort_unless(auth()->user()?->can('reports.view') === true, 403);

        $rows = FeePayment::query()
            ->with(['student.schoolClass', 'invoice'])
            ->whereBetween(DB::raw('DATE(paid_at)'), [$this->fromDate, $this->toDate])
            ->latest('paid_at')
            ->get();

        return response()->streamDownload(static function () use ($rows): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fputcsv($out, ['Receipt No', 'Invoice No', 'Student', 'Class', 'Mode', 'Amount', 'Status', 'Paid At']);
            foreach ($rows as $row) {
                fputcsv($out, [
                    $row->receipt_no,
                    $row->invoice?->invoice_no,
                    $row->student?->full_name,
                    $row->student?->schoolClass?->displayName(),
                    $row->payment_mode,
                    $row->amount,
                    $row->status,
                    $row->paid_at->toDateTimeString(),
                ]);
            }
            fclose($out);
        }, 'analytics-fee-collections.csv', ['Content-Type' => 'text/csv']);
    }

    public function render(): View
    {
        $totalStudents = Student::query()->where('status', 'active')->count();
        $collectedRange = (float) FeePayment::query()
            ->where('status', 'captured')
            ->whereBetween(DB::raw('DATE(paid_at)'), [$this->fromDate, $this->toDate])
            ->sum('amount');

        $pendingDues = (float) (FeeInvoice::query()
            ->whereIn('status', [InvoiceStatus::Due->value, InvoiceStatus::Partial->value, InvoiceStatus::Overdue->value])
            ->selectRaw('COALESCE(SUM(net_amount - paid_amount), 0) as due')
            ->value('due') ?? 0);

        $funnel = [];
        foreach (AdmissionStage::cases() as $st) {
            $funnel[] = [
                'label' => $st->label(),
                'count' => Admission::query()->where('stage', $st->value)->count(),
            ];
        }

        $waCounts = [
            'delivered' => WhatsAppMessage::query()->whereIn('status', [WhatsAppMessageStatus::Delivered->value, WhatsAppMessageStatus::Read->value])->count(),
            'sent' => WhatsAppMessage::query()->where('status', WhatsAppMessageStatus::Sent->value)->count(),
            'failed' => WhatsAppMessage::query()->whereIn('status', [WhatsAppMessageStatus::Failed->value, WhatsAppMessageStatus::OptedOut->value])->count(),
        ];

        $attTotal = AttendanceEntry::query()->count();
        $attPresent = AttendanceEntry::query()->whereIn('status', ['present', 'late'])->count();
        $attRate = $attTotal > 0 ? round(($attPresent / $attTotal) * 100, 1) : 100.0;

        $paymentModes = FeePayment::query()
            ->where('status', 'captured')
            ->selectRaw('payment_mode, SUM(amount) as total')
            ->groupBy('payment_mode')
            ->get();

        return view('livewire.admin.reports.analytics-dashboard', [
            'totalStudents' => $totalStudents,
            'collectedRange' => $collectedRange,
            'pendingDues' => $pendingDues,
            'attRate' => $attRate,
            'funnel' => $funnel,
            'waCounts' => $waCounts,
            'paymentModes' => $paymentModes,
        ]);
    }
}
