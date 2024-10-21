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
    protected $txAmount;
    protected $maxRetries = 12; // Max retries (240 seconds total waiting time)
    protected $retryInterval = 20; // Retry every 20 seconds

    public function __construct(FaucetRequest $faucetRequest, $txAmount)
    {
        $this->faucetRequest = $faucetRequest;
        $this->txAmount = $txAmount; // This should be in Lovelace (smallest unit of ADA)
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
            'initialBalance' => $initialBalance
        ]);

        while ($retries < $this->maxRetries) {
            try {
                // Fetch current balance
                $currentBalance = $this->getBalanceFromBlockscout($destinationAddress);

                if ($currentBalance === null) {
                    Log::error('Failed to fetch current balance from Blockscout');
                    throw new Exception('Failed to fetch current balance from Blockscout');
                }

                Log::info('Current balance fetched from Blockscout', [
                    'currentBalance' => $currentBalance,
                    'initialBalance' => $initialBalance,
                    'txAmount' => $this->txAmount
                ]);

                // Convert the amount from Lovelace (ADA smallest unit) to Wei (EVM smallest unit)
                $txAmountInWei = bcmul($this->txAmount, bcpow('10', '12')); // Convert ADA amount (Lovelace) to Wei

                // Check if the balance has increased by at least 95 APEX (in Lovelace)
                if (($currentBalance - $initialBalance) >= $txAmountInWei) {
                    Log::info('Transaction confirmed on Nexus network via balance change', [
                        'txAmount' => $this->txAmount,
                        'txAmountInWei' => $txAmountInWei,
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
    private function getBalanceFromBlockscout($address)
    {
        try {
            // API URL to check balance on Nexus (adjust to appropriate network)
            $apiUrl = "https://explorer-testnet.af.route3.dev/api/?module=account&action=eth_get_balance&address={$address}";

            // Send GET request to Blockscout API
            $response = Http::get($apiUrl);

            if ($response->failed()) {
                Log::error('Failed to query Blockscout API for balance check', ['response' => $response->body()]);
                return null;
            }

            $result = $response->json();
            $balance = hexdec($result['result']); // Convert balance from hex to decimal
            return $balance;
        } catch (Exception $e) {
            Log::error('Error fetching balance from Blockscout', ['error' => $e->getMessage()]);
            return null;
        }
    }

    public function failed(Exception $exception)
    {
        Log::error('Job ConfirmNexusTransaction failed', ['error' => $exception->getMessage()]);
        $this->faucetRequest->update(['status' => 'failed']);
    }
}
