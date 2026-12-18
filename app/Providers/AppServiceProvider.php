<?php

namespace App\Providers;

use App\Enums\OrgRole;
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

        // Load the signed-in user's organizations once so the navbar can show their org/role and admin link.
        View::composer('layouts.navigation', function ($view) {
            $navOrganizations = Auth::check()
                ? Auth::user()->organizations()->orderBy('name')->get()
                : collect();

            $isOrgAdmin = $navOrganizations->contains(
                fn ($org) => $org->pivot->role === OrgRole::Admin->value
            );

            $view->with([
                'isOrgAdmin' => $isOrgAdmin,
                'navOrganizations' => $navOrganizations,
            ]);
        });
    }
}
