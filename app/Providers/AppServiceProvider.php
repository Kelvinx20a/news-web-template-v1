<?php

namespace App\Providers;

use App\Services\DbLabelLocalizer;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(DbLabelLocalizer::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        View::share('labels', $this->app->make(DbLabelLocalizer::class));
    }
}
