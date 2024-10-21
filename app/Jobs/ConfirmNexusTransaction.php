<?php
namespace App\Jobs;

use App\Models\FaucetRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

class ConfirmNexusTransaction implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $faucetRequest;
    protected $txHash;
    protected $address;
    protected $amount;

    public $tries = 10;  // Number of retries for confirmation
    public $retryInterval = 10;  // Interval between retries in seconds

    public function __construct(FaucetRequest $faucetRequest, $txHash, $amount, $address)
    {
        $this->faucetRequest = $faucetRequest;
        $this->txHash = $txHash;
        $this->address = $address;
        $this->amount = $amount;
    }

    public function handle()
    {
        Log::info('Checking transaction status for confirmation', [
            'txHash' => $this->txHash,
            'address' => $this->address
        ]);

        $retries = 0;
        while ($retries < $this->tries) {
            // Query the UTXO to see if the transaction is confirmed
            $checkUtxosCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli query utxo --address {$this->address} --testnet-magic 3311 --socket-path /ipc/node.socket";
            $process = new Process(explode(' ', $checkUtxosCommand));
            $process->setWorkingDirectory(base_path());
            $process->run();

            if ($process->isSuccessful()) {
                $output = $process->getOutput();

                // Parse the output to check if the txHash and amount are found
                if ($this->isTransactionConfirmed($output)) {
                    Log::info('Transaction confirmed', ['txHash' => $this->txHash]);
                    $this->faucetRequest->update(['status' => 'finished']);
                    return;
                }
            }

            Log::info('Retrying transaction confirmation', [
                'txHash' => $this->txHash,
                'retry' => $retries
            ]);

            sleep($this->retryInterval); // Sleep before next retry
            $retries++;
        }

        Log::error('Transaction confirmation failed after retries', [
            'txHash' => $this->txHash
        ]);

        $this->faucetRequest->update(['status' => 'failed']);
    }

    private function isTransactionConfirmed($output)
    {
        $lines = explode("\n", trim($output));
        foreach ($lines as $line) {
            if (strpos($line, 'lovelace') !== false) {
                $parts = preg_split('/\s+/', $line);
                $txHash = $parts[0];
                $amountReceived = (int) $parts[2];

                if ($txHash === $this->txHash && $amountReceived === $this->amount) {
                    return true;
                }
            }
        }

        return false;
    }
}
