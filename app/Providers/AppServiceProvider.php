<?php

namespace App\Providers;


use App\Models\ReputationScoreCategory;
use App\Models\User;
use Bugsnag\BugsnagLaravel\Facades\Bugsnag;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\URL;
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

        ReputationScoreCategory::saved(function () {
            Artisan::call('generate:category-colors');
        });

        ReputationScoreCategory::deleted(function () {
            Artisan::call('generate:category-colors');
        });

        // Add CSRF token to meta tags for broadcasting
        if (request()->hasSession()) {
            $token = request()->session()->token();
            view()->share('csrf_token', $token);
        }


        if (app()->environment('local')) {
            URL::forceScheme('https');
        }

        Gate::define('viewPulse', function (User $user) {
            return $user->isSuperAdmin();
        });

        Bugsnag::registerCallback(function ($report) {
            if (request()) {
                $domain = request()->getHost();
                $report->setContext($domain);
                $report->addMetaData(['domain' => ['host' => $domain]]);
            }
        });

        Event::listen('Illuminate\Auth\Events\Login', 'App\Listeners\UpdateLoginStreakListener@handle');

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
