<?php

namespace App\Jobs;

use App\Models\FaucetRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Exception;

class ProcessNexusFaucetRequest implements ShouldQueue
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
        $address = $this->faucetRequest->address;
        $amount = $this->faucetRequest->amount;
        $userId = $this->faucetRequest->user_id;

        Log::info('Starting ProcessNexusFaucetRequest job', [
            'address' => $address,
            'amount' => $amount,
            'userId' => $userId
        ]);

        $paymentAddress = trim(file_get_contents(base_path('keys/payment.addr')));

        try {
            // Prepare payload for external API request
            $payload = [
                'bridgingFee' => 1000010, // Example fee, adjust as needed
                'destinationChain' => 'nexus',
                'originChain' => 'prime',
                'receivers' => [
                    [
                        'address' => $address,
                        'amount' => $amount
                    ]
                ],
                'senderAddress' => $paymentAddress
            ];

            // Send POST request to external API
            $response = Http::post('https://web-api-bridge.ethernal.tech/transaction/createBridgingTransaction', $payload);

            if ($response->failed()) {
                Log::error('Failed to get raw transaction from external service', ['response' => $response->body()]);
                throw new Exception('Failed to get raw transaction from external service');
            }

            $transactionData = $response->json();
            $txRaw = $transactionData['txRaw'];
            $txHash = $transactionData['txHash'];
            $txFee = $transactionData['txFee'];
            $bridgingFee = $transactionData['bridgingFee'];

            Log::info('Received transaction data from external service', [
                'txRaw' => $txRaw,
                'txHash' => $txHash,
                'txFee' => $txFee,
                'bridgingFee' => $bridgingFee
            ]);

            // Sign and submit the transaction
            $keysDir = '/keys';
            $paymentSkeyPath = "$keysDir/payment.skey";
            $uniqueId = uniqid(); // Generate a unique ID for file names

            $cborFormat = [
                'type' => 'Unwitnessed Tx BabbageEra',
                'description' => 'Ledger Cddl Format',
                'cborHex' => $txRaw
            ];

            $cborJson = json_encode($cborFormat, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES);
            if ($cborJson === false) {
                Log::error('Failed to encode CBOR format', ['txRaw' => $txRaw]);
                throw new Exception('Failed to encode CBOR format');
            }

            // Save raw transaction to file
            $rawTxFilePath = base_path("keys/tx_$uniqueId.raw");
            file_put_contents($rawTxFilePath, hex2bin($cborJson));

            // Sign the transaction
            $signCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction sign --signing-key-file $paymentSkeyPath --tx-body-file $keysDir/tx_$uniqueId.raw --out-file $keysDir/tx_$uniqueId.signed";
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

            // Update status to 'submitted'
            $this->faucetRequest->update(['status' => 'submitted']);

            // Check transaction status
            $this->waitForTransaction($address, $amount, $uniqueId, "$keysDir/tx_$uniqueId.signed");

            // Cleanup temporary files
            unlink($rawTxFilePath);
            unlink(base_path("keys/tx_$uniqueId.signed"));

            // Notify the user (optional)
            // You can use a notification mechanism to inform the user about the successful transaction here.

        } catch (Exception $e) {
            Log::error('Job ProcessNexusFaucetRequest failed', ['error' => $e->getMessage()]);

            $this->faucetRequest->update(['status' => 'failed']);
        }
    }

    private function waitForTransaction($address, $amount, $uniqueId, $signedTxFile)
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
                        $amountReceived = (int)$parts[2];

                        // Check if the txId and amount matches the expected output
                        if ($utxoTxId === $txId && $amountReceived === $amount) {
                            Log::info('Transaction confirmed', [
                                'address' => $address,
                                'amount' => $amount,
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
                'amount' => $amount,
                'uniqueId' => $uniqueId
            ]);
            sleep($this->retryInterval);
            $retries++;
        }

        Log::error('Transaction confirmation timeout', [
            'address' => $address,
            'amount' => $amount,
            'uniqueId' => $uniqueId
        ]);
        throw new Exception('Transaction confirmation timeout');
    }

    public function failed(Exception $exception)
    {
        // Send user notification of failure, etc...
        Log::error('Job ProcessNexusFaucetRequest failed', ['error' => $exception->getMessage()]);

        $this->faucetRequest->update(['status' => 'failed']);
    }
}
