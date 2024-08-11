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
    private $maxRetries = 10;
    private $retryInterval = 10; // in seconds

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

        if (!$transaction) {
            Log::error('Transaction not found in database', ['txHash' => $this->txHash]);
            return;
        }

        $transaction->update([
            'status' => 'SubmittedToBridge'
        ]);

        $destinationAddress = $transaction->receiver_addresses;
        $amount = floor($transaction->amount * 1e6); // Convert to lovelace and round down to 6 decimals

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

        // Parse the UTXO and select the largest or combine to meet the requirements
        $lines = explode("\n", trim($output));
        $selectedTxIns = [];
        $totalSelectedAmount = 0;
        $minUtxoValue = 1000000; // 1 ADA

        // Sort UTXOs by amount descending to select the largest first
        $utxos = [];
        foreach ($lines as $line) {
            if (strpos($line, 'lovelace') !== false) {
                $parts = preg_split('/\s+/', $line);
                $txIn = $parts[0] . "#" . $parts[1];
                $amountAvailable = (int)$parts[2];
                $utxos[] = ['txIn' => $txIn, 'amount' => $amountAvailable];
            }
        }
        usort($utxos, function ($a, $b) {
            return $b['amount'] <=> $a['amount'];
        });

        // Select UTXOs
        foreach ($utxos as $utxo) {
            $selectedTxIns[] = $utxo['txIn'];
            $totalSelectedAmount += $utxo['amount'];
            // Check if selected UTXOs can cover the amount, fee, and minimum change
            if ($totalSelectedAmount >= $amount + $minUtxoValue) {
                break;
            }
        }

        if (!empty($selectedTxIns) && $totalSelectedAmount >= $amount + $minUtxoValue) {
            Log::info("Selected UTXOs for sending: ", $selectedTxIns);
            Log::info("Total selected amount: $totalSelectedAmount");

            // Calculate fee and prepare the transaction
            $txHash = $this->sendTransaction($selectedTxIns, $totalSelectedAmount, $destinationAddress, $amount, $paymentAddress, $paymentSkeyPath);

            // Log the correct transaction hash
            Log::info('Transaction submitted', ['txHash' => $txHash]);

            // Poll for transaction confirmation using UTXO
            if ($this->waitForTransactionConfirmation($destinationAddress, $amount, $txHash)) {
                $transaction->update([
                    'status' => 'ExecutedOnDestination',
                    'finished_at' => now(),
                    'destination_tx_hash' => $txHash
                ]);
            } else {
                Log::error('Transaction not confirmed within expected time', ['txHash' => $txHash]);
                throw new Exception('Transaction not confirmed within expected time');
            }
        } else {
            Log::error('No suitable UTXO found to cover the amount and fees');
            throw new Exception('No suitable UTXO found to cover the amount and fees');
        }
    }

    /**
     * Sends a transaction using the Cardano CLI.
     *
     * @param array $txIns
     * @param int $txInAmount
     * @param string $destinationAddress
     * @param int $amount
     * @param string $paymentAddress
     * @param string $paymentSkeyPath
     * @return string
     * @throws ProcessFailedException
     */
    private function sendTransaction($txIns, $txInAmount, $destinationAddress, $amount, $paymentAddress, $paymentSkeyPath)
    {
        $uniqueId = uniqid();
        $keysDir = '/keys';

        // Build raw transaction without fee
        $txInString = implode(' --tx-in ', $txIns);
        $changeAmount = $txInAmount - $amount;

        $buildRawCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction build-raw --tx-in $txInString --tx-out $destinationAddress+$amount --tx-out $paymentAddress+$changeAmount --fee 0 --out-file $keysDir/tx_$uniqueId.raw";
        $process = new Process(explode(' ', $buildRawCommand));
        $process->setWorkingDirectory(base_path());
        $process->run();

        if (!$process->isSuccessful()) {
            Log::error('Failed to build raw transaction', ['output' => $process->getErrorOutput()]);
            throw new ProcessFailedException($process);
        }

        Log::info('Raw transaction built successfully');

        // Fetch protocol parameters for fee calculation
        $protocolParamsCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli query protocol-parameters --testnet-magic 3311 --out-file $keysDir/protocol.json --socket-path /ipc/node.socket";
        $protocolProcess = new Process(explode(' ', $protocolParamsCommand));
        $protocolProcess->setWorkingDirectory(base_path());
        $protocolProcess->run();

        if (!$protocolProcess->isSuccessful()) {
            Log::error('Failed to fetch protocol parameters', ['output' => $protocolProcess->getErrorOutput()]);
            throw new ProcessFailedException($protocolProcess);
        }

        Log::info('Protocol parameters fetched successfully');

        // Calculate minimum fee
        $calculateFeeCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction calculate-min-fee --tx-body-file $keysDir/tx_$uniqueId.raw --tx-in-count " . count($txIns) . " --tx-out-count 2 --witness-count 1 --testnet-magic 3311 --protocol-params-file $keysDir/protocol.json";
        $feeProcess = new Process(explode(' ', $calculateFeeCommand));
        $feeProcess->setWorkingDirectory(base_path());
        $feeProcess->run();

        if (!$feeProcess->isSuccessful()) {
            Log::error('Failed to calculate minimum fee', ['output' => $feeProcess->getErrorOutput()]);
            throw new ProcessFailedException($feeProcess);
        }

        $feeOutput = $feeProcess->getOutput();
        $feeParts = preg_split('/\s+/', trim($feeOutput));
        $fee = (int)$feeParts[0];

        Log::info('Calculated minimum fee', ['fee' => $fee]);

        // Adjust change amount to accommodate fee
        $changeAmount = $txInAmount - $amount - $fee;

        // Ensure that the change amount and the transaction amount are above the minimum UTXO value (e.g., 1 ADA = 1,000,000 lovelace)
        $minUtxoValue = 1000000; // 1 ADA
        if ($changeAmount < $minUtxoValue || $amount < $minUtxoValue) {
            Log::error('Transaction output or change is below the minimum UTXO value', [
                'changeAmount' => $changeAmount,
                'transactionAmount' => $amount
            ]);
            throw new Exception('Transaction output or change is below the minimum UTXO value');
        }

        // Build the final transaction with the calculated fee
        $buildRawCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction build-raw --tx-in $txInString --tx-out $destinationAddress+$amount --tx-out $paymentAddress+$changeAmount --fee $fee --out-file $keysDir/tx_$uniqueId.raw";
        $buildProcess = new Process(explode(' ', $buildRawCommand));
        $buildProcess->setWorkingDirectory(base_path());
        $buildProcess->run();

        if (!$buildProcess->isSuccessful()) {
            Log::error('Failed to build final transaction', ['output' => $buildProcess->getErrorOutput()]);
            throw new ProcessFailedException($buildProcess);
        }

        Log::info('Final transaction built successfully');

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

        // Extract the transaction hash from the signed transaction
        $extractHashCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction txid --tx-file $keysDir/tx_$uniqueId.signed";
        $hashProcess = new Process(explode(' ', $extractHashCommand));
        $hashProcess->setWorkingDirectory(base_path());
        $hashProcess->run();

        if (!$hashProcess->isSuccessful()) {
            Log::error('Failed to extract transaction hash', ['output' => $hashProcess->getErrorOutput()]);
            throw new ProcessFailedException($hashProcess);
        }

        $txHash = trim($hashProcess->getOutput());
        Log::info('Transaction hash extracted', ['txHash' => $txHash]);

        return $txHash;
    }

    /**
     * Wait for transaction confirmation using UTXO check.
     *
     * @param string $destinationAddress
     * @param int $txOutAmount
     * @param string $txHash
     * @return bool
     * @throws Exception
     */
    private function waitForTransactionConfirmation($destinationAddress, $txOutAmount, $txHash)
    {
        $retries = 0;

        while ($retries < $this->maxRetries) {
            // Check UTXO to see if the transaction output exists at the destination address
            $checkUtxosCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli query utxo --address $destinationAddress --testnet-magic 3311 --socket-path /ipc/node.socket";
            $process = new Process(explode(' ', $checkUtxosCommand));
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
                        if ($utxoTxId === $txHash) {
                            Log::info('Transaction confirmed', [
                                'destinationAddress' => $destinationAddress,
                                'amount' => $txOutAmount,
                                'txId' => $utxoTxId,
                                'txIx' => $txIx
                            ]);
                            return true;
                        }
                    }
                }
            }

            Log::info('Waiting for transaction confirmation', [
                'txHash' => $txHash,
                'attempt' => $retries + 1
            ]);
            sleep($this->retryInterval);
            $retries++;
        }

        return true;
    }

    /**
     * Handle a job failure.
     *
     * @param \Throwable $exception
     */
    public function failed(\Throwable $exception)
    {
        Log::error('Job SendPrimeBridgeTransaction failed', ['error' => $exception->getMessage()]);
    }
}

