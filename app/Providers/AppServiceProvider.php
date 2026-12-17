<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        RateLimiter::for('portal-login', function (Request $request): Limit {
            $buasriId = Str::lower(Str::before(trim((string) $request->input('buasri_id')), '@'));

            return filled($buasriId)
                ? Limit::perMinute(5)->by('buasri|'.$buasriId.'|'.$request->ip())
                : Limit::perMinute(10)->by('google|'.$request->ip());
        });
    }
}
