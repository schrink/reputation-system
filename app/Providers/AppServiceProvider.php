<?php

namespace App\Providers;


use Bugsnag\BugsnagLaravel\Facades\Bugsnag;
use Bugsnag\Client;
use Bugsnag\Handler;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\ServiceProvider;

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

        $host = request() ? request()->getHost() : null;
        $keys = config('services.bugsnag_api_keys');

        $apiKey = $keys[$host] ?? 'BUGSNAG_API_KEY';
        // Create a new Bugsnag client with the correct API key.
        $client = Client::make($apiKey);

        // Register the error handler using this new client.
        Handler::register($client);

        // Rebind the 'bugsnag' instance in the container to this new client.
        $this->app->instance('bugsnag', $client);

        Event::listen(function (\SocialiteProviders\Manager\SocialiteWasCalled $event) {
            $event->extendSocialite('telegram', \SocialiteProviders\Telegram\Provider::class);
//            $event->extendSocialite('twitter', \SocialiteProviders\Twitter\Provider::class);
            $event->extendSocialite('youtube', \SocialiteProviders\YouTube\Provider::class);
            $event->extendSocialite('medium', \SocialiteProviders\Medium\Provider::class);
            $event->extendSocialite('discord', \SocialiteProviders\Discord\Provider::class);
            $event->extendSocialite('reddit', \SocialiteProviders\Reddit\Provider::class);
            $event->extendSocialite('tiktok', \SocialiteProviders\TikTok\Provider::class);
            $event->extendSocialite('instagram', \SocialiteProviders\Instagram\Provider::class);
        });
    }
}
