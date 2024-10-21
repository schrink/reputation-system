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
        $keysDir = '/keys';
        $paymentSkeyPath = "$keysDir/payment.skey";
        $paymentAddress = trim(file_get_contents(base_path('keys/payment.addr')));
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
        $remainingAmount = $this->calculateRemainingAmount($selectedUtxos, $totalAmount);

        // Build transaction inputs and outputs
        $txIns = array_map(fn($utxo) => "--tx-in {$utxo['txIn']}", $selectedUtxos);
        $txInsStr = implode(' ', $txIns);
        $txOutStr = implode(' ', $txOuts);

        if ($remainingAmount > 0) {
            $txOutStr .= " --tx-out $changeAddress+$remainingAmount";
        }

        // Create metadata JSON file
        $metadataFilePath = base_path("keys/metadata_$uniqueId.json");
        $metadataDockerPath = "/keys/metadata_$uniqueId.json";
        file_put_contents($metadataFilePath, json_encode($metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        try {
            // Build transaction (draft)
            $buildRawCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction build-raw "
                . "$txInsStr "
                . "$txOutStr "
                . "--fee 0 "
                . "--metadata-json-file $metadataDockerPath "
                . "--out-file $keysDir/tx_$uniqueId.draft";
            $buildProcess = Process::fromShellCommandline($buildRawCommand);
            $buildProcess->setWorkingDirectory(base_path());
            $buildProcess->run();

            if (!$buildProcess->isSuccessful()) {
                Log::error('Failed to build raw batch transaction', ['output' => $buildProcess->getErrorOutput()]);
                throw new ProcessFailedException($buildProcess);
            }

            Log::info('Raw batch transaction built successfully');

            // Get protocol parameters for fee calculation
            $protocolParamsCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli query protocol-parameters "
                . "--testnet-magic 3311 "
                . "--socket-path /ipc/node.socket "
                . "--out-file $keysDir/protocol_$uniqueId.json";
            $protocolProcess = Process::fromShellCommandline($protocolParamsCommand);
            $protocolProcess->setWorkingDirectory(base_path());
            $protocolProcess->run();

            if (!$protocolProcess->isSuccessful()) {
                Log::error('Failed to fetch protocol parameters', ['output' => $protocolProcess->getErrorOutput()]);
                throw new ProcessFailedException($protocolProcess);
            }

            Log::info('Protocol parameters fetched successfully');

            // Calculate fee
            $calculateFeeCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction calculate-min-fee "
                . "--tx-body-file $keysDir/tx_$uniqueId.draft "
                . "--tx-in-count " . count($selectedUtxos) . " "
                . "--tx-out-count " . (count($faucetRequests) + ($remainingAmount > 0 ? 1 : 0)) . " "
                . "--witness-count " . count($selectedUtxos) . " "
                . "--testnet-magic 3311 "
                . "--protocol-params-file $keysDir/protocol_$uniqueId.json";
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
            $txOutsFinal = implode(' ', $txOuts);
            if ($remainingAmount > 0) {
                $txOutsFinal .= " --tx-out $changeAddress+$remainingAmount";
            }

            $buildFinalCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction build-raw "
                . "$txInsStr "
                . "$txOutsFinal "
                . "--fee $fee "
                . "--metadata-json-file $metadataDockerPath "
                . "--out-file $keysDir/tx_$uniqueId.final.raw";
            $finalProcess = Process::fromShellCommandline($buildFinalCommand);
            $finalProcess->setWorkingDirectory(base_path());
            $finalProcess->run();

            if (!$finalProcess->isSuccessful()) {
                Log::error('Failed to build final batch transaction', ['output' => $finalProcess->getErrorOutput()]);
                throw new ProcessFailedException($finalProcess);
            }

            Log::info('Final batch transaction built successfully');

            // Sign transaction
            $signCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction sign "
                . "--signing-key-file $paymentSkeyPath "
                . "--tx-body-file $keysDir/tx_$uniqueId.final.raw "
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

            // Obtain the transaction ID before deleting the signed transaction file
            $getTxIdCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction txid --tx-file $keysDir/tx_$uniqueId.signed";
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
                $txId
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
            @unlink(base_path("keys/tx_$uniqueId.draft"));
            @unlink(base_path("keys/tx_$uniqueId.final.raw"));
            @unlink(base_path("keys/tx_$uniqueId.signed"));
            @unlink(base_path("keys/protocol_$uniqueId.json"));
            @unlink($metadataFilePath);
        }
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

        $output = $process->getOutput();
        $utxos = explode("\n", trim($output));

        $availableUtxos = [];

        foreach ($utxos as $utxo) {
            if (strpos($utxo, 'lovelace') !== false) {
                $parts = preg_split('/\s+/', $utxo);
                $txIn = $parts[0] . "#" . $parts[1];
                $amount = (int)$parts[2];

                // Check if UTxO is already locked
                if (!$this->isUtxoLocked($txIn)) {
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
        $totalAmountNeeded = array_sum(array_column($faucetRequests->toArray(), 'amount'));
        $selectedUtxos = [];
        $accumulatedAmount = 0;

        // Select 100 ADA UTxOs for sending amounts
        $utxos100ADA = array_filter($availableUtxos, fn($utxo) => $utxo['amount'] == 100000000);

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
        $feeUtxo = $this->selectFeeUtxo($availableUtxos);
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

    private function selectFeeUtxo($availableUtxos)
    {
        // Filter fee UTxOs (e.g., 2 ADA UTxOs)
        $feeUtxos = array_filter($availableUtxos, fn($utxo) => $utxo['amount'] == 2000000);

        foreach ($feeUtxos as $utxo) {
            if ($this->lockUtxo($utxo['txIn'])) {
                return $utxo;
            }
        }

        return null;
    }

    private function calculateRemainingAmount($selectedUtxos, $totalAmount, $fee = 0)
    {
        $totalInputAmount = array_reduce($selectedUtxos, function ($carry, $utxo) {
            return $carry + $utxo['amount'];
        }, 0);

        $remainingAmount = $totalInputAmount - $fee - $totalAmount;

        return $remainingAmount;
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
