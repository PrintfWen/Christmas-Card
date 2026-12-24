<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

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
        RateLimiter::for('reactions', function (Request $request): array {
            $token = $request->input('visitor_token');
            $visitorKey = is_string($token) && $token !== '' ? $token : $request->ip();

            return [
                Limit::perMinute(30)->by('reactions-ip:'.$request->ip()),
                Limit::perMinute(12)->by('reactions-visitor:'.$visitorKey),
            ];
        });

        RateLimiter::for('reaction-state', function (Request $request): Limit {
            return Limit::perMinute(60)->by('reaction-state:'.$request->ip());
        });

        RateLimiter::for('greetings', function (Request $request): array {
            return [
                Limit::perMinutes(10, 5)->by('greetings-ip:'.$request->ip()),
                Limit::perDay(20)->by('greetings-ip-day:'.$request->ip()),
            ];
        });
    }
}
