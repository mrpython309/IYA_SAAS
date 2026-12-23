<?php

namespace App\Providers;

use App\Support\ContentPollCache;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Events\QueryExecuted;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $timezone = (string) config('signage.timezone', 'Asia/Kolkata');
        if ($timezone !== '') {
            config(['app.timezone' => $timezone]);
            date_default_timezone_set($timezone);
        }

        $viewsPath = config('view.compiled') ?: storage_path('framework/views');
        if (! is_dir($viewsPath)) {
            @mkdir($viewsPath, 0775, true);
        }

        if (! is_dir($viewsPath) || ! is_writable($viewsPath)) {
            config(['view.compiled' => sys_get_temp_dir()]);
        }
    }

    public function boot(ContentPollCache $contentPollCache): void
    {
        $this->app['events']->listen(QueryExecuted::class, $contentPollCache->invalidateAfterWrite(...));

        Paginator::defaultView('pagination.signage');
        Paginator::defaultSimpleView('pagination.signage');

        RateLimiter::for('login', function (Request $request) {
            $email = strtolower((string) $request->input('email'));

            return Limit::perMinute(5)->by($email.'|'.$request->ip());
        });

        RateLimiter::for('tv-pairing', function (Request $request) {
            return Limit::perMinute(10)->by('pairing:'.$request->ip());
        });

        RateLimiter::for('tv', function (Request $request) {
            $token = $request->bearerToken();
            $key = $token ? hash('sha256', $token) : 'guest:'.$request->ip();

            return Limit::perMinute(180)->by('tv:'.$key);
        });
    }
}
