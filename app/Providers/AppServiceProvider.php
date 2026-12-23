<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Http\Request;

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
        foreach (['travel-auth'=>10, 'travel-recovery'=>5, 'travel-live'=>60] as $name=>$maximum) {
            RateLimiter::for($name, fn(Request $request) => Limit::perMinute($maximum)
                ->by($request->route()->getName().'|'.$request->ip()));
        }
    }
}
