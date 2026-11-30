<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\FeeInvoice;
use App\Models\FeePayment;
use App\Models\PrivateFile;
use App\Models\School;
use App\Models\Student;
use App\Services\FeeService;
use App\Services\FileStorageService;
use App\Services\RazorpayGateway;
use App\Support\CaptchaService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PublicFeeController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenant,
        private readonly CaptchaService $captcha,
    ) {}

    public function index(): View
    {
        $school = $this->tenant->school();
        abort_if($school === null, 404);

        return view('public.pay', [
            'school' => $school,
            'captcha' => $this->captcha->generate('pay_lookup'),
        ]);
    }

    public function lookup(Request $request): RedirectResponse
    {
        $school = $this->tenant->school();
        abort_if($school === null, 404);

        $validated = $request->validate([
            'admission_no' => ['required', 'string', 'max:32'],
            'dob' => ['required', 'date'],
            'captcha' => ['required', 'string'],
        ]);

        if (! $this->captcha->verify('pay_lookup', $validated['captcha'])) {
            return back()->withInput()->withErrors(['captcha' => __('Incorrect security answer.')]);
        }

        $student = Student::query()
            ->where('admission_no', trim($validated['admission_no']))
            ->whereDate('dob', $validated['dob'])
            ->first();

        if ($student === null) {
            return back()->withInput()->withErrors(['admission_no' => __('No open fee invoice found matching those details.')]);
        }

        $invoice = FeeInvoice::query()
            ->where('student_id', $student->id)
            ->where('paid_amount', '<', DB::raw('net_amount'))
            ->latest('due_date')
            ->first();

        if ($invoice === null || empty($invoice->payment_link_token)) {
            return back()->withInput()->withErrors(['admission_no' => __('No open fee invoice found matching those details.')]);
        }

        return redirect()->route('public.pay.checkout', ['token' => $invoice->payment_link_token]);
    }

    public function checkout(string $token, RazorpayGateway $gateway): View
    {
        /** @var FeeInvoice $invoice */
        $invoice = FeeInvoice::query()
            ->withoutGlobalScopes()
            ->where('payment_link_token', $token)
            ->firstOrFail();

        $school = School::query()->findOrFail($invoice->school_id);

        return $this->tenant->runAs($school, function () use ($school, $invoice, $gateway): View {
            $invoice->load(['student.schoolClass', 'lineItems.feeHead', 'payments']);
            $balance = $invoice->balanceDue();
            $order = $balance > 0 ? $gateway->createOrder($school, $invoice, $balance) : null;

            return view('public.pay-checkout', [
                'school' => $school,
                'invoice' => $invoice,
                'balance' => $balance,
                'order' => $order,
            ]);
        });
    }

    /**
     * Client checkout redirect ONLY displays confirmation wait screen — never marks paid.
     */
    public function pendingRedirect(string $token): View
    {
        $invoice = FeeInvoice::query()
            ->withoutGlobalScopes()
            ->where('payment_link_token', $token)
            ->firstOrFail();

        $school = School::query()->findOrFail($invoice->school_id);

        return $this->tenant->runAs($school, function () use ($school, $invoice): View {
            $invoice->load(['student', 'payments']);

            return view('public.pay-status', [
                'school' => $school,
                'invoice' => $invoice,
            ]);
        });
    }

    public function simulateWebhookPayment(string $token, FeeService $fees): RedirectResponse
    {
        abort_unless(config('schoolos.demo_mode') === true, 403);

        $invoice = FeeInvoice::query()
            ->withoutGlobalScopes()
            ->where('payment_link_token', $token)
            ->firstOrFail();

        $school = School::query()->findOrFail($invoice->school_id);

        $this->tenant->runAs($school, static function () use ($fees, $invoice, $token): void {
            $balance = $invoice->balanceDue();
            if ($balance > 0) {
                $fees->recordPayment($invoice, $balance, 'razorpay', [
                    'razorpay_order_id' => 'order_demo_'.substr($token, 0, 8),
                    'razorpay_payment_id' => 'pay_demo_'.uniqid(),
                ]);
            }
        });

        return redirect()->route('public.pay.checkout', ['token' => $token])
            ->with('status', __('Demo Webhook simulated payment capture & generated PDF receipt + WhatsApp alert!'));
    }

    public function downloadReceipt(int $paymentId, FileStorageService $files): RedirectResponse
    {
        $payment = FeePayment::query()->withoutGlobalScopes()->findOrFail($paymentId);
        $user = auth()->user();
        abort_unless($user !== null && ($user->isSuperAdmin() || $user->school_id === $payment->school_id), 403);

        if (! empty($payment->receipt_path)) {
            $file = PrivateFile::query()->withoutGlobalScopes()->find($payment->receipt_path);
            if ($file !== null) {
                return redirect()->to($files->signedUrl($file));
            }
        }

        abort(404, 'Receipt PDF not found.');
    }
}
