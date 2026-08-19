<?php

namespace App\Providers;

use App\Models\Category;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        //
    }

    public function boot(): void
    {
        View::composer('customer.partials.navbar', function ($view) {
            $view->with('navbarCategories', Category::whereNull('parent_id')->with('children')->orderBy('name')->get());
        });

        Blade::if('canAccess', function (string $permissionSlug) {
            $user = auth()->user();
            return $user && $user->hasAccess($permissionSlug);
        });

        Blade::if('canFullAccess', function (string $permissionSlug) {
            $user = auth()->user();
            return $user && $user->hasFullAccess($permissionSlug);
        });
        if ($this->app->environment('production') || env('APP_ENV') === 'production') {
            URL::forceScheme('https');
        }

        if (!file_exists(public_path('storage'))) {
            @symlink(storage_path('app/public'), public_path('storage'));
        }
    }
}
