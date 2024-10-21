<?php

namespace App\Jobs;

use App\Models\FaucetRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Redis;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Exception;

class ProcessFaucetRequest implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $faucetRequest;
    protected $maxQueueSize = 1; // Threshold for batching
    protected $batchTimeout = 30; // Batch waiting time in seconds

    public $tries = 3; // Retry 3 times if the job fails

    public function backoff()
    {
        return [90];  // Backoff period (90 seconds between attempts)
    }

    public function __construct(FaucetRequest $faucetRequest)
    {
        $this->faucetRequest = $faucetRequest;
    }

    public function handle()
    {
        try {
            // Use Redis to count current immediate processing jobs
            Log::info('Checking Redis for immediate jobs and batch scheduling.');
            Log::info('Immediate jobs count: ' . Redis::get('immediate_processing_jobs'));
            Log::info('Batch job scheduled: ' . Redis::get('batch_job_scheduled'));
            $currentImmediateJobs = (int)Redis::get('immediate_processing_jobs') ?? 0;

            if ($currentImmediateJobs < $this->maxQueueSize) {
                // Increment the counter
                Redis::incr('immediate_processing_jobs');

                try {
                    $this->processImmediate();
                } finally {
                    // Decrement the counter regardless of success or failure
                    Redis::decr('immediate_processing_jobs');
                    Log::info('Decrementing immediate jobs count. Current count: ' . Redis::get('immediate_processing_jobs'));
                }
            } else {
                // Batch the request
                Log::info('Too many immediate jobs, batching request...');
                Redis::rpush('batch_faucet_queue', $this->faucetRequest->id);

                // Check if a batch job is already scheduled
                if (!Redis::get('batch_job_scheduled')) {
                    // Set a flag to indicate a batch job is scheduled
                    Redis::set('batch_job_scheduled', true, 'EX', 60); // Expires in 60 seconds

                    // Dispatch the batch job with a delay of 30 seconds
                    ProcessBatchFaucetRequests::dispatch()->delay(now()->addSeconds($this->batchTimeout))->onQueue('faucet_batch');
                    Log::info('Batch job dispatched with a delay of ' . $this->batchTimeout . ' seconds.');
                } else {
                    Log::info('Batch job already scheduled, skipping dispatch.');
                }
            }
        } catch (Exception $e) {
            Log::error('Failed to process faucet request', [
                'error' => $e->getMessage(),
                'request_id' => $this->faucetRequest->id
            ]);
            // Update request status to 'failed'
            $this->faucetRequest->update(['status' => 'failed']);
            throw $e;
        }
    }

    private function processImmediate()
    {
        Log::info('Processing immediate transaction for: ' . $this->faucetRequest->address);
        $this->faucetRequest->update(['status' => 'processing']);

        try {
            // Fetch UTxOs and select suitable ones
            $utxos = $this->fetchUtxos();
            if (!$utxos) {
                Log::error('No UTxOs available for immediate transaction.');
                $this->release(10); // Delay job and retry later
                return;
            }

            // Select UTxOs: one for sending amount, one for fee
            $selectedUtxos = $this->selectUtxos($utxos);

            if (!$selectedUtxos) {
                Log::error('No suitable UTxOs found for immediate transaction.');
                throw new Exception('No suitable UTxOs found.');
            }

            // Lock the UTxOs
            foreach ($selectedUtxos as $utxo) {
                $this->lockUtxo($utxo['txIn']);
            }

            // Re-validate selected UTxOs before proceeding
            $this->validateSelectedUtxos($selectedUtxos);

            // Perform the transaction
            $this->sendTransaction($selectedUtxos);

            // Update request status to 'submitted'
            $this->faucetRequest->update(['status' => 'submitted']);
        } catch (Exception $e) {
            Log::error('Failed to process immediate transaction', [
                'error' => $e->getMessage(),
            ]);
            // Update request status to 'failed'
            $this->faucetRequest->update(['status' => 'failed']);
            throw $e; // Rethrow exception to fail the job
        } finally {
            // Release the UTxO locks
            if (isset($selectedUtxos)) {
                foreach ($selectedUtxos as $utxo) {
                    $this->unlockUtxo($utxo['txIn']);
                }
            }
        }
    }

    private function fetchUtxos($excludeLocked = true)
    {
        $paymentAddress = trim(file_get_contents(base_path('keys/payment.addr')));
        $checkUtxosCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli query utxo "
            . "--address $paymentAddress "
            . "--testnet-magic 3311 "
            . "--socket-path /ipc/node.socket";
        $process = Process::fromShellCommandline($checkUtxosCommand);
        $process->setWorkingDirectory(base_path());
        $process->run();

        if (!$process->isSuccessful()) {
            Log::error('Failed to fetch UTXOs', ['output' => $process->getErrorOutput()]);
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

    private function selectUtxos($availableUtxos)
    {
        $amountNeeded = $this->faucetRequest->amount;

        $selectedUtxos = [];
        $accumulatedAmount = 0;

        // Select a UTxO for sending amount
        foreach ($availableUtxos as $utxo) {
            if ($utxo['amount'] == $amountNeeded && $this->lockUtxo($utxo['txIn'])) {
                $selectedUtxos[] = $utxo;
                $accumulatedAmount += $utxo['amount'];
                break;
            }
        }

        if (empty($selectedUtxos)) {
            Log::error('No UTxO of required amount available for sending.');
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

    private function validateSelectedUtxos($selectedUtxos)
    {
        // Fetch UTxOs including locked ones
        $currentUtxos = $this->fetchUtxos(false); // Include locked UTxOs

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

    private function sendTransaction($selectedUtxos)
    {
        $keysDir = '/keys';
        $address = $this->faucetRequest->address;
        $amount = $this->faucetRequest->amount;
        $userId = $this->faucetRequest->user_id;
        $paymentSkeyPath = "$keysDir/payment.skey";
        $paymentAddress = trim(file_get_contents(base_path('keys/payment.addr')));
        $uniqueId = uniqid(); // Unique ID for the transaction

        // Create metadata JSON file
        $metadata = (object)[
            0 => (object)[
                "source" => "Apex Fusion faucet",
                "user_id" => $userId == 0 ? "anonymous" : (string)$userId
            ]
        ];
        $metadataFilePath = base_path("keys/metadata_$uniqueId.json");
        $metadataDockerPath = "/keys/metadata_$uniqueId.json";
        file_put_contents($metadataFilePath, json_encode($metadata, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES));

        try {
            // Build transaction (draft)
            $txIns = array_map(fn($utxo) => "--tx-in {$utxo['txIn']}", $selectedUtxos);
            $txInsStr = implode(' ', $txIns);

            $buildRawCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction build-raw "
                . "$txInsStr "
                . "--tx-out $address+$amount "
                . "--tx-out $paymentAddress+0 "
                . "--fee 0 "
                . "--metadata-json-file $metadataDockerPath "
                . "--out-file $keysDir/tx_$uniqueId.draft";
            $buildProcess = Process::fromShellCommandline($buildRawCommand);
            $buildProcess->setWorkingDirectory(base_path());
            $buildProcess->run();

            if (!$buildProcess->isSuccessful()) {
                Log::error('Failed to build raw transaction', ['output' => $buildProcess->getErrorOutput()]);
                throw new ProcessFailedException($buildProcess);
            }

            Log::info('Raw transaction built successfully');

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
                . "--tx-out-count 2 "
                . "--witness-count 1 "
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

            // Build final transaction with fee
            $totalInputAmount = array_sum(array_column($selectedUtxos, 'amount'));
            $remainingAmount = $totalInputAmount - $fee - $amount;

            if ($remainingAmount < 0) {
                throw new Exception('Insufficient funds in UTxOs to cover the transaction and fee.');
            }

            $buildFinalCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction build-raw "
                . "$txInsStr "
                . "--tx-out $address+$amount "
                . "--tx-out $paymentAddress+$remainingAmount "
                . "--fee $fee "
                . "--metadata-json-file $metadataDockerPath "
                . "--out-file $keysDir/tx_$uniqueId.final.raw";
            $finalProcess = Process::fromShellCommandline($buildFinalCommand);
            $finalProcess->setWorkingDirectory(base_path());
            $finalProcess->run();

            if (!$finalProcess->isSuccessful()) {
                Log::error('Failed to build final transaction', ['output' => $finalProcess->getErrorOutput()]);
                throw new ProcessFailedException($finalProcess);
            }

            Log::info('Final transaction built successfully');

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
                Log::error('Failed to sign transaction', ['output' => $signProcess->getErrorOutput()]);
                throw new ProcessFailedException($signProcess);
            }

            Log::info('Transaction signed successfully');

            // Submit transaction
            $submitCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction submit "
                . "--tx-file $keysDir/tx_$uniqueId.signed "
                . "--testnet-magic 3311 "
                . "--socket-path /ipc/node.socket";
            $submitProcess = Process::fromShellCommandline($submitCommand);
            $submitProcess->setWorkingDirectory(base_path());
            $submitProcess->run();

            if (!$submitProcess->isSuccessful()) {
                Log::error('Failed to submit transaction', ['output' => $submitProcess->getErrorOutput()]);
                throw new ProcessFailedException($submitProcess);
            }

            Log::info('Transaction submitted successfully');

            // Add UTxOs to pending set
            $this->addUtxosToPending($selectedUtxos);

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
            Log::info('Transaction ID obtained', ['txId' => $txId]);

            // Dispatch the confirmation job with the transaction ID
            ConfirmTransaction::dispatch(
                $this->faucetRequest->id,
                $address,
                $amount,
                $uniqueId,
                $txId,
                $selectedUtxos  // Pass the used UTxOs
            )->onQueue('confirmations');
        } catch (Exception $e) {
            Log::error('Error occurred during transaction', ['error' => $e->getMessage()]);
            throw $e;
        } finally {
            // Clean up files
            @unlink(base_path("keys/tx_$uniqueId.draft"));
            @unlink(base_path("keys/tx_$uniqueId.final.raw"));
            @unlink(base_path("keys/tx_$uniqueId.signed"));
            @unlink(base_path("keys/protocol_$uniqueId.json"));
            @unlink($metadataFilePath);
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
        // Update the request status to 'failed'
        $this->faucetRequest->update(['status' => 'failed']);
        Log::error('Job ProcessFaucetRequest failed', [
            'error' => $exception->getMessage(),
            'request_id' => $this->faucetRequest->id
        ]);
    }
}
