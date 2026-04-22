<?php

namespace App\Providers;

use Illuminate\Support\Facades\Gate;
use Laravel\Horizon\Horizon;
use Laravel\Horizon\HorizonApplicationServiceProvider;

class HorizonServiceProvider extends HorizonApplicationServiceProvider
{
    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        parent::boot();

        // Horizon only accessible to authenticated users
        Horizon::auth(function ($request) {
            return auth()->check() && Gate::allows('viewHorizon', auth()->user());
        });

        // Horizon::routeSmsNotificationsTo('15556667777');
        // Horizon::routeMailNotificationsTo('example@example.com');
        // Horizon::routeSlackNotificationsTo('slack-webhook-url', '#channel');
    }

    /**
     * Register the Horizon gate.
     *
     * This gate determines who can access Horizon in non-local environments.
     */
    protected function gate(): void
    {
        Gate::define('viewHorizon', function ($user = null) {
            // Allow any authenticated user to access Horizon
            // You can restrict to specific emails by uncommenting and adding emails below:
            // return in_array(optional($user)->email, [
            //     'admin@example.com',
            // ]);
            return !is_null($user);
        });
    }
}
