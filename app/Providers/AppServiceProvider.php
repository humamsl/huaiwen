<?php

namespace App\Providers;

use App\Models\ProductCategory;
use App\Models\User;
use App\Services\SettingService;
use App\Support\Seo;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Pagination\Paginator;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\URL;
use Illuminate\Support\Facades\View;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(SettingService::class);
        $this->app->scoped(Seo::class);
    }

    public function boot(): void
    {
        // Strict Eloquent in development: surfaces N+1 queries early.
        Model::preventLazyLoading(! $this->app->isProduction());
        Model::preventSilentlyDiscardingAttributes(! $this->app->isProduction());

        if (str_starts_with((string) config('app.url'), 'https://')) {
            URL::forceScheme('https');
        }

        Password::defaults(fn () => Password::min(10)->letters()->mixedCase()->numbers());

        Paginator::defaultView('vendor.pagination.tailwind');
        Paginator::defaultSimpleView('vendor.pagination.simple-tailwind');

        $this->registerPermissions();
        $this->registerRateLimiters();

        View::composer(['layouts.*', 'components.layouts.*', 'partials.*'], function ($view) {
            $view->with('settings', $this->app->make(SettingService::class));
        });

        View::composer(['partials.navbar', 'partials.footer'], function ($view) {
            // One small query per request, shared by navbar + footer.
            $view->with('navCategories', once(fn () => ProductCategory::query()
                ->active()->ordered()->get(['id', 'name', 'slug', 'icon', 'tagline'])));
        });
    }

    protected function registerPermissions(): void
    {
        // Super administrators receive every permission through Role::hasPermission().
        // No Gate::before bypass, so business rules in policies (e.g. "cannot delete a product
        // that has serial numbers") also apply to super administrators.
        foreach (array_keys(config('permissions')) as $permission) {
            Gate::define($permission, fn (User $user) => $user->hasPermission($permission));
        }
    }

    protected function registerRateLimiters(): void
    {
        // Public serial number lookups: protects the SN database against enumeration.
        RateLimiter::for('warranty-check', function (Request $request) {
            return [
                Limit::perMinute((int) config('huaiwen.warranty_rate_per_minute', 10))->by('wc-m:'.$request->ip()),
                Limit::perDay((int) config('huaiwen.warranty_rate_per_day', 200))->by('wc-d:'.$request->ip()),
            ];
        });

        RateLimiter::for('admin-login', function (Request $request) {
            return [
                Limit::perMinute(5)->by('login:'.strtolower((string) $request->input('email')).'|'.$request->ip()),
                Limit::perMinute(20)->by('login-ip:'.$request->ip()),
            ];
        });

        RateLimiter::for('admin-import', fn (Request $request) => Limit::perMinute(10)->by('import:'.$request->user()?->id));
    }
}
