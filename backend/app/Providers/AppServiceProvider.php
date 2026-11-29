<?php

namespace App\Providers;

use App\Observers\ContentObserver;
use App\Policies\ContentPolicy;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        RateLimiter::for('website-enquiries', fn (Request $request) => Limit::perMinute(5)->by($request->ip()));

        foreach (ContentObserver::MODELS as $model) {
            Gate::policy($model, ContentPolicy::class);
            $model::observe(ContentObserver::class);
        }
    }
}
