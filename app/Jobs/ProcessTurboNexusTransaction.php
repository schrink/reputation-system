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

class ProcessTurboNexusTransaction implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $faucetRequest;
    protected $transactionHash; // Transaction hash returned from the Node.js script

    public function __construct(FaucetRequest $faucetRequest)
    {
        $this->faucetRequest = $faucetRequest;
    }

    public function handle()
    {
        // Update status to 'submitted' in the database
        $this->faucetRequest->update(['status' => 'submitted']);

        // Path to the Node.js script
        $scriptPath = base_path('ethereum-sender/sendTransactionFaucet.js');
        $command = "node {$scriptPath} {$this->faucetRequest->address} " . ($this->faucetRequest->amount / 1000000);

        try {
            // Execute the Node.js script and capture the output
            exec($command, $output, $returnVar);

            if ($returnVar === 0 && !empty($output)) {
                // Assume the last line of the output contains the transaction hash
                $this->transactionHash = trim(end($output));
                Log::info('Transaction submitted successfully', [
                    'destinationAddress' => $this->faucetRequest->address,
                    'amount' => $this->faucetRequest->amount,
                    'transactionHash' => $this->transactionHash,
                    'job' => 'ProcessTurboNexusTransaction',
                    'tag' => 'TurboNexus'
                ]);

                // Check for confirmation
                $this->confirmTransaction();
            } else {
                Log::error('Failed to send transaction', [
                    'destinationAddress' => $this->faucetRequest->address,
                    'amount' => $this->faucetRequest->amount,
                    'output' => $output,
                    'returnCode' => $returnVar,
                    'job' => 'ProcessTurboNexusTransaction',
                    'tag' => 'TurboNexus'
                ]);
                throw new Exception('Transaction failed with return code ' . $returnVar);
            }
        } catch (Exception $e) {
            Log::error('An error occurred while sending transaction', [
                'error' => $e->getMessage(),
                'destinationAddress' => $this->faucetRequest->address,
                'amount' => $this->faucetRequest->amount,
                'job' => 'ProcessTurboNexusTransaction',
                'tag' => 'TurboNexus'
            ]);
            $this->faucetRequest->update(['status' => 'failed']);
            throw $e;
        }
    }

    // Confirm transaction by checking its mined status using the Blockscout API
    private function confirmTransaction()
    {
        $retries = 0;
        $maxRetries = 10;
        $retryInterval = 10; // seconds

        while ($retries < $maxRetries) {
            $transactionStatus = $this->getTransactionStatus();

            if ($transactionStatus === 'success') {
                Log::info('Transaction confirmed successfully', [
                    'transactionHash' => $this->transactionHash,
                    'job' => 'ProcessTurboNexusTransaction',
                    'tag' => 'TurboNexus'
                ]);

                $this->faucetRequest->update(['status' => 'finished']);
                return;
            }

            Log::info('Transaction pending confirmation, retrying...', [
                'transactionHash' => $this->transactionHash,
                'attempt' => $retries + 1,
                'job' => 'ProcessTurboNexusTransaction',
                'tag' => 'TurboNexus'
            ]);

            $retries++;
            sleep($retryInterval);
        }

        Log::error('Transaction confirmation timed out', [
            'transactionHash' => $this->transactionHash,
            'job' => 'ProcessTurboNexusTransaction',
            'tag' => 'TurboNexus'
        ]);
        $this->faucetRequest->update(['status' => 'failed']);
        throw new Exception('Transaction confirmation timed out');
    }

    // Get the transaction status from Blockscout API
    private function getTransactionStatus()
    {
        try {
            $apiUrl = "https://explorer.nexus.testnet.apexfusion.org/api/?module=transaction&action=getstatus&txhash={$this->transactionHash}";
            $response = Http::get($apiUrl);

            if ($response->failed()) {
                Log::error('Failed to query Blockscout API for transaction status', [
                    'transactionHash' => $this->transactionHash,
                    'response' => $response->body(),
                    'job' => 'ProcessTurboNexusTransaction',
                    'tag' => 'TurboNexus'
                ]);
                return 'pending';
            }

            $result = $response->json();

            // Log the entire response for debugging
            Log::info('Blockscout API response', [
                'transactionHash' => $this->transactionHash,
                'response' => $result,
                'job' => 'ProcessTurboNexusTransaction',
                'tag' => 'TurboNexus'
            ]);

            if (!isset($result['status'])) {
                Log::error('Unexpected response structure from Blockscout API', [
                    'transactionHash' => $this->transactionHash,
                    'response' => $result,
                    'job' => 'ProcessTurboNexusTransaction',
                    'tag' => 'TurboNexus'
                ]);
                return 'pending';
            }

            return $result['status'] === '1' ? 'success' : 'pending';
        } catch (Exception $e) {
            Log::error('Error fetching transaction status from Blockscout', [
                'transactionHash' => $this->transactionHash,
                'error' => $e->getMessage(),
                'job' => 'ProcessTurboNexusTransaction',
                'tag' => 'TurboNexus'
            ]);
            return 'pending';
        }
    }

    public function failed(Exception $exception)
    {
        Log::error('ProcessTurboNexusTransaction job failed', [
            'error' => $exception->getMessage(),
            'destinationAddress' => $this->faucetRequest->address,
            'amount' => $this->faucetRequest->amount,
            'job' => 'ProcessTurboNexusTransaction',
            'tag' => 'TurboNexus'
        ]);

        // Update status in the database to 'failed'
        $this->faucetRequest->update(['status' => 'failed']);
    }
}
