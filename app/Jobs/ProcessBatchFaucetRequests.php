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
    protected $batchFee = 2000000; // Hardcoded fee for batch (2 ADA)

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
        $keysDir = '/keys';
        $paymentSkeyPath = "$keysDir/payment.skey";
        $paymentAddress = trim(file_get_contents(base_path('keys/payment.addr')));
        $uniqueId = uniqid();

        // Fetch UTxOs for payment
        $utxos = $this->fetchUtxos($paymentAddress);

        if (!$utxos) {
            Log::error('No UTxO available to cover the batch.');
            throw new Exception('No UTxO available to cover the batch.');
        }

        $selectedUtxos = $this->selectUtxos($utxos, $faucetRequests);

        if (!$selectedUtxos) {
            Log::error('Not enough UTxOs to cover batch request.');
            throw new Exception('Not enough UTxOs to cover batch request.');
        }

        $txOuts = [];
        $totalAmount = 0;

        // Build metadata for each transaction
        $metadata = [];

        foreach ($faucetRequests as $index => $faucetRequest) {
            $txOuts[] = "--tx-out {$faucetRequest->address}+{$faucetRequest->amount}";
            $totalAmount += $faucetRequest->amount;

            // Build metadata entry
            $metadata[$index] = [
                'source' => 'Apex Fusion faucet',
                'user_id' => $faucetRequest->user_id == 0 ? 'anonymous' : (string)$faucetRequest->user_id
            ];
        }

        $changeAddress = $paymentAddress;  // Return any change to the payment address
        // Calculate remaining amount
        $remainingAmount = $this->calculateRemainingAmount($selectedUtxos, $this->batchFee, $totalAmount);

        // Build transaction inputs and outputs
        $txInStr = implode(' ', array_map(fn($utxo) => "--tx-in {$utxo['txIn']}", $selectedUtxos));
        $txOutStr = implode(' ', $txOuts);

        if ($remainingAmount > 0) {
            $txOutStr .= " --tx-out $changeAddress+$remainingAmount";
        }

        // Create metadata JSON file
        $metadataFilePath = base_path("keys/metadata_$uniqueId.json");
        $metadataDockerPath = "/keys/metadata_$uniqueId.json";
        file_put_contents($metadataFilePath, json_encode($metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        $buildRawCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction build-raw "
            . "$txInStr "
            . "$txOutStr "
            . "--fee {$this->batchFee} "
            . "--metadata-json-file $metadataDockerPath "
            . "--out-file $keysDir/tx_$uniqueId.raw";
        $buildProcess = Process::fromShellCommandline($buildRawCommand);
        $buildProcess->setWorkingDirectory(base_path());
        $buildProcess->run();

        if (!$buildProcess->isSuccessful()) {
            Log::error('Failed to build raw batch transaction', ['output' => $buildProcess->getErrorOutput()]);
            throw new ProcessFailedException($buildProcess);
        }

        Log::info('Raw batch transaction built successfully');

        // Sign transaction
        $signCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction sign "
            . "--signing-key-file $paymentSkeyPath "
            . "--tx-body-file $keysDir/tx_$uniqueId.raw "
            . "--testnet-magic 3311 "
            . "--out-file $keysDir/tx_$uniqueId.signed";
        $signProcess = Process::fromShellCommandline($signCommand);
        $signProcess->setWorkingDirectory(base_path());
        $signProcess->run();

        if (!$signProcess->isSuccessful()) {
            Log::error('Failed to sign batch transaction', ['output' => $signProcess->getErrorOutput()]);
            throw new ProcessFailedException($signProcess);
        }

        Log::info('Batch transaction signed successfully');

        // Submit transaction
        $submitCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction submit "
            . "--tx-file $keysDir/tx_$uniqueId.signed "
            . "--testnet-magic 3311 "
            . "--socket-path /ipc/node.socket";
        $submitProcess = Process::fromShellCommandline($submitCommand);
        $submitProcess->setWorkingDirectory(base_path());
        $submitProcess->run();

        if (!$submitProcess->isSuccessful()) {
            Log::error('Failed to submit batch transaction', ['output' => $submitProcess->getErrorOutput()]);
            throw new ProcessFailedException($submitProcess);
        }

        Log::info('Batch transaction submitted successfully');

        // Cleanup temporary files
        @unlink(base_path("keys/tx_$uniqueId.raw"));
        @unlink(base_path("keys/tx_$uniqueId.signed"));
        @unlink($metadataFilePath);
    }

    private function fetchUtxos($paymentAddress)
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

        return explode("\n", trim($process->getOutput()));
    }

    private function selectUtxos($utxos, $faucetRequests)
    {
        $totalAmountNeeded = array_sum(array_column($faucetRequests->toArray(), 'amount')) + $this->batchFee;
        $selectedUtxos = [];
        $accumulatedAmount = 0;

        foreach ($utxos as $utxo) {
            if (strpos($utxo, 'lovelace') !== false) {
                $parts = preg_split('/\s+/', $utxo);
                $txIn = $parts[0] . "#" . $parts[1];
                $amount = (int)$parts[2];

                $selectedUtxos[] = [
                    'txIn' => $txIn,
                    'amount' => $amount,
                ];
                $accumulatedAmount += $amount;

                if ($accumulatedAmount >= $totalAmountNeeded) {
                    break;
                }
            }
        }

        return $accumulatedAmount >= $totalAmountNeeded ? $selectedUtxos : null;
    }

    private function calculateRemainingAmount($selectedUtxos, $fee, $totalAmount)
    {
        $totalUtxoAmount = array_reduce($selectedUtxos, function ($carry, $utxo) {
            return $carry + $utxo['amount'];
        }, 0);

        $remainingAmount = $totalUtxoAmount - $fee - $totalAmount;

        if ($remainingAmount < 0) {
            throw new Exception('Insufficient funds to cover the fee and transaction outputs.');
        }

        return $remainingAmount;
    }

    public function failed(Exception $exception)
    {
        // Handle failed batch jobs
        Log::error('Batch transaction failed after retries', ['error' => $exception->getMessage()]);
    }
}
