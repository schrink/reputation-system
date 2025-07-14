<?php

namespace App\Console\Commands;

use App\Services\EthereumService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Http;
use Web3\Providers\HttpProvider;
use Web3\RequestManagers\HttpRequestManager;
use Web3\Web3;

class NexusStats extends Command
{
    protected $signature = 'nexus:audit-stats';
    protected $description = 'Collect audit-relevant stats from Nexus Blockscout';

    protected $base = 'https://explorer.nexus.testnet.apexfusion.org';
    protected $rpcUrl = 'https://rpc.nexus.testnet.apexfusion.org/';
    protected $web3;
    protected $eth;

    public function __construct()
    {
        parent::__construct();
        // Use the working Nexus RPC URL directly
        $this->web3 = new Web3(new HttpProvider(new HttpRequestManager($this->rpcUrl)));
        $this->eth = $this->web3->eth;
    }

    public function handle()
    {
        $this->info("📊 Nexus Testnet - Extended Audit Statistics\n");
        $this->info("Using RPC: {$this->rpcUrl}\n");

        // === GENERAL STATS via RPC ===
        $this->line("== General Network Statistics (via RPC) ==");
        $this->getRpcStats();

        // === LATEST BLOCKS via RPC ===
        $this->line("\n== Latest 10 Blocks (via RPC) ==");
        $this->getLatestBlocks();

        // === FALLBACK: Try Blockscout API ===
        $this->line("\n== Blockscout API Fallback ==");
        $this->tryBlockscoutApi();

        return 0;
    }

    protected function getRpcStats()
    {
        try {
            $latestBlock = $this->getLatestBlockNumber();
            $this->line(str_pad('Latest Block Number:', 30) . $latestBlock);
            
            // Get some sample blocks to calculate average block time
            $this->info("Fetching recent blocks for analysis...");
            $totalTxs = 0;
            
            for ($i = 0; $i < 10 && $latestBlock - $i > 0; $i++) {
                try {
                    $blockNumber = $latestBlock - $i;
                    $transactions = $this->getBlockTransactions($blockNumber);
                    $totalTxs += count($transactions);
                    
                    $this->line("Block #{$blockNumber} • txs=" . count($transactions));
                } catch (\Exception $e) {
                    $this->warn("Error fetching block #{$blockNumber}: " . $e->getMessage());
                }
            }
            
            $this->line(str_pad('Total TXs in last 10 blocks:', 30) . $totalTxs);
            $this->line(str_pad('Average TXs per block:', 30) . round($totalTxs / 10, 2));
            
        } catch (\Exception $e) {
            $this->error("❌ RPC Connection failed: " . $e->getMessage());
        }
    }

    protected function getLatestBlocks()
    {
        try {
            $latestBlock = $this->getLatestBlockNumber();
            
            for ($i = 0; $i < 10 && $latestBlock - $i > 0; $i++) {
                $blockNumber = $latestBlock - $i;
                try {
                    $transactions = $this->getBlockTransactions($blockNumber);
                    $this->line("Block #{$blockNumber} • txs=" . count($transactions) . " • via RPC");
                } catch (\Exception $e) {
                    $this->line("Block #{$blockNumber} • error: " . $e->getMessage());
                }
            }
        } catch (\Exception $e) {
            $this->error("❌ Could not fetch blocks via RPC: " . $e->getMessage());
        }
    }

    protected function getLatestBlockNumber()
    {
        $blockNumber = null;
        $this->eth->blockNumber(function ($err, $blockNumberResult) use (&$blockNumber) {
            if ($err !== null) {
                throw new \Exception("Error fetching block number: " . $err->getMessage());
            }
            $blockNumber = hexdec($blockNumberResult);
        });
        return $blockNumber;
    }

    protected function getBlockTransactions($blockNumber)
    {
        $transactions = [];
        $this->eth->getBlockByNumber('0x' . dechex($blockNumber), true, function ($err, $block) use (&$transactions) {
            if ($err !== null) {
                throw new \Exception("Error fetching block transactions: " . $err->getMessage());
            }
            $transactions = $block->transactions ?? [];
        });
        return $transactions;
    }

    protected function tryBlockscoutApi()
    {
        // === GENERAL STATS ===
        $this->line("Trying Blockscout API endpoints...");
        $this->fetchStat('Total Transactions', 'stats', 'txsCount');
        $this->fetchStat('Total Blocks', 'stats', 'blocksCount');
        $this->fetchStat('Wallet Addresses', 'stats', 'addressesCount');
        $this->fetchStat('Average Block Time (s)', 'stats', 'avgBlockTime');

        // === LATEST BLOCKS ===
        $this->line("\n== Blockscout Latest Blocks ==");
        $res = Http::timeout(10)->get($this->base . '/api/v2/blocks?limit=10');
        if ($res->successful()) {
            $blocks = $res->json();
            if (is_array($blocks)) {
                foreach ($blocks as $block) {
                    if (isset($block['number'], $block['transaction_count'])) {
                        $this->line("Block #{$block['number']} • txs={$block['transaction_count']} • age=" . ($block['age'] ?? 'unknown'));
                    }
                }
            } else {
                $this->warn("Unexpected response format: " . substr($res->body(), 0, 100) . "...");
            }
        } else {
            $this->warn("API v2 blocks endpoint failed: " . $res->body());
        }
    }

    protected function fetchStat(string $label, string $module, string $action, bool $isArray = false)
    {
        $res = Http::timeout(10)->get($this->base . '/api', [
            'module' => $module,
            'action' => $action,
        ]);

        if (!$res->successful()) {
            $this->warn("⚠️  $label: HTTP error (" . $res->status() . ")");
            return;
        }

        $response = $res->json();
        
        if (!isset($response['result'])) {
            $this->warn("⚠️  $label: " . ($response['message'] ?? 'Unknown error'));
            return;
        }

        $result = $response['result'];

        if ($isArray && is_array($result)) {
            $this->line("$label: " . count($result) . ' entries');
        } else {
            $this->line(str_pad($label . ':', 30) . $result);
        }
    }

    protected function printCostStat(string $label, array $costs)
    {
        if (empty($costs)) {
            $this->line("$label: no data");
            return;
        }

        $avg = array_sum($costs) / count($costs);
        $gwei = $avg / 1e9;
        $eth = $avg / 1e18;

        $this->line(str_pad($label . ':', 30) . round($gwei, 2) . ' Gwei (' . round($eth, 6) . ' ETH)');
    }
}