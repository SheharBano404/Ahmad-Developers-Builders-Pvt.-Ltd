<?php

namespace App\Providers;

use App\Observers\ContentObserver;
use App\Policies\ContentPolicy;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        foreach (ContentObserver::MODELS as $model) {
            Gate::policy($model, ContentPolicy::class);
            $model::observe(ContentObserver::class);
        }
    }
}
