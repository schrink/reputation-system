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
    protected $maxRetries = 12; // Max retries (120 seconds total waiting time)
    protected $retryInterval = 10; // Retry every 10 seconds

    public function __construct(FaucetRequest $faucetRequest, $txAmount, $initialBalance)
    {
        $this->faucetRequest = $faucetRequest;
        $this->txAmount = $txAmount;
        $this->initialBalance = $initialBalance;
    }

    public function handle()
    {
        $retries = 0;
        $destinationAddress = $this->faucetRequest->address;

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

                // Check if balance has increased by at least the transaction amount
                if (($currentBalance - $this->initialBalance) >= $this->txAmount) {
                    Log::info('Transaction confirmed on Nexus network via balance change', ['txAmount' => $this->txAmount]);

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

    public function failed(Exception $exception)
    {
        Log::error('Job ConfirmNexusTransaction failed', ['error' => $exception->getMessage()]);
        $this->faucetRequest->update(['status' => 'failed']);
    }
}
