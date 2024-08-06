<?php

namespace App\Jobs;

use App\Models\FaucetRequest;
use App\Notifications\FaucetUsedNotification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Notification;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Illuminate\Support\Facades\Log;
use Exception;

class ProcessFaucetRequest implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $faucetRequest;
    protected $maxRetries = 60; // Max retries for checking transaction status
    protected $retryInterval = 10; // Interval in seconds between retries

    public function __construct(FaucetRequest $faucetRequest)
    {
        $this->faucetRequest = $faucetRequest;
    }

    public function handle()
    {
        $keysDir = '/keys';
        $address = $this->faucetRequest->address;
        $amount = $this->faucetRequest->amount;
        $userId = $this->faucetRequest->user_id;

        $paymentSkeyPath = "$keysDir/payment.skey";
        $paymentAddress = trim(file_get_contents(base_path('keys/payment.addr')));

        $uniqueId = uniqid(); // Generate a unique ID for file names

        Log::info('Starting ProcessFaucetRequest job', [
            'address' => $address,
            'amount' => $amount,
            'paymentAddress' => $paymentAddress,
            'userId' => $userId
        ]);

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
        $largestUtxo = null;
        $largestUtxoAmount = 0;

        foreach ($lines as $line) {
            if (strpos($line, 'lovelace') !== false) {
                $parts = preg_split('/\s+/', $line);
                $txIn = $parts[0] . "#" . $parts[1];
                $amount = (int)$parts[2];

                // Select the first 100 ADA UTXO for sending
                if ($amount === 100000000 && !$selectedTxIn) {
                    $selectedTxIn = $txIn;
                    $selectedTxInAmount = $amount;
                }

                // Select the largest UTXO for paying the fee
                if ($amount > $largestUtxoAmount) {
                    $largestUtxo = $txIn;
                    $largestUtxoAmount = $amount;
                }
            }
        }

        Log::info("Selected UTXO for sending: $selectedTxIn with amount: $selectedTxInAmount");
        Log::info("Selected UTXO for fee: $largestUtxo with amount: $largestUtxoAmount");

        if ($selectedTxIn && $largestUtxo) {
            // Calculate fee
            $changeAddress = $paymentAddress;
            $txOutAmount = $selectedTxInAmount;

            $buildRawCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction build-raw --tx-in $selectedTxIn --tx-in $largestUtxo --tx-out $address+$txOutAmount --tx-out $changeAddress+0 --fee 0 --out-file $keysDir/tx_$uniqueId.draft --metadata-json-file $metadataDockerPath";
            $buildProcess = new Process(explode(' ', $buildRawCommand));
            $buildProcess->setWorkingDirectory(base_path());
            $buildProcess->run();

            if (!$buildProcess->isSuccessful()) {
                Log::error('Failed to build raw transaction', ['output' => $buildProcess->getErrorOutput()]);
                throw new ProcessFailedException($buildProcess);
            }

            Log::info('Raw transaction built successfully');

            $protocolParamsCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli query protocol-parameters --testnet-magic 3311 --out-file $keysDir/protocol_$uniqueId.json --socket-path /ipc/node.socket";
            $protocolProcess = new Process(explode(' ', $protocolParamsCommand));
            $protocolProcess->setWorkingDirectory(base_path());
            $protocolProcess->run();

            if (!$protocolProcess->isSuccessful()) {
                Log::error('Failed to fetch protocol parameters', ['output' => $protocolProcess->getErrorOutput()]);
                throw new ProcessFailedException($protocolProcess);
            }

            Log::info('Protocol parameters fetched successfully');

            $calculateFeeCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction calculate-min-fee --tx-body-file $keysDir/tx_$uniqueId.draft --tx-in-count 2 --tx-out-count 2 --witness-count 2 --testnet-magic 3311 --protocol-params-file $keysDir/protocol_$uniqueId.json";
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

            $remainingAmount = $largestUtxoAmount - $fee;

            if ($remainingAmount < 0) {
                Log::error('Insufficient funds to cover the fee', ['remainingAmount' => $remainingAmount]);
                throw new Exception('Insufficient funds to cover the fee');
            }

            // Log detailed UTXO amounts and calculations
            Log::info("Transaction details: ", [
                'selectedTxIn' => $selectedTxIn,
                'selectedTxInAmount' => $selectedTxInAmount,
                'largestUtxo' => $largestUtxo,
                'largestUtxoAmount' => $largestUtxoAmount,
                'fee' => $fee,
                'remainingAmount' => $remainingAmount,
                'txOutAmount' => $txOutAmount
            ]);

            // Build the final transaction
            $buildRawCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction build-raw --tx-in $selectedTxIn --tx-in $largestUtxo --tx-out $address+$txOutAmount --tx-out $changeAddress+$remainingAmount --fee $fee --out-file $keysDir/tx_$uniqueId.raw --metadata-json-file $metadataDockerPath";
            $buildProcess = new Process(explode(' ', $buildRawCommand));
            $buildProcess->setWorkingDirectory(base_path());
            $buildProcess->run();

            if (!$buildProcess->isSuccessful()) {
                Log::error('Failed to build final transaction', ['output' => $buildProcess->getErrorOutput()]);
                throw new ProcessFailedException($buildProcess);
            }

            Log::info('Final transaction built successfully');

            $signCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction sign --signing-key-file $paymentSkeyPath --tx-body-file $keysDir/tx_$uniqueId.raw --out-file $keysDir/tx_$uniqueId.signed";
            $signProcess = new Process(explode(' ', $signCommand));
            $signProcess->setWorkingDirectory(base_path());
            $signProcess->run();

            if (!$signProcess->isSuccessful()) {
                Log::error('Failed to sign transaction', ['output' => $signProcess->getErrorOutput()]);
                throw new ProcessFailedException($signProcess);
            }

            Log::info('Transaction signed successfully');

            $submitCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction submit --tx-file $keysDir/tx_$uniqueId.signed --testnet-magic 3311 --socket-path /ipc/node.socket";
            $submitProcess = new Process(explode(' ', $submitCommand));
            $submitProcess->setWorkingDirectory(base_path());
            $submitProcess->run();

            if (!$submitProcess->isSuccessful()) {
                Log::error('Failed to submit transaction', ['output' => $submitProcess->getErrorOutput()]);
                throw new ProcessFailedException($submitProcess);
            }

            Log::info('Transaction submitted successfully');

            // Update status to 'submitted'
            $this->faucetRequest->update(['status' => 'submitted']);

            // Check transaction status
            $this->waitForTransaction($address, $txOutAmount, $uniqueId, "$keysDir/tx_$uniqueId.signed");

            // Cleanup temporary files
            unlink($metadataFilePath);
            unlink(base_path("keys/tx_$uniqueId.draft"));
            unlink(base_path("keys/tx_$uniqueId.raw"));
            unlink(base_path("keys/tx_$uniqueId.signed"));
            unlink(base_path("keys/protocol_$uniqueId.json"));
            try {
                Notification::route('slack', '#developer-notifications')
                    ->notify(new FaucetUsedNotification($address, $txOutAmount));
            } catch (Exception $e) {
                Log::error('Failed to send Slack notification', ['error' => $e->getMessage()]);
            }
        } else {
            Log::error('No suitable UTXO found');
        }
    }

    private function waitForTransaction($address, $txOutAmount, $uniqueId, $signedTxFile)
    {
        $retries = 0;

        // Get the transaction ID
        $getTxIdCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction txid --tx-file $signedTxFile";
        $txIdProcess = new Process(explode(' ', $getTxIdCommand));
        $txIdProcess->setWorkingDirectory(base_path());
        $txIdProcess->run();

        if (!$txIdProcess->isSuccessful()) {
            Log::error('Failed to get transaction ID', ['output' => $txIdProcess->getErrorOutput()]);
            throw new ProcessFailedException($txIdProcess);
        }

        $txId = trim($txIdProcess->getOutput());
        Log::info('Transaction ID obtained', ['txId' => $txId]);

        while ($retries < $this->maxRetries) {
            // Check UTXO again to see if the transaction output exists at the destination address
            $checkUtxosCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli query utxo --address $address --testnet-magic 3311 --socket-path /ipc/node.socket";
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
                        if ($utxoTxId === $txId && $amount === $txOutAmount) {
                            Log::info('Transaction confirmed', [
                                'address' => $address,
                                'amount' => $txOutAmount,
                                'txId' => $utxoTxId,
                                'txIx' => $txIx,
                                'uniqueId' => $uniqueId
                            ]);
                            $this->faucetRequest->update(['status' => 'finished']);
                            return;
                        }
                    }
                }
            }

            Log::info('Waiting for transaction confirmation', [
                'retries' => $retries,
                'address' => $address,
                'amount' => $txOutAmount,
                'uniqueId' => $uniqueId
            ]);
            sleep($this->retryInterval);
            $retries++;
        }

        Log::error('Transaction confirmation timeout', [
            'address' => $address,
            'amount' => $txOutAmount,
            'uniqueId' => $uniqueId
        ]);
        throw new Exception('Transaction confirmation timeout');
    }

    public function failed(Exception $exception)
    {
        // Send user notification of failure, etc...
        Log::error('Job ProcessFaucetRequest failed', ['error' => $exception->getMessage()]);

        $this->faucetRequest->update(['status' => 'failed']);
        // You can also send an email, SMS, or notify the user in any other way.
    }

}
