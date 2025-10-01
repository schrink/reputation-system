<?php
namespace App\RepScore\Verification;

use App\RepScore\Verification\Contracts\Verifier;
use App\RepScore\Verification\Verifiers\ActionVerifier;
use App\RepScore\Verification\Verifiers\DefaultVerifier;
use App\RepScore\Verification\Verifiers\DisplayTextVerifier;
use App\RepScore\Verification\Verifiers\FormVerifier;
use App\RepScore\Verification\Verifiers\GenerateCode;
use App\RepScore\Verification\Verifiers\ManualVerifier;
use App\RepScore\Verification\Verifiers\OAuthVerifier;
use App\RepScore\Verification\Verifiers\QuizVerifier;
use App\RepScore\Verification\Verifiers\SocialLoginVerifier;
use App\RepScore\Verification\Verifiers\TelegramApiVerifier;
use App\RepScore\Verification\Verifiers\VideoVerifier;
use App\RepScore\Verification\Verifiers\WalletVerifier;

class VerificationFactory
{
    protected $mappings = [
        'manual' => ManualVerifier::class,
        'quiz' => QuizVerifier::class,
        'social' => SocialLoginVerifier::class,
        'watch_video' => VideoVerifier::class,
        'wallet' => WalletVerifier::class,
        'input_fields' => FormVerifier::class,
        'oauth' => OAuthVerifier::class,
        'execute_action' => ActionVerifier::class,
        'display_text' => DisplayTextVerifier::class,
        'generate_code' => GenerateCode::class,
        'telegram_api' => TelegramApiVerifier::class,
        // Add new mappings here
    ];

    public function make(string $type): Verifier
    {
        if (!isset($this->mappings[$type])) {
            throw new \InvalidArgumentException("No verifier registered for type: {$type}");
        }

        return app()->make($this->mappings[$type]);
    }
}
