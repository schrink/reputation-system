<?php
namespace App\Providers;

use App\RepScore\Verification\VerificationFactory;
use App\RepScore\Verification\Verifiers\ActionVerifier;
use App\RepScore\Verification\Verifiers\DefaultVerifier;
use App\RepScore\Verification\Verifiers\DisplayTextVerifier;
use App\RepScore\Verification\Verifiers\FormVerifier;
use App\RepScore\Verification\Verifiers\ManualVerifier;
use App\RepScore\Verification\Verifiers\OAuthVerifier;
use App\RepScore\Verification\Verifiers\QuizVerifier;
use App\RepScore\Verification\Verifiers\ReadContentVerifier;
use App\RepScore\Verification\Verifiers\ReferralVerifier;
use App\RepScore\Verification\Verifiers\ScriptVerifier;
use App\RepScore\Verification\Verifiers\SocialLoginVerifier;
use App\RepScore\Verification\Verifiers\StreakVerifier;
use App\RepScore\Verification\Verifiers\TelegramApiVerifier;
use App\RepScore\Verification\Verifiers\VideoVerifier;
use App\RepScore\Verification\Verifiers\WalletVerifier;
use Illuminate\Support\ServiceProvider;

class VerificationServiceProvider extends ServiceProvider
{
    public function register()
    {
        $this->app->singleton(VerificationFactory::class, function ($app) {
            return new VerificationFactory();
        });
    }

    public function boot()
    {
        // Register verifiers
        $this->app->bind(ActionVerifier::class);
        $this->app->bind(DefaultVerifier::class);
        $this->app->bind(FormVerifier::class);
        $this->app->bind(ManualVerifier::class);
        $this->app->bind(OAuthVerifier::class);
        $this->app->bind(QuizVerifier::class);
        $this->app->bind(ReadContentVerifier::class);
        $this->app->bind(ReferralVerifier::class);
        $this->app->bind(DisplayTextVerifier::class);
        $this->app->bind(ScriptVerifier::class);
        $this->app->bind(SocialLoginVerifier::class);
        $this->app->bind(StreakVerifier::class);
        $this->app->bind(TelegramApiVerifier::class);
        $this->app->bind(VideoVerifier::class);
        $this->app->bind(WalletVerifier::class);
    }
}
