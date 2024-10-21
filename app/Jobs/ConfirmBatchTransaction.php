<?php

namespace App\Jobs;

use App\Models\FaucetRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;
use Exception;

class ConfirmBatchTransaction implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $faucetRequestIds;
    protected $uniqueId;
    protected $signedTxFile;

    protected $maxRetries = 60; // Max retries for checking transaction status
    protected $retryInterval = 10; // Interval in seconds between retries

    public $tries = 3;

    public function backoff()
    {
        return [120];  // Backoff period between attempts
    }

    public function __construct($faucetRequests, $uniqueId, $signedTxFile)
    {
        $this->faucetRequestIds = $faucetRequests->pluck('id')->toArray();
        $this->uniqueId = $uniqueId;
        $this->signedTxFile = $signedTxFile;
    }

    public function handle()
    {
        $faucetRequests = FaucetRequest::whereIn('id', $this->faucetRequestIds)->get();

        if ($faucetRequests->isEmpty()) {
            Log::info('No faucet requests found for confirmation.');
            return;
        }

        $retries = 0;

        // Get the transaction ID
        $getTxIdCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction txid --tx-file {$this->signedTxFile}";
        $txIdProcess = Process::fromShellCommandline($getTxIdCommand);
        $txIdProcess->setWorkingDirectory(base_path());
        $txIdProcess->run();

        if (!$txIdProcess->isSuccessful()) {
            Log::error('Failed to get transaction ID', ['output' => $txIdProcess->getErrorOutput()]);
            throw new ProcessFailedException($txIdProcess);
        }

        $txId = trim($txIdProcess->getOutput());
        Log::info('Batch transaction ID obtained', ['txId' => $txId]);

        while ($retries < $this->maxRetries) {
            $allConfirmed = true;

            foreach ($faucetRequests as $faucetRequest) {
                if ($faucetRequest->status != 'submitted') {
                    continue;
                }

                $address = $faucetRequest->address;
                $amount = $faucetRequest->amount;

                // Check UTxO for each address
                $checkUtxosCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli query utxo "
                    . "--address $address "
                    . "--testnet-magic 3311 "
                    . "--socket-path /ipc/node.socket";
                $process = Process::fromShellCommandline($checkUtxosCommand);
                $process->setWorkingDirectory(base_path());
                $process->run();

                if ($process->isSuccessful()) {
                    $output = $process->getOutput();

                    // Split the output into lines and parse each line
                    $lines = explode("\n", trim($output));
                    $found = false;
                    foreach ($lines as $line) {
                        if (strpos($line, 'lovelace') !== false) {
                            $parts = preg_split('/\s+/', $line);
                            $utxoTxId = $parts[0];
                            $txIx = $parts[1];
                            $utxoAmount = (int)$parts[2];

                            // Check if the txId and amount matches the expected output
                            if ($utxoTxId === $txId && $utxoAmount === $amount) {
                                $found = true;
                                $faucetRequest->update(['status' => 'finished']);
                                Log::info('Transaction confirmed for request', [
                                    'request_id' => $faucetRequest->id,
                                    'address' => $address,
                                    'amount' => $amount,
                                    'txId' => $utxoTxId,
                                    'txIx' => $txIx,
                                    'uniqueId' => $this->uniqueId
                                ]);
                                break;
                            }
                        }
                    }

                    if (!$found) {
                        $allConfirmed = false;
                    }
                } else {
                    $allConfirmed = false;
                }
            }

            if ($allConfirmed) {
                Log::info('All transactions in batch confirmed.');
                return;
            }

            Log::info('Waiting for batch transaction confirmation', [
                'retries' => $retries,
                'uniqueId' => $this->uniqueId
            ]);
            sleep($this->retryInterval);
            $retries++;
        }

        Log::error('Batch transaction confirmation timeout', ['uniqueId' => $this->uniqueId]);
        throw new Exception('Batch transaction confirmation timeout');
    }

    public function failed(Exception $exception)
    {
        Log::error('Batch transaction confirmation failed', ['error' => $exception->getMessage()]);

        // Update the faucet request statuses to 'failed' if necessary
        $faucetRequests = FaucetRequest::whereIn('id', $this->faucetRequestIds)
            ->where('status', 'submitted')
            ->get();

        foreach ($faucetRequests as $faucetRequest) {
            $faucetRequest->update(['status' => 'failed']);
        }
    }
}
