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
use Exception;

class ConfirmBatchTransaction implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $faucetRequestIds;
    protected $uniqueId;
    protected $txId;
    protected $usedUtxos;

    protected $maxRetries = 60; // Max retries for checking transaction status
    protected $retryInterval = 10; // Interval in seconds between retries

    public $tries = 3;

    public function backoff()
    {
        return [120];  // Backoff period between attempts
    }

    public function __construct($faucetRequests, $uniqueId, $txId, $usedUtxos)
    {
        // Store the IDs of the faucet requests for later retrieval
        $this->faucetRequestIds = $faucetRequests->pluck('id')->toArray();
        $this->uniqueId = $uniqueId;
        $this->txId = $txId;
        $this->usedUtxos = $usedUtxos;
    }

    public function handle()
    {
        // Retrieve the faucet requests from the database
        $faucetRequests = FaucetRequest::whereIn('id', $this->faucetRequestIds)->get();

        if ($faucetRequests->isEmpty()) {
            Log::info('No faucet requests found for confirmation.');
            return;
        }

        $retries = 0;

        // Use the transaction ID passed to the job
        $txId = $this->txId;
        Log::info('Using provided batch transaction ID', ['txId' => $txId]);

        while ($retries < $this->maxRetries) {
            $allConfirmed = true;

            foreach ($faucetRequests as $faucetRequest) {
                if ($faucetRequest->status != 'submitted') {
                    continue; // Skip if the request is not in 'submitted' status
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
                    Log::error('Failed to query UTxO for address', [
                        'address' => $address,
                        'error' => $process->getErrorOutput()
                    ]);
                }
            }

            if ($allConfirmed) {
                Log::info('All transactions in batch confirmed.');

                // Remove UTxOs from pending set
                $this->removeUtxosFromPending($this->usedUtxos);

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

        // Remove UTxOs from pending set due to timeout
        $this->removeUtxosFromPending($this->usedUtxos);

        throw new Exception('Batch transaction confirmation timeout');
    }

    private function removeUtxosFromPending($utxos)
    {
        foreach ($utxos as $utxo) {
            $pendingKey = 'pending_utxo:' . $utxo['txIn'];
            Redis::del($pendingKey);
        }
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

        // Remove UTxOs from pending set due to failure
        $this->removeUtxosFromPending($this->usedUtxos);
    }
}
