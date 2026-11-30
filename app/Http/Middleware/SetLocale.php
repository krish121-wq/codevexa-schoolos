<?php

namespace App\Http\Middleware;

use App\Support\TenantContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\App;
use Symfony\Component\HttpFoundation\Response;

class SetLocale
{
    /**
     * @var list<string>
     */
    private const SUPPORTED = ['en', 'hi'];

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();
        $school = app(TenantContext::class)->school();

        $candidate = $request->session()->get('locale')
            ?? ($user !== null ? $user->locale : null)
            ?? ($school !== null ? $school->default_locale : null)
            ?? config('app.locale', 'en');

        $locale = in_array($candidate, self::SUPPORTED, true) ? $candidate : 'en';
        App::setLocale($locale);

        return $next($request);
    }
}
