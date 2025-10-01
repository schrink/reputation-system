<?php

namespace App\RepScore\Verification\Factories;

use App\RepScore\Verification\Contracts\FormVerificationHandlerInterface;
use App\RepScore\Verification\Handlers\ApiFormVerificationHandler;
use App\RepScore\Verification\Handlers\DeveloperPortalAccountHandler;
use App\RepScore\Verification\Handlers\EVMWalletVerificationHandler;
use App\RepScore\Verification\Handlers\FaucetVerificationHandler;
use App\RepScore\Verification\Handlers\PoolMetadataVerificationHandler;
use App\RepScore\Verification\Handlers\SubmitTweetForVerificationHandler;
use App\RepScore\Verification\Handlers\UTXOWalletVerificationHandler;
use App\RepScore\Verification\Handlers\EventCodeVerifierHandler;
use InvalidArgumentException;

class FormVerificationHandlerFactory
{
    /**
     * Returns an instance of FormVerificationHandlerInterface based on the script path.
     *
     * @param string|null $scriptPath
     * @return FormVerificationHandlerInterface
     *
     * @throws InvalidArgumentException If no handler is registered for the script path.
     */
    public function make(?string $scriptPath): FormVerificationHandlerInterface
    {
        // Map script paths to handler classes.
        $mappings = [
            'developer_portal_account' => DeveloperPortalAccountHandler::class,
            'PoolRegistrationVerification' => PoolMetadataVerificationHandler::class,
            'tweet_verification' => SubmitTweetForVerificationHandler::class,
            'faucet_verification' => FaucetVerificationHandler::class,
            'evm_wallet_verification' => EVMWalletVerificationHandler::class,
            'utxo_wallet_verification' => UTXOWalletVerificationHandler::class,
            'event_code_verifier' => EventCodeVerifierHandler::class,

            // Add new mappings here.
        ];

        if ($scriptPath && isset($mappings[$scriptPath])) {
            return app($mappings[$scriptPath]);
        }

        // Default to API-based verification if a script_path is provided
        // or if no script_path is specified.
        return app(ApiFormVerificationHandler::class);
    }
}
