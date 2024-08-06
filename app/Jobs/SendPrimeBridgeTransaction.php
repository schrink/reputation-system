<?php

namespace App\Jobs;

use App\Models\BridgeTransaction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Illuminate\Support\Facades\Log;
use Exception;

class SendPrimeBridgeTransaction implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $txHash;

    /**
     * Create a new job instance.
     *
     * @param string $txHash
     */
    public function __construct($txHash)
    {
        $this->txHash = $txHash;
    }

    /**
     * Execute the job.
     *
     * @return void
     * @throws Exception
     */
    public function handle()
    {
        $keysDir = '/keys';
        $bridgePaymentAddressPath = base_path('keys/bridge_payment.addr');
        $paymentAddress = trim(file_get_contents($bridgePaymentAddressPath));
        $paymentSkeyPath = "$keysDir/bridge_payment.skey";

        $transaction = BridgeTransaction::where('source_tx_hash', $this->txHash)->first();

        $transaction->update([
            'status' => 'SubmittedToBridge'
        ]);

        if (!$transaction) {
            Log::error('Transaction not found in database', ['txHash' => $this->txHash]);
            return;
        }

        $destinationAddress = $transaction->receiver_addresses;
        $amount = floor($transaction->amount * 1e6) / 1e6; // Round down to 6 decimals

        Log::info('Starting SendPrimeBridgeTransaction job', [
            'txHash' => $this->txHash,
            'destinationAddress' => $destinationAddress,
            'amount' => $amount,
            'paymentAddress' => $paymentAddress
        ]);

        // Fetch UTXOs
        $checkUtxosCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli query utxo --address $paymentAddress --testnet-magic 3311 --socket-path /ipc/node.socket";
        $process = new Process(explode(' ', $checkUtxosCommand));
        $process->setWorkingDirectory(base_path());
        $process->run();

        if (!$process->isSuccessful()) {
            Log::error('Failed to fetch UTXOs', ['output' => $process->getErrorOutput()]);
            throw new ProcessFailedException($process);
        }

        $output = $process->getOutput();
        Log::info('Fetched UTXOs', ['output' => $output]);

        // Parse the UTXO and select a suitable one
        $lines = explode("\n", trim($output));
        $selectedTxIn = null;
        $selectedTxInAmount = 0;

        foreach ($lines as $line) {
            if (strpos($line, 'lovelace') !== false) {
                $parts = preg_split('/\s+/', $line);
                $txIn = $parts[0] . "#" . $parts[1];
                $amountAvailable = (int)$parts[2];

                // Select the first UTXO that can cover the transaction and fees
                if ($amountAvailable > $amount * 1e6 && !$selectedTxIn) {
                    $selectedTxIn = $txIn;
                    $selectedTxInAmount = $amountAvailable;
                }
            }
        }

        if ($selectedTxIn) {
            Log::info("Selected UTXO for sending: $selectedTxIn with amount: $selectedTxInAmount");

            // Calculate fee and prepare the transaction
            $this->sendTransaction($selectedTxIn, $selectedTxInAmount, $destinationAddress, $amount, $paymentAddress, $paymentSkeyPath);

            $transaction->update([
                'status' => 'SubmittedToDestination'
            ]);
        } else {
            Log::error('No suitable UTXO found to cover the amount and fees');
            throw new Exception('No suitable UTXO found to cover the amount and fees');
        }


        $transaction->update([
            'status' => 'ExecutedOnDestination'
        ]);
    }

    /**
     * Sends a transaction using the Cardano CLI.
     *
     * @param string $txIn
     * @param int $txInAmount
     * @param string $destinationAddress
     * @param float $amount
     * @param string $paymentAddress
     * @param string $paymentSkeyPath
     * @throws ProcessFailedException
     */
    private function sendTransaction($txIn, $txInAmount, $destinationAddress, $amount, $paymentAddress, $paymentSkeyPath)
    {
        $uniqueId = uniqid();
        $keysDir = '/keys';

        // Build raw transaction
        $txOutAmount = (int)floor($amount * 1e6); // Convert to lovelace
        $changeAmount = $txInAmount - $txOutAmount - 100000; // Reserve some for fees

        $buildRawCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction build-raw --tx-in $txIn --tx-out $destinationAddress+$txOutAmount --tx-out $paymentAddress+$changeAmount --fee 100000 --out-file $keysDir/tx_$uniqueId.raw";
        $process = new Process(explode(' ', $buildRawCommand));
        $process->setWorkingDirectory(base_path());
        $process->run();

        if (!$process->isSuccessful()) {
            Log::error('Failed to build raw transaction', ['output' => $process->getErrorOutput()]);
            throw new ProcessFailedException($process);
        }

        Log::info('Raw transaction built successfully');

        // Sign the transaction
        $signCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction sign --signing-key-file $paymentSkeyPath --tx-body-file $keysDir/tx_$uniqueId.raw --out-file $keysDir/tx_$uniqueId.signed --testnet-magic 3311";
        $signProcess = new Process(explode(' ', $signCommand));
        $signProcess->setWorkingDirectory(base_path());
        $signProcess->run();

        if (!$signProcess->isSuccessful()) {
            Log::error('Failed to sign transaction', ['output' => $signProcess->getErrorOutput()]);
            throw new ProcessFailedException($signProcess);
        }

        Log::info('Transaction signed successfully');

        // Submit the transaction
        $submitCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction submit --tx-file $keysDir/tx_$uniqueId.signed --testnet-magic 3311 --socket-path /ipc/node.socket";
        $submitProcess = new Process(explode(' ', $submitCommand));
        $submitProcess->setWorkingDirectory(base_path());
        $submitProcess->run();

        if (!$submitProcess->isSuccessful()) {
            Log::error('Failed to submit transaction', ['output' => $submitProcess->getErrorOutput()]);
            throw new ProcessFailedException($submitProcess);
        }

        Log::info('Transaction submitted successfully');
    }

    /**
     * Handle a job failure.
     *
     * @param \Exception $exception
     */
    public function failed(Exception $exception)
    {
        Log::error('Job SendPrimeBridgeTransaction failed', ['error' => $exception->getMessage()]);
    }
}
