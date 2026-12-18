<?php

namespace App\Providers;

use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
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
        // Force HTTPS links/assets in production (Vercel) to avoid mixed-content errors.
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // The navigation bar needs to know if the user administers any organization.
        // The database check lives here, so the Blade view only displays the result.
        View::composer('layouts.navigation', function ($view) {
            $view->with('isOrgAdmin', Auth::check() && Auth::user()->adminOrganizationIds()->isNotEmpty());
        });
    }
}
