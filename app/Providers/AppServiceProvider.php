<?php

namespace App\Providers;

use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        // Hostinger often blocks proc_open, so composer dump-autoload --scripts may fail.
        // Load helpers explicitly so format_ist() works without relying on Composer "files" autoload.
        $helpers = app_path('Support/helpers.php');
        if (is_file($helpers)) {
            require_once $helpers;
        }
    }

    public function boot(): void
    {
        date_default_timezone_set(config('app.timezone', 'UTC'));

        if ($appUrl = config('app.url')) {
            URL::forceRootUrl($appUrl);
        }

        Paginator::defaultView('vendor.pagination.bootstrap-4');
        Paginator::defaultSimpleView('vendor.pagination.bootstrap-4');
    }
}
