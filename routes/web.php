<?php

use App\Http\Controllers\Admin\DashboardController as AdminDashboardController;
use App\Http\Controllers\Auth\AuthController;
use App\Http\Controllers\Auth\TwoFactorController;
use App\Http\Controllers\Portal\PortalOtpController;
use App\Http\Controllers\PrivateFileController;
use App\Http\Controllers\PublicSite\CertificateVerifyController;
use App\Http\Controllers\PublicSite\HomeController;
use App\Http\Controllers\PublicSite\PublicAdmissionController;
use App\Http\Controllers\PublicSite\PublicFeeController;
use App\Http\Controllers\PublicSite\PublicResultController;
use App\Http\Controllers\PublicSite\PublicWebsiteController;
use App\Http\Controllers\PublicSite\PwaController;
use App\Http\Controllers\SuperAdmin\DashboardController as SuperAdminDashboardController;
use App\Http\Controllers\SuperAdmin\ImpersonationController;
use App\Livewire\Admin\Academics\AcademicsManager;
use App\Livewire\Admin\Admissions\EnquiryBoard;
use App\Livewire\Admin\Attendance\AttendanceManager;
use App\Livewire\Admin\Cms\CmsManager;
use App\Livewire\Admin\Communication\CommunicationCenter;
use App\Livewire\Admin\Exams\ExamManager;
use App\Livewire\Admin\Extras\CampusExtrasManager;
use App\Livewire\Admin\Fees\FeeManager;
use App\Livewire\Admin\Reports\AnalyticsDashboard;
use App\Livewire\Admin\SchoolSettingsManager;
use App\Livewire\Admin\Students\StudentDirectory;
use App\Livewire\Portal\PortalWorkspace;
use App\Livewire\SuperAdmin\PlanManager;
use App\Livewire\SuperAdmin\SchoolDirectory;
use Illuminate\Support\Facades\Route;

// Public School Website (tenant-scoped when domain/subdomain/demo resolves)
Route::get('/', HomeController::class)->name('public.home');
Route::get('/about', static fn () => app(PublicWebsiteController::class)->page('about'))->name('public.about');
Route::get('/academics', static fn () => app(PublicWebsiteController::class)->page('academics'))->name('public.academics');
Route::get('/facilities', static fn () => app(PublicWebsiteController::class)->page('facilities'))->name('public.facilities');
Route::get('/admissions', [PublicWebsiteController::class, 'admissions'])->name('public.admissions');
Route::get('/privacy-policy', static fn () => app(PublicWebsiteController::class)->page('privacy-policy'))->name('public.privacy');
Route::get('/terms', static fn () => app(PublicWebsiteController::class)->page('terms'))->name('public.terms');
Route::get('/page/{slug}', [PublicWebsiteController::class, 'page'])
    ->whereIn('slug', ['about', 'academics', 'facilities', 'admissions', 'privacy-policy', 'terms'])
    ->name('public.page');
Route::get('/staff', [PublicWebsiteController::class, 'staff'])->name('public.staff');
Route::get('/achievements', [PublicWebsiteController::class, 'achievements'])->name('public.achievements');
Route::get('/testimonials', [PublicWebsiteController::class, 'testimonials'])->name('public.testimonials');
Route::get('/gallery', [PublicWebsiteController::class, 'gallery'])->name('public.gallery');
Route::get('/events', [PublicWebsiteController::class, 'events'])->name('public.events');
Route::get('/notices', [PublicWebsiteController::class, 'notices'])->name('public.notices');
Route::get('/notices/{notice}', [PublicWebsiteController::class, 'showNotice'])->name('public.notices.show');
Route::get('/news', [PublicWebsiteController::class, 'news'])->name('public.news');
Route::get('/news/{event}', [PublicWebsiteController::class, 'showNews'])->name('public.news.show');
Route::get('/contact', [PublicWebsiteController::class, 'contact'])->name('public.contact');
Route::post('/contact', [PublicWebsiteController::class, 'submitContact'])->middleware('throttle:public-form')->name('public.contact.submit');
Route::get('/apply', [PublicAdmissionController::class, 'create'])->name('public.apply');
Route::post('/apply', [PublicAdmissionController::class, 'store'])->middleware('throttle:public-form')->name('public.apply.store');
Route::get('/sitemap.xml', [PublicWebsiteController::class, 'sitemap'])->name('public.sitemap');
Route::get('/verify/certificate/{hash}', CertificateVerifyController::class)->name('public.certificate.verify');

// Public Fee & Result Routes
Route::get('/results', [PublicResultController::class, 'index'])->name('public.results');
Route::post('/results', [PublicResultController::class, 'lookup'])->middleware('throttle:result-lookup')->name('public.results.lookup');
Route::get('/results/{result}/pdf', [PublicResultController::class, 'downloadPdf'])->name('public.results.pdf');
Route::get('/pay', [PublicFeeController::class, 'index'])->name('public.pay');
Route::post('/pay', [PublicFeeController::class, 'lookup'])->middleware('throttle:public-form')->name('public.pay.lookup');
Route::get('/pay/{token}', [PublicFeeController::class, 'checkout'])->name('public.pay.checkout');
Route::get('/pay/{token}/pending', [PublicFeeController::class, 'pendingRedirect'])->name('public.pay.pending');
Route::post('/pay/{token}/demo-simulate', [PublicFeeController::class, 'simulateWebhookPayment'])->name('public.pay.demo-simulate');

