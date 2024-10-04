<?php

require __DIR__ . '/../vendor/autoload.php';

use App\Services\EthereumService;
use App\Models\BridgeTransaction;
use App\Events\NewNexusTransactionDetected;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Web3\Utils;

$app = require_once __DIR__ . '/../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

$ethereumService = $app->make(EthereumService::class);
$watchedAddress = env('ETHEREUM_WATCH_ADDRESS');

// Function to parse JSON calldata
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

// Function to convert hex to UTF-8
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

// Function to convert Wei to Ether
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

echo "Monitoring Ethereum transactions to $watchedAddress\n";

// Loop to continuously monitor for new blocks
// disabling tx monitor for now
while (false) {
    try {
        // Use a lock to ensure only one process accesses the critical section
        $lock = Cache::lock('block_monitor_lock', 10);

        if ($lock->get()) {
            try {
                // Fetch the last processed block number from cache
                $lastBlock = Cache::get('last_block_number', 0);

                // Get the latest block number
                $currentBlock = $ethereumService->getLatestBlockNumber();
                echo "Current block: $currentBlock\n";
                echo "Last processed block: $lastBlock\n";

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
                                $totalAmountReceived = hexWeiToEther($tx->value);
                                echo "Amount received " . $totalAmountReceived, "\n";

                                $bridgingFeeInWei = "1.00001"; // make sure the frontend uses the same fee (1.00001 APEX)
                                $minimumAmountToBridge = "1"; // 1 APEX minimum
                                echo "Bridging fee: ".$bridgingFeeInWei."\n";

                                $amountToBridge = bcsub($totalAmountReceived, $bridgingFeeInWei);
                                echo "Amount to bridge: ".$amountToBridge."\n";
                                if(bcsub($amountToBridge, $minimumAmountToBridge) < 0){
                                    echo "Insufficient funds to cover bridgeTx fee, skipping transaction.";
                                    continue; // exit iteration and proceed to next tx
                                }

                                echo "Amount to bridge ".$amountToBridge;

                                echo "Saving transaction to database\n";
                                BridgeTransaction::firstOrCreate(
                                    ['source_tx_hash' => $tx->hash],
                                    [
                                        'sender_address' => $tx->from,
                                        'receiver_addresses' => is_array($parsedData['destnationAddress']) ? implode('', $parsedData['destnationAddress']) : $parsedData['destnationAddress'],
                                        'amount' => (string)$amountToBridge,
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

                    // Update the cache after processing each block
                    Cache::put('last_block_number', $blockNumber);
                }
            } finally {
                $lock->release();
            }
        } else {
            echo "Could not acquire lock, skipping this iteration.\n";
        }
    } catch (\Exception $e) {
        Log::error('Error monitoring transactions: ' . $e->getMessage());
    }

    // Wait for 2 seconds before checking again
    sleep(2);
}
