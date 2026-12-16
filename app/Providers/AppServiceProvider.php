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
            $user = auth()->user();

            if ($user?->isOwner()) {
                $cacheKey = '_aglin_stok_alert_counts_'.$user->id_user;
                $request = app()->bound('request') ? request() : null;
                $cached = $request?->attributes->get($cacheKey);

                if (! is_array($cached)) {
                    $stats = Barang::query()
                        ->whereColumn('stok', '<=', 'stok_minimum')
                        ->selectRaw('COUNT(*) as menipis_count, COALESCE(SUM(CASE WHEN stok = 0 THEN 1 ELSE 0 END), 0) as habis_count')
                        ->toBase()
                        ->first();

                    $cached = [
                        'menipis' => (int) ($stats->menipis_count ?? 0),
                        'habis' => (int) ($stats->habis_count ?? 0),
                    ];

                    $request?->attributes->set($cacheKey, $cached);
                }

                $stokMenipisCount = $cached['menipis'];
                $stokHabisCount = $cached['habis'];
            }

            $view->with([
                'stokMenipisCount' => $stokMenipisCount,
                'stokHabisCount' => $stokHabisCount,
            ]);
        });
    }
}
