<?php

namespace App\Providers;

use App\Services\StatusCatalog;
use Illuminate\Support\Carbon;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->singleton(StatusCatalog::class);

        // Windows bind mounts make Blade's per-file timestamp stat the slow part
        // of every page. Compiled views are reused until `php artisan view:clear`.
        if (! filter_var(env('VIEW_CHECK_CACHE_TIMESTAMPS', false), FILTER_VALIDATE_BOOL)) {
            config(['view.check_cache_timestamps' => false]);
        }

        $compiled = '/tmp/laravel-views';

        if (PHP_OS_FAMILY !== 'Windows' && (is_dir($compiled) || @mkdir($compiled, 0777, true)) && is_writable($compiled)) {
            config(['view.compiled' => $compiled]);
        }
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Carbon::setLocale(config('app.locale'));
    }
}
