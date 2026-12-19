<?php

namespace App\Providers;

use App\Enums\OrgRole;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    // register services
    public function register(): void
    {
        //
    }

    // boot app settings
    public function boot(): void
    {
        // force https on vercel production
        if ($this->app->environment('production')) {
            URL::forceScheme('https');
        }

        // pass user orgs and admin flag to navbar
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
