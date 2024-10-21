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

            // Build metadata for the batch
            $metadata = [
                0 => [
                    'source' => 'Apex Fusion faucet',
                    'requests' => array_map(function ($faucetRequest) {
                        return [
                            'user_id' => $faucetRequest->user_id == 0 ? 'anonymous' : (string)$faucetRequest->user_id,
                            'amount' => $faucetRequest->amount
                        ];
                    }, $faucetRequests)
                ]
            ];

            foreach ($faucetRequests as $index => $faucetRequest) {
                $txOuts[] = "--tx-out {$faucetRequest->address}+{$faucetRequest->amount}";
                $totalAmount += $faucetRequest->amount;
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

            // Build transaction (draft) with fee = 0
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

            // Get protocol parameters for fee calculation
            Log::info('Fetching protocol parameters...');
            $protocolParamsCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli query protocol-parameters "
                . "--testnet-magic 3311 "
                . "--socket-path /ipc/node.socket "
                . "--out-file $containerKeysDir/protocol_$uniqueId.json";
            $protocolProcess = Process::fromShellCommandline($protocolParamsCommand);
            $protocolProcess->setWorkingDirectory(base_path());
            $protocolProcess->run();

            if (!$protocolProcess->isSuccessful()) {
                Log::error('Failed to fetch protocol parameters', ['output' => $protocolProcess->getErrorOutput()]);
                throw new ProcessFailedException($protocolProcess);
            }

            Log::info('Protocol parameters fetched successfully');

            // Calculate fee
            Log::info('Calculating minimum fee...');
            $calculateFeeCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction calculate-min-fee "
                . "--tx-body-file $containerKeysDir/tx_$uniqueId.draft "
                . "--tx-in-count " . count($selectedUtxos) . " "
                . "--tx-out-count " . (count($faucetRequests) + 1) . " " // Include change output
                . "--witness-count 1 "
                . "--testnet-magic 3311 "
                . "--protocol-params-file $containerKeysDir/protocol_$uniqueId.json";
            $feeProcess = Process::fromShellCommandline($calculateFeeCommand);
            $feeProcess->setWorkingDirectory(base_path());
            $feeProcess->run();

            if (!$feeProcess->isSuccessful()) {
                Log::error('Failed to calculate fee', ['output' => $feeProcess->getErrorOutput()]);
                throw new ProcessFailedException($feeProcess);
            }

            $feeOutput = $feeProcess->getOutput();
            $feeParts = preg_split('/\s+/', trim($feeOutput));
            $fee = (int)$feeParts[0];

            Log::info('Calculated fee: ' . $fee);

            // Recalculate remaining amount with actual fee
            $remainingAmount = $this->calculateRemainingAmount($selectedUtxos, $totalAmount, $fee);

            if ($remainingAmount < 0) {
                throw new Exception('Insufficient funds to cover the fee and transaction outputs.');
            }

            // Build final transaction with fee
            Log::info('Building final batch transaction...');
            $txOutsFinal = implode(' ', $txOuts);
            if ($remainingAmount > 0) {
                $txOutsFinal .= " --tx-out $changeAddress+$remainingAmount";
            }

            $buildFinalCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction build-raw "
                . "$txInsStr "
                . "$txOutsFinal "
                . "--fee $fee "
                . "--metadata-json-file $metadataDockerPath "
                . "--out-file $containerKeysDir/tx_$uniqueId.final.raw";
            $finalProcess = Process::fromShellCommandline($buildFinalCommand);
            $finalProcess->setWorkingDirectory(base_path());
            $finalProcess->run();

            if (!$finalProcess->isSuccessful()) {
                Log::error('Failed to build final batch transaction', ['output' => $finalProcess->getErrorOutput()]);
                throw new ProcessFailedException($finalProcess);
            }

            Log::info('Final batch transaction built successfully');

            // Sign transaction
            Log::info('Signing batch transaction...');
            $signCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction sign "
                . "--signing-key-file $paymentSkeyPath "
                . "--tx-body-file $containerKeysDir/tx_$uniqueId.final.raw "
                . "--testnet-magic 3311 "
                . "--out-file $containerKeysDir/tx_$uniqueId.signed";
            $signProcess = Process::fromShellCommandline($signCommand);
            $signProcess->setWorkingDirectory(base_path());
            $signProcess->run();

            if (!$signProcess->isSuccessful()) {
                Log::error('Failed to sign batch transaction', ['output' => $signProcess->getErrorOutput()]);
                throw new ProcessFailedException($signProcess);
            }

            Log::info('Batch transaction signed successfully');

            // Submit transaction
            Log::info('Submitting batch transaction...');
            $submitCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction submit "
                . "--tx-file $containerKeysDir/tx_$uniqueId.signed "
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

            // Add UTxOs to pending set
            $this->addUtxosToPending($selectedUtxos);

            // Obtain the transaction ID before deleting the signed transaction file
            Log::info('Obtaining transaction ID...');
            $getTxIdCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction txid --tx-file $containerKeysDir/tx_$uniqueId.signed";
            $txIdProcess = Process::fromShellCommandline($getTxIdCommand);
            $txIdProcess->setWorkingDirectory(base_path());
            $txIdProcess->run();

            if (!$txIdProcess->isSuccessful()) {
                Log::error('Failed to get transaction ID', ['output' => $txIdProcess->getErrorOutput()]);
                throw new ProcessFailedException($txIdProcess);
            }

            $txId = trim($txIdProcess->getOutput());
            Log::info('Batch transaction ID obtained', ['txId' => $txId]);

            // Dispatch the confirmation job
            ConfirmBatchTransaction::dispatch(
                $faucetRequests,
                $uniqueId,
                $txId,
                $selectedUtxos  // Pass the used UTxOs
            )->onQueue('confirmations');

        } catch (Exception $e) {
            Log::error('Error occurred during batch transaction', ['error' => $e->getMessage()]);
            throw $e;
        } finally {
            // Release the UTxO locks
            foreach ($selectedUtxos as $utxo) {
                $this->unlockUtxo($utxo['txIn']);
            }
            // Cleanup temporary files
            @unlink($hostKeysDir . "/tx_$uniqueId.draft");
            @unlink($hostKeysDir . "/tx_$uniqueId.final.raw");
            @unlink($hostKeysDir . "/tx_$uniqueId.signed");
            @unlink($hostKeysDir . "/protocol_$uniqueId.json");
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
