<?php

namespace App\Http\Controllers\Admin;

use App\Enums\AdmissionStage;
use App\Enums\AttendanceStatus;
use App\Enums\InvoiceStatus;
use App\Http\Controllers\Controller;
use App\Models\Admission;
use App\Models\AttendanceEntry;
use App\Models\AttendanceRegister;
use App\Models\AuditLog;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\Student;
use App\Models\WhatsAppMessage;
use App\Support\TenantContext;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function __invoke(TenantContext $tenant): View
    {
        $school = $tenant->school();

        $activeStudents = Student::query()->where('status', 'active')->count();
        $openAdmissions = Admission::query()->whereNotIn('stage', [AdmissionStage::Enrolled->value, AdmissionStage::Rejected->value])->count();
        $monthFees = (float) FeePayment::query()
            ->where('status', 'captured')
            ->whereMonth('paid_at', now()->month)
            ->whereYear('paid_at', now()->year)
            ->sum('amount');

        $pendingDues = (float) (FeeInvoice::query()
            ->whereIn('status', [InvoiceStatus::Due->value, InvoiceStatus::Partial->value, InvoiceStatus::Overdue->value])
            ->selectRaw('COALESCE(SUM(net_amount - paid_amount), 0) as due')
            ->value('due') ?? 0);

        $todayRegisters = AttendanceRegister::query()->whereDate('date', now()->toDateString())->pluck('id');
        $todayAttTotal = $todayRegisters->isNotEmpty()
            ? AttendanceEntry::query()->whereIn('register_id', $todayRegisters)->count()
            : 0;
        $todayAttPresent = $todayRegisters->isNotEmpty()
            ? AttendanceEntry::query()->whereIn('register_id', $todayRegisters)->whereIn('status', [AttendanceStatus::Present->value, AttendanceStatus::Late->value])->count()
            : 0;
        $todayAttPct = $todayAttTotal > 0 ? round(($todayAttPresent / $todayAttTotal) * 100, 1).'%' : '--%';

        $whatsappCount = WhatsAppMessage::query()->whereMonth('created_at', now()->month)->count();

        $recentAudits = AuditLog::query()
            ->with(['actor:id,name', 'impersonator:id,name'])
            ->where('school_id', $school?->id)
            ->latest('created_at')
            ->take(8)
            ->get();

        return view('admin.dashboard', [
            'school' => $school,
            'activeStudents' => $activeStudents,
            'openAdmissions' => $openAdmissions,
            'monthFees' => $monthFees,
            'pendingDues' => $pendingDues,
            'todayAttPct' => $todayAttPct,
            'whatsappCount' => $whatsappCount,
            'recentAudits' => $recentAudits,
        ]);
    }
}
