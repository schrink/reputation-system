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

class ConfirmTransaction implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $faucetRequestId;
    protected $address;
    protected $amount;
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

    public function __construct($faucetRequestId, $address, $amount, $uniqueId, $txId, $usedUtxos)
    {
        $this->faucetRequestId = $faucetRequestId;
        $this->address = $address;
        $this->amount = $amount;
        $this->uniqueId = $uniqueId;
        $this->txId = $txId;
        $this->usedUtxos = $usedUtxos;
    }

    public function handle()
    {
        $faucetRequest = FaucetRequest::find($this->faucetRequestId);

        if (!$faucetRequest || $faucetRequest->status != 'submitted') {
            Log::info('Faucet request not found or already processed.', ['request_id' => $this->faucetRequestId]);
            return;
        }

        $retries = 0;

        // Use the transaction ID passed to the job
        $txId = $this->txId;
        Log::info('Using provided transaction ID', ['txId' => $txId]);

        while ($retries < $this->maxRetries) {
            // Check UTxO again to see if the transaction output exists at the destination address
            $checkUtxosCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli query utxo "
                . "--address {$this->address} "
                . "--testnet-magic 3311 "
                . "--socket-path /ipc/node.socket";
            $process = Process::fromShellCommandline($checkUtxosCommand);
            $process->setWorkingDirectory(base_path());
            $process->run();

            if ($process->isSuccessful()) {
                $output = $process->getOutput();

                // Split the output into lines and parse each line
                $lines = explode("\n", trim($output));
                foreach ($lines as $line) {
                    if (strpos($line, 'lovelace') !== false) {
                        $parts = preg_split('/\s+/', $line);
                        $utxoTxId = $parts[0];
                        $txIx = $parts[1];
                        $amount = (int)$parts[2];

                        // Check if the txId and amount matches the expected output
                        if ($utxoTxId === $txId && $amount === $this->amount) {
                            Log::info('Transaction confirmed', [
                                'address' => $this->address,
                                'amount' => $this->amount,
                                'txId' => $utxoTxId,
                                'txIx' => $txIx,
                                'uniqueId' => $this->uniqueId
                            ]);

                            // Remove UTxOs from pending set
                            $this->removeUtxosFromPending($this->usedUtxos);

                            $faucetRequest->update(['status' => 'finished']);
                            return;
                        }
                    }
                }
            }

            Log::info('Waiting for transaction confirmation', [
                'retries' => $retries,
                'address' => $this->address,
                'amount' => $this->amount,
                'uniqueId' => $this->uniqueId
            ]);
            sleep($this->retryInterval);
            $retries++;
        }

        Log::error('Transaction confirmation timeout', [
            'address' => $this->address,
            'amount' => $this->amount,
            'uniqueId' => $this->uniqueId
        ]);

        // Remove UTxOs from pending set due to timeout
        $this->removeUtxosFromPending($this->usedUtxos);

        throw new Exception('Transaction confirmation timeout');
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
        Log::error('Transaction confirmation failed', ['error' => $exception->getMessage()]);

        // Update the faucet request status to 'failed' if necessary
        $faucetRequest = FaucetRequest::find($this->faucetRequestId);
        if ($faucetRequest && $faucetRequest->status == 'submitted') {
            $faucetRequest->update(['status' => 'failed']);
        }

        // Remove UTxOs from pending set due to failure
        $this->removeUtxosFromPending($this->usedUtxos);
    }
}
