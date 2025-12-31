<?php

namespace App\RepScore\Verification\Factories;

use App\RepScore\Verification\Contracts\ActionVerificationHandlerInterface;
use App\RepScore\Verification\Handlers\ApiActionVerificationHandler;
use App\RepScore\Verification\Handlers\PoolPerformanceVerificationHandler;
use App\RepScore\Verification\Handlers\ReferralVerificationHandler;
use App\RepScore\Verification\Handlers\StreakVerificationHandler;
use App\RepScore\Verification\Handlers\TelegramGroupVerificationHandler;
use App\RepScore\Verification\Handlers\TxNumNexusVerificationHandler;
use App\RepScore\Verification\Handlers\PrimeDelegationCheckHandler;
use App\RepScore\Verification\Handlers\PrimeBalanceCheckHandler;
use App\RepScore\Verification\Handlers\WalletVerificationHandler;
use App\RepScore\Verification\Handlers\TelegramApiVerificationHandler;
use App\RepScore\Verification\Handlers\MainnetMigrationVerificationHandler;
use App\RepScore\Verification\Handlers\ClearProfileAddressHandler;
use InvalidArgumentException;

class ActionVerificationHandlerFactory
{
    /**
     * Returns an instance of ActionVerificationHandlerInterface based on the script path.
     *
     * @param string $scriptPath
     * @return ActionVerificationHandlerInterface
     */
    public function make(string $scriptPath): ActionVerificationHandlerInterface
    {
        $mappings = [
            'TelegramGroupVerification' => TelegramGroupVerificationHandler::class,
            'streak_verification'         => StreakVerificationHandler::class,
            'referral_verification'       => ReferralVerificationHandler::class,
            'TxNumNexusVerification'     => TxNumNexusVerificationHandler::class,
            'PoolPerformanceVerification' => PoolPerformanceVerificationHandler::class,
            'PoolTotalBlocksVerification' => PoolPerformanceVerificationHandler::class,
            'PrimeDelegationCheck'        => PrimeDelegationCheckHandler::class,
            'PrimeBalanceCheck'           => PrimeBalanceCheckHandler::class,
            'WalletVerification'          => WalletVerificationHandler::class,
            'TelegramApiVerifier'         => TelegramApiVerificationHandler::class,
            'MainnetMigrationVerification' => MainnetMigrationVerificationHandler::class,
            'ClearProfileAddress'         => ClearProfileAddressHandler::class,
            // Add additional mappings as needed.
        ];

        if (isset($mappings[$scriptPath])) {
            return app($mappings[$scriptPath]);
        }

        // Default to the API-based handler.
        return app(ApiActionVerificationHandler::class);
    }
}
