<?php

namespace App\Providers;

use App\Contracts\MetaMarketingClient;
use App\Services\Meta\GraphMetaMarketingClient;
use Illuminate\Support\ServiceProvider;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        $this->app->bind(MetaMarketingClient::class, GraphMetaMarketingClient::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        //
    }
}
