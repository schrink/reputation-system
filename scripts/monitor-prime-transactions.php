<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Services\CardanoService;
use App\Models\BridgeTransaction;
use App\Events\NewPrimeTransactionDetected;
use Illuminate\Support\Facades\Log;

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$cardanoService = $app->make(CardanoService::class);
$watchedAddress = env('CARDANO_WATCH_ADDRESS');

// Fetch the last processed block number from cache or start from block 0 if not set
$lastBlock = cache()->get('cardano_last_block_number', 7050443);

echo "Monitoring Cardano transactions to $watchedAddress\n";
echo "Starting from block: $lastBlock\n";

while (true) {
    try {
        $currentBlock = $cardanoService->getLatestBlockNumber();

        // Process all unprocessed blocks
        for ($blockNumber = $lastBlock + 1; $blockNumber <= $currentBlock; $blockNumber++) {
            echo "Processing block number: $blockNumber\n";
            $transactions = $cardanoService->getBlockTransactions($blockNumber);

            echo "Transactions: " . json_encode($transactions) . "\n";
            foreach ($transactions as $txHash) {
                $transactionMetadata = $cardanoService->getTransactionMetadata($txHash);

                echo "Transaction metadata: " . json_encode($transactionMetadata) . "\n";
                foreach ($transactionMetadata as $metadata) {
                    $metaJson = json_encode($metadata);
                    $parsedData = parseJsonCalldata($metaJson);

                    if ($parsedData && strpos($metaJson, $watchedAddress) !== false) {
                        $amount = $parsedData['amount'] ?? 0; // Assuming metadata contains amount
                        $amountAda = $amount / 1e6; // Convert to ADA if needed

                        BridgeTransaction::firstOrCreate(
                            ['source_tx_hash' => $txHash],
                            [
                                'sender_address' => 'unknown', // Adjust as needed
                                'receiver_addresses' => $parsedData['destnationAddress'],
                                'amount' => $amountAda,
                                'origin_chain' => 'cardano',
                                'destination_chain' => $parsedData['destinationChain'],
                                'status' => 'DiscoveredOnSource',
                                'created_at' => now(),
                                'finished_at' => null
                            ]
                        );

                        echo "New transaction metadata to $watchedAddress: $txHash\n";
                        event(new NewPrimeTransactionDetected($txHash));
                    }
                }
            }

            cache()->put('cardano_last_block_number', $blockNumber);
        }

        $lastBlock = $currentBlock;
        cache()->put('cardano_last_block_number', $currentBlock);
        echo "Last processed block: $lastBlock\n";

    } catch (\Exception $e) {
        Log::error('Error monitoring transactions: ' . $e->getMessage());
    }

    // Wait for 2 seconds before checking again
    sleep(10);
}

function parseJsonCalldata($calldata)
{
    try {
        $data = json_decode($calldata, true);
        if (isset($data['destinationChain']) && isset($data['destnationAddress'])) {
            return $data;
        }
    } catch (\Exception $e) {
        Log::error('Error parsing calldata: ' . $e->getMessage());
    }
    return null;
}