// PWA Endpoints
Route::get('/manifest.webmanifest', [PwaController::class, 'manifest'])->name('pwa.manifest');
Route::get('/sw.js', [PwaController::class, 'serviceWorker'])->name('pwa.sw');

// Passwordless Parent Portal OTP Login
Route::get('/portal/login', [PortalOtpController::class, 'showLogin'])->name('portal.login');
Route::post('/portal/login/send-otp', [PortalOtpController::class, 'sendOtp'])->middleware('throttle:otp')->name('portal.otp.send');
Route::post('/portal/login/verify-otp', [PortalOtpController::class, 'verifyOtp'])->middleware('throttle:otp')->name('portal.otp.verify');

// Public media assets (stored outside public/, safe image streaming)
Route::get('/media/{file}', [PrivateFileController::class, 'publicAsset'])->name('files.public-asset');

// Locale & Theme Preferences
Route::post('/locale', [AuthController::class, 'switchLocale'])->name('locale.switch');
Route::post('/theme', [AuthController::class, 'toggleDarkMode'])->name('theme.toggle');

// Authentication
Route::middleware('guest')->group(function (): void {
    Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
    Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:20,1')->name('login.store');
});

Route::middleware('auth')->group(function (): void {
    Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

    // Signed private file streaming (authorization checked via PrivateFilePolicy)
    Route::get('/files/signed/{file}', [PrivateFileController::class, 'show'])->name('files.signed');

    // 2FA Challenge & Settings
    Route::get('/two-factor/challenge', [TwoFactorController::class, 'showChallenge'])->name('two-factor.challenge');
    Route::post('/two-factor/challenge', [TwoFactorController::class, 'verifyChallenge'])->middleware('throttle:login')->name('two-factor.verify');
    Route::get('/security/two-factor', [TwoFactorController::class, 'showSettings'])->name('two-factor.settings');
    Route::post('/security/two-factor', [TwoFactorController::class, 'enable'])->name('two-factor.enable');
    Route::delete('/security/two-factor', [TwoFactorController::class, 'disable'])->name('two-factor.disable');

    // Stop Super Admin impersonation (callable while impersonating a school user)
    Route::delete('/impersonate', [ImpersonationController::class, 'destroy'])->name('super-admin.impersonate.stop');
});

// Super Admin (Codevexa Platform Console)
Route::middleware(['auth', '2fa', 'super.admin'])
    ->prefix('super-admin')
    ->name('super-admin.')
    ->group(function (): void {
        Route::get('/', SuperAdminDashboardController::class)->name('dashboard');
        Route::get('/schools', SchoolDirectory::class)->name('schools');
        Route::get('/plans', PlanManager::class)->name('plans');
        Route::post('/schools/{school}/impersonate', [ImpersonationController::class, 'store'])->name('impersonate.start');
    });

// School Admin / Staff Back-Office
Route::middleware(['auth', '2fa', 'school.context', 'staff.role'])
    ->prefix('admin')
    ->name('admin.')
    ->group(function (): void {
        Route::get('/', AdminDashboardController::class)->name('dashboard');
        Route::get('/admissions', EnquiryBoard::class)->middleware('module:admissions')->name('admissions');
        Route::get('/students', StudentDirectory::class)->middleware('module:students')->name('students');
        Route::get('/academics', AcademicsManager::class)->name('academics');
        Route::get('/attendance', AttendanceManager::class)->middleware('module:attendance')->name('attendance');
        Route::get('/fees', FeeManager::class)->middleware('module:fees')->name('fees');
        Route::get('/fees/receipts/{payment}', [PublicFeeController::class, 'downloadReceipt'])->name('fees.receipt');
        Route::get('/exams', ExamManager::class)->middleware('module:exams')->name('exams');
        Route::get('/cms', CmsManager::class)->middleware('module:website')->name('cms');
        Route::get('/communication', CommunicationCenter::class)->name('communication');
        Route::get('/settings', SchoolSettingsManager::class)->name('settings');
        Route::get('/reports', AnalyticsDashboard::class)->middleware('module:reports')->name('reports');
        Route::get('/extras', CampusExtrasManager::class)->name('extras');
        Route::get('/module/{module}', static fn (string $module) => view('admin.module-placeholder', ['module' => $module]))
            ->whereAlphaNumeric('module')
            ->name('module.placeholder');
    });

// Parent / Student / Teacher Portal
Route::middleware(['auth', 'school.context'])
    ->prefix('portal')
    ->name('portal.')
    ->group(function (): void {
        Route::get('/', PortalWorkspace::class)->name('home');
    });
