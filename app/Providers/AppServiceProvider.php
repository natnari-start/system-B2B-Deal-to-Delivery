<?php

namespace App\Providers;

use App\Models\User;
use App\Services\SettingService;
use App\Services\WorkspaceContext;
use App\Support\Permissions;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->scoped(SettingService::class);
        $this->app->scoped(WorkspaceContext::class);
    }

    public function boot(): void
    {
        Model::shouldBeStrict(! $this->app->isProduction());

        Gate::define(Permissions::SETTINGS, fn (User $u) => $u->isOwner());
        foreach (array_keys(Permissions::ALL) as $key) {
            Gate::define($key, fn (User $u) => $u->allowedTo($key));
        }
        Gate::define(Permissions::LEADS, fn (User $u) => $u->allowedTo(Permissions::EDIT) || $u->allowedTo(Permissions::MANAGE));
        Gate::define(Permissions::HUB, fn (User $u) => $u->allowedTo(Permissions::MANAGE) || $u->allowedTo(Permissions::TEAM) || $u->allowedTo(Permissions::AUDIT));
    }
}
