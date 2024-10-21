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

    protected $maxBatchSize = 10;  // Maksimalan broj transakcija po batch-u
    protected $batchFee = 2000000; // Hardcoded fee for batch (2 ADA, adjust as needed)

    public $tries = 3;  // Retry 3 times for batch jobs

    public function backoff()
    {
        return [120];  // Backoff period (120 sekundi između pokušaja)
    }

    public function handle()
    {
        $batchRequests = [];

        // Izvuci do 10 zahteva iz Redis queue-a za batch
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
            } catch (Exception $e) {
                Log::error('Batch transaction failed: ' . $e->getMessage());
                // Ako batch ne uspe, označi sve zahteve u batch-u kao failed
                foreach ($batchRequests as $faucetRequest) {
                    $faucetRequest->update(['status' => 'failed']);
                }
            }
        } else {
            Log::info('No requests to process in batch.');
        }
    }

    private function sendBatchTransaction($faucetRequests)
    {
        $keysDir = '/keys';
        $paymentSkeyPath = "$keysDir/payment.skey";
        $paymentAddress = trim(file_get_contents(base_path('keys/payment.addr')));
        $uniqueId = uniqid();

        // UTxO za plaćanje transakcije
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

        foreach ($faucetRequests as $faucetRequest) {
            $txOuts[] = $faucetRequest->address . '+' . $faucetRequest->amount;
            $totalAmount += $faucetRequest->amount;
        }

        $changeAddress = $paymentAddress;  // Povraćaj na svoju adresu (ako ostane kusur)
        $remainingAmount = $this->calculateRemainingAmount($selectedUtxos, $this->batchFee, $totalAmount);

        // Izgradnja transakcije sa više izlaza
        $txInStr = implode(' ', array_map(fn($utxo) => "--tx-in $utxo", $selectedUtxos));
        $txOutStr = implode(' ', array_map(fn($out) => "--tx-out $out", $txOuts));

        $buildRawCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction build-raw "
            . "$txInStr "
            . "$txOutStr "
            . "--tx-out $changeAddress+$remainingAmount "
            . "--fee {$this->batchFee} "
            . "--out-file $keysDir/tx_$uniqueId.raw";

        $buildProcess = new Process(explode(' ', $buildRawCommand));
        $buildProcess->setWorkingDirectory(base_path());
        $buildProcess->run();

        if (!$buildProcess->isSuccessful()) {
            Log::error('Failed to build raw batch transaction', ['output' => $buildProcess->getErrorOutput()]);
            throw new ProcessFailedException($buildProcess);
        }

        Log::info('Raw batch transaction built successfully');

        // Sign transaction
        $signCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction sign --signing-key-file $paymentSkeyPath --tx-body-file $keysDir/tx_$uniqueId.raw --out-file $keysDir/tx_$uniqueId.signed";
        $signProcess = new Process(explode(' ', $signCommand));
        $signProcess->setWorkingDirectory(base_path());
        $signProcess->run();

        if (!$signProcess->isSuccessful()) {
            Log::error('Failed to sign batch transaction', ['output' => $signProcess->getErrorOutput()]);
            throw new ProcessFailedException($signProcess);
        }

        Log::info('Batch transaction signed successfully');

        // Submit transaction
        $submitCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction submit --tx-file $keysDir/tx_$uniqueId.signed --testnet-magic 3311";
        $submitProcess = new Process(explode(' ', $submitCommand));
        $submitProcess->setWorkingDirectory(base_path());
        $submitProcess->run();

        if (!$submitProcess->isSuccessful()) {
            Log::error('Failed to submit batch transaction', ['output' => $submitProcess->getErrorOutput()]);
            throw new ProcessFailedException($submitProcess);
        }

        Log::info('Batch transaction submitted successfully');

        // Ažuriranje statusa zahteva
        foreach ($faucetRequests as $faucetRequest) {
            $faucetRequest->update(['status' => 'submitted']);
        }

        // Cleanup temporary files
        unlink(base_path("keys/tx_$uniqueId.raw"));
        unlink(base_path("keys/tx_$uniqueId.signed"));
    }

    private function fetchUtxos($paymentAddress)
    {
        $checkUtxosCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli query utxo --address $paymentAddress --testnet-magic 3311 --socket-path /ipc/node.socket";
        $process = new Process(explode(' ', $checkUtxosCommand));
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
        // Ukupna količina koju treba poslati
        $totalAmount = array_sum(array_column($faucetRequests, 'amount')) + $this->batchFee;
        $selectedUtxos = [];
        $accumulatedAmount = 0;

        // Iteracija kroz dostupne UTxO-e
        foreach ($utxos as $utxo) {
            if (strpos($utxo, 'lovelace') !== false) {
                $parts = preg_split('/\s+/', $utxo);
                $txIn = $parts[0] . "#" . $parts[1];
                $amount = (int)$parts[2];

                // Dodaj UTxO u selektovane UTxO-e
                $selectedUtxos[] = $txIn;
                $accumulatedAmount += $amount;

                // Ako smo sakupili dovoljno UTxO-a za pokrivanje ukupnog iznosa, prekidamo
                if ($accumulatedAmount >= $totalAmount) {
                    break;
                }
            }
        }

        return $accumulatedAmount >= $totalAmount ? $selectedUtxos : null;
    }

    private function calculateRemainingAmount($selectedUtxos, $fee, $totalAmount)
    {
        // Ukupna suma UTxO-ova
        $totalUtxoAmount = array_reduce($selectedUtxos, function ($carry, $utxo) {
            // Uzmi iznos iz UTxO-ova
            $parts = explode('#', $utxo);
            $amount = (int)preg_replace('/[^0-9]/', '', $parts[1]); // Očisti string od nebrojnih znakova
            return $carry + $amount;
        }, 0);

        // Računanje promene
        $remainingAmount = $totalUtxoAmount - $fee - $totalAmount;

        // Proveri da li je preostala suma pozitivna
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
