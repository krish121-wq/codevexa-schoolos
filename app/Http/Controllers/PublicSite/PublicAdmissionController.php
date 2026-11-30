<?php

namespace App\Http\Controllers\PublicSite;

use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\SchoolClass;
use App\Services\AdmissionService;
use App\Services\FileStorageService;
use App\Support\CaptchaService;
use App\Support\TenantContext;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PublicAdmissionController extends Controller
{
    public function __construct(
        private readonly TenantContext $tenant,
        private readonly CaptchaService $captcha,
    ) {}

    public function create(): View
    {
        $school = $this->tenant->school();
        abort_if($school === null, 404);

        $classes = SchoolClass::query()
            ->select('name')
            ->distinct()
            ->orderBy('name')
            ->pluck('name');

        if ($classes->isEmpty()) {
            $classes = collect(['Nursery', 'KG', 'Class 1', 'Class 2', 'Class 3', 'Class 4', 'Class 5', 'Class 6', 'Class 7', 'Class 8', 'Class 9', 'Class 10']);
        }

        return view('public.apply', [
            'school' => $school,
            'classes' => $classes,
            'captcha' => $this->captcha->generate('admission'),
        ]);
    }

    public function store(Request $request, AdmissionService $admissions, FileStorageService $files): RedirectResponse
    {
        $school = $this->tenant->school();
        abort_if($school === null, 404);

        if ($request->filled('website_url')) {
            return redirect()->route('public.apply')->with('application_no', 'SUBMITTED');
        }

        $validated = $request->validate([
            'applicant_name' => ['required', 'string', 'max:150'],
            'dob' => ['required', 'date', 'before:today'],
            'gender' => ['required', 'in:male,female,other'],
            'class_applied_for' => ['required', 'string', 'max:50'],
            'previous_school' => ['nullable', 'string', 'max:200'],
            'previous_class' => ['nullable', 'string', 'max:50'],
            'guardian_name' => ['required', 'string', 'max:150'],
            'guardian_relation' => ['required', 'in:father,mother,guardian'],
            'guardian_phone' => ['required', 'string', 'min:8', 'max:20'],
            'guardian_email' => ['nullable', 'email', 'max:191'],
            'address' => ['required', 'string', 'max:500'],
            'document' => ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:4096'],
            'consent' => ['accepted'],
            'captcha' => ['required', 'string'],
        ]);

        if (! $this->captcha->verify('admission', $validated['captcha'])) {
            return back()->withInput()->withErrors(['captcha' => __('Incorrect security check answer.')]);
        }

        $documents = [];
        if ($request->hasFile('document')) {
            $stored = $files->store(
                file: $request->file('document'),
                directory: 'admissions',
                schoolId: $school->id,
                allowedMimes: ['application/pdf', 'image/jpeg', 'image/png'],
            );
            $documents[] = ['label' => 'Birth / Previous Proof', 'file_id' => $stored->id, 'name' => $stored->original_name];
        }

        $currentYear = AcademicYear::query()->where('is_current', true)->first();

        $admission = $admissions->submitPublicApplication($school, [
            'academic_year_id' => $currentYear?->id,
            'applicant_name' => $validated['applicant_name'],
            'dob' => $validated['dob'],
            'gender' => $validated['gender'],
            'class_applied_for' => $validated['class_applied_for'],
            'previous_school' => $validated['previous_school'] ?? null,
            'previous_class' => $validated['previous_class'] ?? null,
            'guardian_name' => $validated['guardian_name'],
            'guardian_relation' => $validated['guardian_relation'],
            'guardian_phone' => $validated['guardian_phone'],
            'guardian_email' => $validated['guardian_email'] ?? null,
            'address' => $validated['address'],
            'documents_json' => $documents === [] ? null : $documents,
        ]);

        return redirect()->route('public.apply')
            ->with('application_no', $admission->application_no)
            ->with('applicant_name', $admission->applicant_name);
    }
}
