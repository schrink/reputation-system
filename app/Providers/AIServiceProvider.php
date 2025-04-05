<?php

namespace App\Providers;

use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Facades\URL;

class AIServiceProvider extends ServiceProvider
{
    /**
     * Register services.
     *
     * @return void
     */
    public function register()
    {
        // Register the QuestService
        $this->app->singleton('App\Services\QuestService', function ($app) {
            return new \App\Services\QuestService();
        });
    }

    /**
     * Bootstrap services.
     *
     * @return void
     */
    public function boot()
    {
        // Configure URLs to use HTTPS for reputation domain
        $repDomain = env('REP_DOMAIN');
        if ($repDomain) {
            URL::forceScheme('https');
        }
    }
} 