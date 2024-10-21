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
    protected $maxQueueSize = 3; // Prag za batch-ovanje
    protected $batchTimeout = 5; // Vreme čekanja za batch (sekunde)

    public $tries = 3; // Retry 3 times if the job fails

    public function backoff()
    {
        return [90];  // Backoff period (90 sekundi između pokušaja)
    }

    public function __construct(FaucetRequest $faucetRequest)
    {
        $this->faucetRequest = $faucetRequest;
    }

    public function handle()
    {
        try {
            // Proveri koliko zahteva trenutno čeka u queue-u
            $pendingRequests = FaucetRequest::where('status', 'pending')->count();

            if ($pendingRequests < $this->maxQueueSize) {
                // Ako nema gužve, procesiraj zahtev odmah
                $this->processImmediate();
            } else {
                // Ako ima gužve, batch-uj
                Log::info('Queue has more than ' . $this->maxQueueSize . ' requests, batching...');

                // Stavi zahtev u Redis queue za batch
                Redis::rpush('batch_faucet_queue', $this->faucetRequest->id);

                // Pokreni batch job ako je batch već spreman ili čekaj timeout
                if (Redis::llen('batch_faucet_queue') >= $this->maxQueueSize) {
                    ProcessBatchFaucetRequests::dispatch(); // Pokrećemo odmah batch
                } else {
                    // Čekaj batch timeout da se skupi dovoljno zahteva
                    ProcessBatchFaucetRequests::dispatch()->delay(now()->addSeconds($this->batchTimeout));
                }
            }
        } catch (Exception $e) {
            Log::error('Failed to process faucet request', ['error' => $e->getMessage(), 'request_id' => $this->faucetRequest->id]);
            throw $e;
        }
    }

    private function processImmediate()
    {
        Log::info('Processing immediate transaction for: ' . $this->faucetRequest->address);
        $this->faucetRequest->update(['status' => 'processing']);

        // Pokupi slobodan UTxO
        $utxo = $this->getAvailableUtxo();

        if (!$utxo) {
            Log::error('No available UTxO for immediate transaction.');
            $this->release(10); // Odloži job i pusti da pokuša ponovo kasnije
            return;
        }

        // Obeleži UTxO kao zauzet u Redis-u
        Redis::set('locked_utxo:' . $utxo, true, 'EX', 300); // Zaključaj UTxO na 300 sekundi (5 minuta)

        try {
            // Izvrši transakciju koristeći zauzeti UTxO
            $this->sendTransaction($utxo);
        } catch (Exception $e) {
            Log::error('Failed to process immediate transaction', ['error' => $e->getMessage(), 'utxo' => $utxo]);
            throw $e;
        } finally {
            // Oslobodi UTxO nakon što je transakcija završena ili ako je job propao
            Redis::del('locked_utxo:' . $utxo);
        }
    }

    private function getAvailableUtxo()
    {
        $paymentAddress = trim(file_get_contents(base_path('keys/payment.addr')));
        $checkUtxosCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli query utxo --address $paymentAddress --testnet-magic 3311 --socket-path /ipc/node.socket";
        $process = new Process(explode(' ', $checkUtxosCommand));
        $process->setWorkingDirectory(base_path());
        $process->run();

        if (!$process->isSuccessful()) {
            Log::error('Failed to fetch UTXOs', ['output' => $process->getErrorOutput()]);
            return null;
        }

        $utxos = explode("\n", trim($process->getOutput()));

        // Pronađi prvi slobodan UTxO koji nije zaključan u Redis-u
        foreach ($utxos as $utxo) {
            if (strpos($utxo, 'lovelace') !== false) {
                $parts = preg_split('/\s+/', $utxo);
                $txIn = $parts[0] . "#" . $parts[1];

                // Proveri da li je UTxO već zauzet
                if (!Redis::get('locked_utxo:' . $txIn)) {
                    return $txIn; // Pronađen slobodan UTxO
                }
            }
        }

        return null; // Nema slobodnih UTxO-a
    }

    private function sendTransaction($utxo)
    {
        $keysDir = '/keys';
        $address = $this->faucetRequest->address;
        $amount = $this->faucetRequest->amount;
        $paymentSkeyPath = "$keysDir/payment.skey";
        $paymentAddress = trim(file_get_contents(base_path('keys/payment.addr')));
        $uniqueId = uniqid(); // Jedinstveni ID za transakciju

        try {
            // Build transaction
            $buildRawCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction build-raw "
                . "--tx-in $utxo "
                . "--tx-out $address+$amount "
                . "--fee 0 --out-file $keysDir/tx_$uniqueId.raw";
            $buildProcess = new Process(explode(' ', $buildRawCommand));
            $buildProcess->setWorkingDirectory(base_path());
            $buildProcess->run();

            if (!$buildProcess->isSuccessful()) {
                Log::error('Failed to build raw transaction', ['output' => $buildProcess->getErrorOutput()]);
                throw new ProcessFailedException($buildProcess);
            }

            Log::info('Raw transaction built successfully');

            // Get protocol parameters for fee calculation
            $protocolParamsCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli query protocol-parameters --testnet-magic 3311 --out-file $keysDir/protocol_$uniqueId.json";
            $protocolProcess = new Process(explode(' ', $protocolParamsCommand));
            $protocolProcess->setWorkingDirectory(base_path());
            $protocolProcess->run();

            if (!$protocolProcess->isSuccessful()) {
                Log::error('Failed to fetch protocol parameters', ['output' => $protocolProcess->getErrorOutput()]);
                throw new ProcessFailedException($protocolProcess);
            }

            Log::info('Protocol parameters fetched successfully');

            // Calculate fee
            $calculateFeeCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction calculate-min-fee "
                . "--tx-body-file $keysDir/tx_$uniqueId.raw "
                . "--tx-in-count 1 --tx-out-count 1 --witness-count 1 --testnet-magic 3311 "
                . "--protocol-params-file $keysDir/protocol_$uniqueId.json";
            $feeProcess = new Process(explode(' ', $calculateFeeCommand));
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
            $remainingAmount = 100000000 - $fee; // Assuming 100 ADA UTxO

            $buildFinalCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction build-raw "
                . "--tx-in $utxo "
                . "--tx-out $address+$amount "
                . "--tx-out $paymentAddress+$remainingAmount "
                . "--fee $fee --out-file $keysDir/tx_$uniqueId.final.raw";
            $finalProcess = new Process(explode(' ', $buildFinalCommand));
            $finalProcess->setWorkingDirectory(base_path());
            $finalProcess->run();

            if (!$finalProcess->isSuccessful()) {
                Log::error('Failed to build final transaction', ['output' => $finalProcess->getErrorOutput()]);
                throw new ProcessFailedException($finalProcess);
            }

            Log::info('Final transaction built successfully');

            // Sign transaction
            $signCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction sign "
                . "--signing-key-file $paymentSkeyPath --tx-body-file $keysDir/tx_$uniqueId.final.raw "
                . "--out-file $keysDir/tx_$uniqueId.signed";
            $signProcess = new Process(explode(' ', $signCommand));
            $signProcess->setWorkingDirectory(base_path());
            $signProcess->run();

            if (!$signProcess->isSuccessful()) {
                Log::error('Failed to sign transaction', ['output' => $signProcess->getErrorOutput()]);
                throw new ProcessFailedException($signProcess);
            }

            Log::info('Transaction signed successfully');

            // Submit transaction
            $submitCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction submit --tx-file $keysDir/tx_$uniqueId.signed --testnet-magic 3311";
            $submitProcess = new Process(explode(' ', $submitCommand));
            $submitProcess->setWorkingDirectory(base_path());
            $submitProcess->run();

            if (!$submitProcess->isSuccessful()) {
                Log::error('Failed to submit transaction', ['output' => $submitProcess->getErrorOutput()]);
                throw new ProcessFailedException($submitProcess);
            }

            Log::info('Transaction submitted successfully');

            // Update request status to 'submitted'
            $this->faucetRequest->update(['status' => 'submitted']);

        } catch (Exception $e) {
            Log::error('Error occurred during transaction', ['error' => $e->getMessage(), 'utxo' => $utxo]);
            throw $e;
        } finally {
            // Clean up files
            unlink(base_path("keys/tx_$uniqueId.raw"));
            unlink(base_path("keys/tx_$uniqueId.final.raw"));
            unlink(base_path("keys/tx_$uniqueId.signed"));
        }
    }

    public function failed(Exception $exception)
    {
        // Logic when the job fails after all retries
        Log::error('Job ProcessFaucetRequest failed', ['error' => $exception->getMessage(), 'request_id' => $this->faucetRequest->id]);
    }
}
