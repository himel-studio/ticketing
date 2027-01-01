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
        RateLimiter::for('ticketing-login', function (Request $request): array {
            $email = $request->input('email');
            $account = is_string($email) ? strtolower(trim($email)) : '';

            return [
                Limit::perMinute(60)->by('global'),
                Limit::perMinute(10)->by('ip:'.$request->ip()),
                Limit::perMinute(20)->by('account:'.hash('sha256', $account)),
            ];
        });

        RateLimiter::for('ticketing-api', function (Request $request): array {
            $identity = $request->user()
                ? 'user:'.$request->user()->getAuthIdentifier()
                : 'ip:'.$request->ip();

            $limits = [
                Limit::perMinute(120)->by('all:'.$identity),
            ];

            if (! $request->isMethodSafe()) {
                $limits[] = Limit::perMinute(30)->by('write:'.$identity);
            }

            return $limits;
        });
    }
}
