<?php

namespace App\Providers;

use App\Models\Barang;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Blade;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\View\View as IlluminateView;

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
        Blade::component('layouts.app', 'layouts.app');
        Blade::component('layouts.guest', 'layouts.guest');

        if ($this->app->environment('production') || (bool) env('VERCEL', false)) {
            URL::forceScheme('https');
        }

        RateLimiter::for('login', function (Request $request): array {
            $username = Str::lower(trim((string) $request->input('username', '')));

            return [
                Limit::perMinute(5)->by($username.'|'.$request->ip()),
                Limit::perMinute(30)->by('ip|'.$request->ip()),
            ];
        });

        View::composer(['layouts.partials.navbar', 'layouts.partials.sidebar'], function (IlluminateView $view): void {
            $stokMenipisCount = 0;
            $stokHabisCount = 0;

            if (auth()->user()?->isOwner()) {
                $stokMenipisCount = Barang::query()
                    ->whereColumn('stok', '<=', 'stok_minimum')
                    ->count();
                $stokHabisCount = Barang::query()
                    ->where('stok', 0)
                    ->count();
            }

            $view->with([
                'stokMenipisCount' => $stokMenipisCount,
                'stokHabisCount' => $stokHabisCount,
            ]);
        });
    }
}
