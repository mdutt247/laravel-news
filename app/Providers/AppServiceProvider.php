<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
//use Illuminate\Http\Resources\Json\JsonResource;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     *
     * @return void
     */
    public function register()
    {
        //
    }

    /**
     * Bootstrap any application services.
     *
     * @return void
     */
    public function boot()
    {
        \Illuminate\Support\Facades\URL::forceRootUrl(config('app.url'));
        \Illuminate\Support\Facades\URL::forceScheme(parse_url(config('app.url'), PHP_URL_SCHEME));
        \Livewire\Livewire::addPersistentMiddleware([
            \Illuminate\Auth\Middleware\EnsureEmailIsVerified::class,
        ]);
    }
}
