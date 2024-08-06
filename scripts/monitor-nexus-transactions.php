<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Services\EthereumService;
use App\Models\BridgeTransaction;
use App\Events\NewNexusTransactionDetected;
use Illuminate\Support\Facades\Log;
use Web3\Utils;

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$ethereumService = $app->make(EthereumService::class);
$watchedAddress = env('ETHEREUM_WATCH_ADDRESS');

// Fetch the last processed block number from cache or start from block 0 if not set
$lastBlock = cache()->get('last_block_number', 180533);

echo "Monitoring Ethereum transactions to $watchedAddress\n";
echo "Starting from block: $lastBlock\n";
//$txs = $ethereumService->getBlockTransactions(180534);
//echo "Transactions: " . json_encode($txs) . "\n";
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

while (true) {
    try {
        $currentBlock = $ethereumService->getLatestBlockNumber();

        // Process all unprocessed blocks
        for ($blockNumber = $lastBlock + 1; $blockNumber <= $currentBlock; $blockNumber++) {
            echo "Processing block number: $blockNumber\n";
            $transactions = $ethereumService->getBlockTransactions($blockNumber);

            foreach ($transactions as $tx) {
                if (strtolower($tx->to) === strtolower($watchedAddress)) {
                    echo "Transaction to $watchedAddress: " . $tx->hash . "\n";
                    $calldata = hexToUtf8($tx->input);
                    echo "Calldata: $calldata\n";

                    // Parse JSON calldata
                    $parsedData = parseJsonCalldata($calldata);
                    echo "Parsed data: " . json_encode($parsedData) . "\n";

                    if ($parsedData) {
                        echo "Amount " . hexWeiToEther($tx->value), "\n";
                        echo "Saving transaction to database\n";
                        BridgeTransaction::firstOrCreate(
                            ['source_tx_hash' => $tx->hash],
                            [
                                'sender_address' => $tx->from,
                                'receiver_addresses' => is_array($parsedData['destnationAddress']) ? implode(',', $parsedData['destnationAddress']) : $parsedData['destnationAddress'],
                                'amount' => hexWeiToEther($tx->value),
                                'origin_chain' => 'nexus',
                                'destination_chain' => $parsedData['destinationChain'],
                                'status' => 'DiscoveredOnSource',
                                'created_at' => now(),
                                'finished_at' => null
                            ]
                        );

                        echo "New transaction to $watchedAddress: " . $tx->hash . "\n";
                        event(new NewNexusTransactionDetected($tx->hash));
                    }
                }
            }
            cache()->put('last_block_number', $blockNumber);
        }

        $lastBlock = $currentBlock;
        cache()->put('last_block_number', $currentBlock);
        echo "Last processed block: $lastBlock\n";

    } catch (\Exception $e) {
        Log::error('Error monitoring transactions: ' . $e->getMessage());
    }

    // Wait for 2 seconds before checking again
    sleep(2);
}

function hexToUtf8($hex)
{
    // Remove the '0x' prefix if it exists
    if (strpos($hex, '0x') === 0) {
        $hex = substr($hex, 2);
    }

    // Convert hex to binary
    $binaryData = hex2bin($hex);

    // Return as UTF-8 string
    return $binaryData;
}

function hexWeiToEther($hex)
{
    // Remove the '0x' prefix if it exists
    if (strpos($hex, '0x') === 0) {
        $hex = substr($hex, 2);
    }

    // Convert the hex string to a decimal value
    $weiAmount = hexdec($hex);

    // Convert Wei to Ether by dividing by 10^18
    $etherAmount = $weiAmount / 1e18;

    return $etherAmount;
}
