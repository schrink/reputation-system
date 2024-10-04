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

// disabling tx monitor for now
while (false) {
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
                    $metaJson = json_encode($metadata['json_metadata']);
                    echo "metaJson: " . $metaJson . "\n"; // Debugging line

                    $parsedData = parseJsonCalldata($metadata['json_metadata']);
                    echo "parsedData: " . json_encode($parsedData) . "\n"; // Debugging line

                    if ($parsedData) {
                        //$amount = $parsedData['fa'] ?? 0; // Assuming metadata contains amount
                        $amount = $parsedData['tx'][0]['m'] ?? 0; // Assuming metadata contains amount
                        $amountAda = $amount / 1e6; // Convert to ADA if needed

                        // TODO - check outputs to see if tx outputs include $watchedAddress, and potentially check if amount is the correct one
                        if ($parsedData['d'] == 'nexus') {
                            BridgeTransaction::firstOrCreate(
                                ['source_tx_hash' => $txHash],
                                [
                                    'sender_address' => implode('', $parsedData['s']),
                                    'receiver_addresses' => $parsedData['tx'][0]['a'][0] . $parsedData['tx'][0]['a'][1],
                                    'amount' => $amountAda,
                                    'origin_chain' => 'prime',
                                    'destination_chain' => $parsedData['d'],
                                    'status' => 'DiscoveredOnSource',
                                    'created_at' => now(),
                                    'finished_at' => null
                                ]
                            );

                            echo "New transaction metadata to $watchedAddress: $txHash\n";
                            event(new NewPrimeTransactionDetected($txHash));
                        }
                    } else {
                        echo "Condition was not met for transaction: $txHash\n"; // Debugging line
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

    // Wait for 10 seconds before checking again
    sleep(10);
}

function parseJsonCalldata($calldata)
{
    try {
        // Check if metadata contains the expected keys
        if (isset($calldata['d'], $calldata['s'])) {
            return $calldata;
        }
    } catch (\Exception $e) {
        Log::error('Error parsing calldata: ' . $e->getMessage());
    }
    return null;
}
