<?php

namespace App\Jobs;

use App\Models\FaucetRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;
use Exception;

class ConfirmTransaction implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $faucetRequestId;
    protected $address;
    protected $amount;
    protected $uniqueId;
    protected $signedTxFile;

    protected $maxRetries = 60; // Max retries for checking transaction status
    protected $retryInterval = 10; // Interval in seconds between retries

    public $tries = 3;

    public function backoff()
    {
        return [120];  // Backoff period between attempts
    }

    public function __construct($faucetRequestId, $address, $amount, $uniqueId, $signedTxFile)
    {
        $this->faucetRequestId = $faucetRequestId;
        $this->address = $address;
        $this->amount = $amount;
        $this->uniqueId = $uniqueId;
        $this->signedTxFile = $signedTxFile;
    }

    public function handle()
    {
        $faucetRequest = FaucetRequest::find($this->faucetRequestId);

        if (!$faucetRequest || $faucetRequest->status != 'submitted') {
            Log::info('Faucet request not found or already processed.', ['request_id' => $this->faucetRequestId]);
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
        Log::info('Transaction ID obtained', ['txId' => $txId]);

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
        throw new Exception('Transaction confirmation timeout');
    }

    public function failed(Exception $exception)
    {
        Log::error('Transaction confirmation failed', ['error' => $exception->getMessage()]);

        // Update the faucet request status to 'failed' if necessary
        $faucetRequest = FaucetRequest::find($this->faucetRequestId);
        if ($faucetRequest && $faucetRequest->status == 'submitted') {
            $faucetRequest->update(['status' => 'failed']);
        }
    }
}
