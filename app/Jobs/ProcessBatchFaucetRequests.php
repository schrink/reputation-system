<?php

namespace App\Jobs;

use App\Models\FaucetRequest;
use Illuminate\Support\Facades\Redis;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Exception;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Bus\Queueable;
use Illuminate\Queue\SerializesModels;

class ProcessBatchFaucetRequests implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $maxBatchSize = 10;  // Maximum number of transactions per batch

    public $tries = 3;  // Retry 3 times for batch jobs

    public function backoff()
    {
        return [120];  // Backoff period (120 seconds between attempts)
    }

    public function handle()
    {
        $batchRequests = [];

        // Extract up to maxBatchSize requests from Redis batch queue
        while (Redis::llen('batch_faucet_queue') > 0 && count($batchRequests) < $this->maxBatchSize) {
            $faucetRequestId = Redis::lpop('batch_faucet_queue');
            $faucetRequest = FaucetRequest::find($faucetRequestId);

            if ($faucetRequest && $faucetRequest->status == 'pending') {
                $batchRequests[] = $faucetRequest;
            }
        }

        if (!empty($batchRequests)) {
            Log::info('Processing batch with ' . count($batchRequests) . ' transactions');
            try {
                $this->sendBatchTransaction($batchRequests);
                // Update statuses to 'submitted'
                foreach ($batchRequests as $faucetRequest) {
                    $faucetRequest->update(['status' => 'submitted']);
                }
            } catch (Exception $e) {
                Log::error('Batch transaction failed: ' . $e->getMessage());
                // Mark all requests in the batch as failed
                foreach ($batchRequests as $faucetRequest) {
                    $faucetRequest->update(['status' => 'failed']);
                }
                throw $e; // Rethrow to fail the job
            }
        } else {
            Log::info('No requests to process in batch.');
        }

        // Clear the batch job scheduled flag
        Redis::del('batch_job_scheduled');
    }

    private function sendBatchTransaction($faucetRequests)
    {
        $hostKeysDir = base_path('keys'); // Host path
        $containerKeysDir = '/keys'; // Container path (ensure this is correct)
        $paymentSkeyPath = "$containerKeysDir/payment.skey";
        $paymentAddress = trim(file_get_contents($hostKeysDir . '/payment.addr'));
        $uniqueId = uniqid();

        // Fetch UTxOs for payment
        $availableUtxos = $this->fetchUtxos($paymentAddress);

        if (!$availableUtxos) {
            Log::error('No UTxOs available to cover the batch.');
            throw new Exception('No UTxOs available to cover the batch.');
        }

        // Select UTxOs needed for the batch
        $selectedUtxos = $this->selectUtxos($availableUtxos, $faucetRequests);

        if (!$selectedUtxos) {
            Log::error('Not enough UTxOs to cover batch request.');
            throw new Exception('Not enough UTxOs to cover batch request.');
        }

        // Lock the selected UTxOs
        foreach ($selectedUtxos as $utxo) {
            $this->lockUtxo($utxo['txIn']);
        }

        try {
            // Re-validate selected UTxOs before proceeding
            $this->validateSelectedUtxos($selectedUtxos);

            $txOuts = [];
            $totalAmount = 0;

            // Ensure metadata is a JSON object (with a numeric key "0")
            $metadata = new \stdClass();
            $metadata->{'0'} = (object)[
                'source' => 'Apex Fusion faucet',
                'requests' => []
            ];

            foreach ($faucetRequests as $faucetRequest) {
                $txOuts[] = "--tx-out {$faucetRequest->address}+{$faucetRequest->amount}";
                $totalAmount += $faucetRequest->amount;

                // Add each request to the metadata
                $metadata->{'0'}->requests[] = [
                    'user_id' => $faucetRequest->user_id == 0 ? 'anonymous' : (string)$faucetRequest->user_id,
                    'amount' => $faucetRequest->amount,
                ];
            }

            $changeAddress = $paymentAddress;  // Return any change to the payment address

            // Build transaction inputs and outputs
            $txIns = array_map(fn($utxo) => "--tx-in {$utxo['txIn']}", $selectedUtxos);
            $txInsStr = implode(' ', $txIns);
            $txOutStr = implode(' ', $txOuts);

            // Create metadata JSON file
            $metadataFilePath = $hostKeysDir . "/metadata_$uniqueId.json";
            $metadataDockerPath = "$containerKeysDir/metadata_$uniqueId.json";
            file_put_contents($metadataFilePath, json_encode($metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

            // Ensure the metadata is correctly structured as an object
            $metadataContent = json_decode(file_get_contents($metadataFilePath), true);
            if (json_last_error() !== JSON_ERROR_NONE || !is_array($metadataContent) || isset($metadataContent[0])) {
                throw new Exception('Invalid metadata structure, it must be a JSON object.');
            }

            Log::info('Metadata file created with content: ' . json_encode($metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));
            Log::info('Metadata file created at host path: ' . $metadataFilePath);
            Log::info('Metadata file Docker path: ' . $metadataDockerPath);

            // Build raw transaction (draft) with fee = 0
            Log::info('Building raw batch transaction...');
            $buildRawCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction build-raw "
                . "$txInsStr "
                . "$txOutStr "
                . "--fee 0 "
                . "--metadata-json-file $metadataDockerPath "
                . "--out-file $containerKeysDir/tx_$uniqueId.draft";
            $buildProcess = Process::fromShellCommandline($buildRawCommand);
            $buildProcess->setWorkingDirectory(base_path());
            $buildProcess->run();

            if (!$buildProcess->isSuccessful()) {
                Log::error('Failed to build raw batch transaction', ['output' => $buildProcess->getErrorOutput()]);
                throw new ProcessFailedException($buildProcess);
            }

            Log::info('Raw batch transaction built successfully');

        } catch (Exception $e) {
            Log::error('Error occurred during batch transaction', ['error' => $e->getMessage()]);
            throw $e;
        } finally {
            // Cleanup temporary files
            @unlink($metadataFilePath);
        }
    }

    private function fetchUtxos($paymentAddress, $excludeLocked = true)
    {
        $checkUtxosCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli query utxo "
            . "--address $paymentAddress "
            . "--testnet-magic 3311 "
            . "--socket-path /ipc/node.socket";
        $process = Process::fromShellCommandline($checkUtxosCommand);
        $process->setWorkingDirectory(base_path());
        $process->run();

        if (!$process->isSuccessful()) {
            Log::error('Failed to fetch UTxOs', ['output' => $process->getErrorOutput()]);
            return null;
        }

        $output = $process->getOutput();
        $utxos = explode("\n", trim($output));

        $availableUtxos = [];

        foreach ($utxos as $utxo) {
            if (strpos($utxo, 'lovelace') !== false && strpos($utxo, 'TxHash') === false) {
                $parts = preg_split('/\s+/', $utxo);
                $txIn = $parts[0] . "#" . $parts[1];
                $amount = (int)$parts[2];

                // Check if UTxO is locked or pending
                $isLocked = $this->isUtxoLocked($txIn);
                $isPending = $this->isUtxoPending($txIn);

                if ((!$isLocked || !$excludeLocked) && !$isPending) {
                    $availableUtxos[] = [
                        'txIn' => $txIn,
                        'amount' => $amount,
                    ];
                }
            }
        }

        return $availableUtxos;
    }

    private function selectUtxos($availableUtxos, $faucetRequests)
    {
        // Corrected line:
        $totalAmountNeeded = array_sum(array_map(fn($req) => $req->amount, $faucetRequests));

        $selectedUtxos = [];
        $accumulatedAmount = 0;

        // Separate UTxOs by amount
        $utxos100ADA = array_filter($availableUtxos, fn($utxo) => $utxo['amount'] == 100000000);
        $feeUtxos = array_filter($availableUtxos, fn($utxo) => $utxo['amount'] == 2000000);

        // Select 100 ADA UTxOs for sending amounts
        foreach ($utxos100ADA as $utxo) {
            if ($this->lockUtxo($utxo['txIn'])) {
                $selectedUtxos[] = $utxo;
                $accumulatedAmount += $utxo['amount'];

                if ($accumulatedAmount >= $totalAmountNeeded) {
                    break;
                }
            }
        }

        if ($accumulatedAmount < $totalAmountNeeded) {
            Log::error('Insufficient 100 ADA UTxOs to cover the batch transaction.', [
                'needed' => $totalAmountNeeded,
                'available' => $accumulatedAmount
            ]);
            // Release any locked UTxOs
            foreach ($selectedUtxos as $utxo) {
                $this->unlockUtxo($utxo['txIn']);
            }
            return null;
        }

        // Select a fee-paying UTxO (e.g., 2 ADA)
        $feeUtxo = null;
        foreach ($feeUtxos as $utxo) {
            if ($this->lockUtxo($utxo['txIn'])) {
                $feeUtxo = $utxo;
                break;
            }
        }

        if (!$feeUtxo) {
            Log::error('No fee UTxO available.');
            // Release any locked UTxOs
            foreach ($selectedUtxos as $utxo) {
                $this->unlockUtxo($utxo['txIn']);
            }
            return null;
        }

        // Add the fee UTxO to selected UTxOs
        $selectedUtxos[] = $feeUtxo;

        return $selectedUtxos;
    }

    private function calculateRemainingAmount($selectedUtxos, $totalAmount, $fee = 0)
    {
        $totalInputAmount = array_reduce($selectedUtxos, function ($carry, $utxo) {
            return $carry + $utxo['amount'];
        }, 0);

        $remainingAmount = $totalInputAmount - $fee - $totalAmount;

        return $remainingAmount;
    }

    private function validateSelectedUtxos($selectedUtxos)
    {
        $paymentAddress = trim(file_get_contents(base_path('keys/payment.addr')));
        $currentUtxos = $this->fetchUtxos($paymentAddress, false); // Include locked UTxOs

        $currentUtxoMap = [];
        foreach ($currentUtxos as $utxo) {
            $currentUtxoMap[$utxo['txIn']] = $utxo;
        }

        foreach ($selectedUtxos as $utxo) {
            if (!isset($currentUtxoMap[$utxo['txIn']])) {
                throw new Exception("UTxO {$utxo['txIn']} is no longer valid.");
            }
        }
    }

    private function addUtxosToPending($utxos)
    {
        foreach ($utxos as $utxo) {
            $pendingKey = 'pending_utxo:' . $utxo['txIn'];
            Redis::set($pendingKey, true);
            // Optionally set an expiration time longer than expected confirmation time
            Redis::expire($pendingKey, 3600); // Expires in 1 hour
        }
    }

    private function isUtxoPending($txIn)
    {
        $pendingKey = 'pending_utxo:' . $txIn;
        return Redis::exists($pendingKey);
    }

    private function lockUtxo($txIn)
    {
        $lockKey = 'locked_utxo:' . $txIn;
        $isLocked = Redis::setnx($lockKey, true);
        if ($isLocked) {
            Redis::expire($lockKey, 300); // Lock expires in 5 minutes
            return true;
        }
        return false;
    }

    private function unlockUtxo($txIn)
    {
        $lockKey = 'locked_utxo:' . $txIn;
        Redis::del($lockKey);
    }

    private function isUtxoLocked($txIn)
    {
        $lockKey = 'locked_utxo:' . $txIn;
        return Redis::exists($lockKey);
    }

    public function failed(Exception $exception)
    {
        // Handle failed batch jobs
        Log::error('Batch transaction failed after retries', ['error' => $exception->getMessage()]);
    }
}
