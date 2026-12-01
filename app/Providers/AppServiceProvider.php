<?php

namespace App\Providers;

use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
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
          URL::forceScheme('https');

        // Patient lookup reads personal data from HOSxP: limit per user (not per IP,
        // since many hospital PCs share one address).
        RateLimiter::for('patient-search', function (Request $request) {
            return Limit::perMinute(30)
                ->by($request->user()?->id ?: $request->ip())
                ->response(function (Request $request, array $headers) {
                    return response()->json([
                        'success' => false,
                        'message' => 'ค้นหาถี่เกินไป กรุณารอสักครู่แล้วลองใหม่อีกครั้ง',
                    ], 429, $headers);
                });
        });
    }
}
