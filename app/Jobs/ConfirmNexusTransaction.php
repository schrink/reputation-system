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
    protected $initialBalance;
    protected $txAmount;
    protected $maxRetries = 12; // Max retries (240 seconds total waiting time)
    protected $retryInterval = 20; // Retry every 20 seconds

    public function __construct(FaucetRequest $faucetRequest, $txAmount, $initialBalance)
    {
        $this->faucetRequest = $faucetRequest;
        $this->txAmount = $txAmount; // This amount is in Lovelace (Ada's smallest unit)
        $this->initialBalance = $initialBalance; // This should be the balance before the transaction starts
    }

    public function handle()
    {
        $retries = 0;
        $destinationAddress = $this->faucetRequest->address;

        Log::info('Starting Nexus transaction confirmation', [
            'address' => $destinationAddress,
            'txAmount' => $this->txAmount,
            'initialBalance' => $this->initialBalance
        ]);

        while ($retries < $this->maxRetries) {
            try {
                // API URL to check balance on Nexus (adjust to appropriate network)
                $apiUrl = "https://explorer-testnet.af.route3.dev/api/?module=account&action=eth_get_balance&address={$destinationAddress}";

                // Send GET request to Blockscout API
                $response = Http::get($apiUrl);

                if ($response->failed()) {
                    Log::error('Failed to query Blockscout API for balance check', ['response' => $response->body()]);
                    throw new Exception('Failed to query Blockscout API for balance check');
                }

                $result = $response->json();
                $currentBalance = hexdec($result['result']); // Convert balance from hex to decimal

                Log::info('Current balance fetched from Blockscout', [
                    'currentBalance' => $currentBalance,
                    'initialBalance' => $this->initialBalance,
                    'txAmount' => $this->txAmount
                ]);

                // Convert the amount from Lovelace (Ada smallest unit) to WEI (EVM smallest unit)
                $txAmountInWei = bcmul($this->txAmount, bcpow('10', '12')); // 1 ADA = 10^12 Wei

                // Check if the balance has increased by at least the transaction amount minus bridging fees
                if (($currentBalance - $this->initialBalance) >= ($txAmountInWei - $this->estimateBridgingFees())) {
                    Log::info('Transaction confirmed on Nexus network via balance change', [
                        'txAmount' => $this->txAmount,
                        'txAmountInWei' => $txAmountInWei,
                        'bridgingFees' => $this->estimateBridgingFees()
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

    // Function to estimate bridging fees (this can be customized based on the actual fees from the bridge)
    private function estimateBridgingFees()
    {
        return bcmul('2', bcpow('10', '18')); // Example: 1 Nexus token (1 * 10^18 Wei)
    }

    public function failed(Exception $exception)
    {
        Log::error('Job ConfirmNexusTransaction failed', ['error' => $exception->getMessage()]);
        $this->faucetRequest->update(['status' => 'failed']);
    }
}
