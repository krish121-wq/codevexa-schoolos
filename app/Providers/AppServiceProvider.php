<?php

namespace App\Providers;

use App\Contracts\VirusScannerInterface;
use App\Models\AuditLog;
use App\Models\PrivateFile;
use App\Models\Role;
use App\Models\School;
use App\Policies\AuditLogPolicy;
use App\Policies\PrivateFilePolicy;
use App\Policies\RolePolicy;
use App\Policies\SchoolPolicy;
use App\Services\Security\NoopVirusScanner;
use App\Support\TenantContext;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(TenantContext::class);
        $this->app->bind(VirusScannerInterface::class, NoopVirusScanner::class);

        if ($this->app->environment('local') && class_exists(\Laravel\Telescope\TelescopeServiceProvider::class)) {
            $this->app->register(\Laravel\Telescope\TelescopeServiceProvider::class);
            $this->app->register(TelescopeServiceProvider::class);
        }
    }

    public function boot(): void
    {
        Model::preventLazyLoading(! app()->isProduction());

        Gate::policy(School::class, SchoolPolicy::class);
        Gate::policy(Role::class, RolePolicy::class);
        Gate::policy(PrivateFile::class, PrivateFilePolicy::class);
        Gate::policy(AuditLog::class, AuditLogPolicy::class);

        RateLimiter::for('login', static function (Request $request): Limit {
            $email = strtolower(trim((string) $request->input('email')));

            return Limit::perMinute(5)->by($request->ip().'|'.$email);
        });

        RateLimiter::for('otp', static function (Request $request): Limit {
            return Limit::perMinute(5)->by($request->ip().'|'.preg_replace('/\D+/', '', (string) $request->input('phone')));
        });

        RateLimiter::for('public-form', static function (Request $request): Limit {
            return Limit::perMinute(10)->by($request->ip());
        });

        RateLimiter::for('result-lookup', static function (Request $request): Limit {
            return Limit::perMinute(5)->by($request->ip());
        });
    }
}
