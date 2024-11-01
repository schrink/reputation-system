<?php

namespace App\Jobs;

use App\Models\FaucetRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Exception;

class ConfirmNexusTransaction implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $faucetRequest;
    protected $txAmount; // Expected transaction amount in Lovelace (smallest unit of ADA)
    protected $maxRetries = 12; // Max retries
    protected $retryInterval = 20; // Retry every 20 seconds

    public function __construct(FaucetRequest $faucetRequest, $txAmount)
    {
        $this->faucetRequest = $faucetRequest;
        $this->txAmount = $txAmount; // Amount in Lovelace
    }

    public function handle()
    {
        $retries = 0;
        $destinationAddress = $this->faucetRequest->address;

        Log::info('Starting Nexus transaction confirmation', [
            'address' => $destinationAddress,
            'txAmount' => $this->txAmount
        ]);

        // Fetch initial balance when the job starts
        $initialBalance = $this->getBalanceFromBlockscout($destinationAddress);
        if ($initialBalance === null) {
            Log::error('Failed to fetch initial balance from Blockscout');
            throw new Exception('Failed to fetch initial balance from Blockscout');
        }

        Log::info('Initial balance fetched from Blockscout', [
            'initialBalance' => $this->weiToEther($initialBalance) . ' ETH'
        ]);

        while ($retries < $this->maxRetries) {
            try {
                // Fetch current balance
                $currentBalance = $this->getBalanceFromBlockscout($destinationAddress);

                if ($currentBalance === null) {
                    Log::error('Failed to fetch current balance from Blockscout');
                    throw new Exception('Failed to fetch current balance from Blockscout');
                }

                $txAmountInWei = bcmul($this->txAmount, bcpow('10', '12')); // Convert Lovelace (ADA) to Wei (ETH)

                Log::info('Current balance fetched from Blockscout', [
                    'currentBalance' => $this->weiToEther($currentBalance) . ' ETH',
                    'initialBalance' => $this->weiToEther($initialBalance) . ' ETH',
                    'txAmountInWei' => $txAmountInWei . ' Wei'
                ]);

                // Check if the balance increased by at least the transaction amount
                if (bccomp(bcsub($currentBalance, $initialBalance), $txAmountInWei) >= 0) {
                    Log::info('Transaction confirmed on Nexus network via balance change', [
                        'txAmount' => $this->weiToEther($txAmountInWei) . ' ETH'
                    ]);

                    $this->faucetRequest->update(['status' => 'finished']);
                    return;
                }

                Log::info('Waiting for transaction confirmation via balance change', [
                    'retries' => $retries,
                    'destinationAddress' => $destinationAddress,
                    'txAmount' => $this->txAmount,
                ]);

                $retries++;
                sleep($this->retryInterval); // Wait before retrying
            } catch (Exception $e) {
                Log::error('Transaction confirmation failed', ['error' => $e->getMessage()]);
                throw $e;
            }
        }

        // If max retries exceeded, mark as failed
        Log::error('Transaction confirmation timeout via balance check', ['destinationAddress' => $destinationAddress]);
        $this->faucetRequest->update(['status' => 'failed']);
    }

    // Fetch the balance from Blockscout API
// Fetch the balance from Blockscout API
    private function getBalanceFromBlockscout($address)
    {
        try {
            // API URL to check balance on Nexus
            $apiUrl = "https://explorer.nexus.testnet.apexfusion.org/api/?module=account&action=eth_get_balance&address={$address}";

            // Send GET request to Blockscout API
            $response = Http::get($apiUrl);

            if ($response->failed()) {
                Log::error('Failed to query Blockscout API for balance check', ['response' => $response->body()]);
                return null;
            }

            $result = $response->json();

            // Use gmp_init to safely convert hex to decimal
            $balance = gmp_strval(gmp_init($result['result'], 16)); // Convert balance from hex to decimal (in Wei)
            return $balance;
        } catch (Exception $e) {
            Log::error('Error fetching balance from Blockscout', ['error' => $e->getMessage()]);
            return null;
        }
    }

// Convert Wei to Ether (or more readable form)
    private function weiToEther($weiAmount)
    {
        // Use bcdiv for high precision division (18 decimal places for ETH conversion)
        return bcdiv($weiAmount, bcpow('10', '18', 18), 18); // Convert from Wei (smallest unit of ETH) to ETH
    }

    public function failed(Exception $exception)
    {
        try {
            Log::error('Job ConfirmNexusTransaction failed', ['error' => $exception->getMessage()]);
            $this->faucetRequest->update(['status' => 'failed']);
        } catch (\Illuminate\Database\QueryException $e) {
            if ($e->errorInfo[1] == 1062) {
                // Duplicate entry error, generate a new UUID and retry
                $newUuid = (string)\Illuminate\Support\Str::uuid();
                \DB::table('failed_jobs')->insert([
                    'uuid' => $newUuid,
                    'connection' => 'redis',
                    'queue' => 'confirmations',
                    'payload' => json_encode([
                        'pushedAt' => now()->timestamp,
                        'uuid' => $newUuid,
                        'timeout' => null,
                        'tags' => ["App\\Models\\FaucetRequest:{$this->faucetRequest->id}"],
                        'id' => $newUuid,
                        'displayName' => 'App\\Jobs\\ConfirmNexusTransaction',
                        'backoff' => null,
                        'job' => 'Illuminate\\Queue\\CallQueuedHandler@call',
                        'maxTries' => null,
                        'type' => 'job',
                        'failOnTimeout' => false,
                        'silenced' => false,
                        'retryUntil' => null,
                        'data' => [
                            'command' => serialize($this),
                            'commandName' => 'App\\Jobs\\ConfirmNexusTransaction'
                        ],
                        'maxExceptions' => null,
                        'attempts' => 3
                    ]),
                    'exception' => $exception->getMessage(),
                    'failed_at' => now()
                ]);
            } else {
                throw $e;
            }
        }
    }
}
