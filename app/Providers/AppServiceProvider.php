<?php

namespace App\Providers;

use App\Models\User;
use App\Support\DbContext;
use Illuminate\Auth\Events\Authenticated;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        Paginator::useBootstrapFive();   // pagination links styled for Bootstrap

        /*
         * Row-Level Security needs to know WHO is calling before any query on
         * job_requests runs. Route-model binding ({jobRequest}) happens BEFORE
         * the SetDatabaseContext middleware, so without this listener the row
         * is invisible to PostgreSQL and the page answers 404.
         * The event fires the moment the session user is loaded.
         */
        Event::listen(Authenticated::class, function (Authenticated $event) {
            if ($event->user instanceof User) {
                DbContext::set($event->user);
            }
        });

        // API: Sanctum fires this event when a Bearer token is accepted, before it records
        // last_used_at. Setting the context here lets Row-Level Security allow that update.
        Event::listen(\Laravel\Sanctum\Events\TokenAuthenticated::class, function ($event) {
            $owner = $event->token->tokenable ?? null;
            if ($owner instanceof User) {
                DbContext::set($owner);
            }
        });
    }
}
