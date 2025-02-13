<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CardanoService
{
    protected $blockfrost;
    protected $koiosMainnet;
    protected $koiosTestnet;


    public function __construct()
    {
        $this->blockfrost = env('BLOCKFROST_API_URL', 'http://localhost:3033');
        $this->koiosMainnet = config('services.koios.mainnet');
        $this->koiosTestnet = config('services.koios.testnet');
    }

    public function getLatestBlockNumber()
    {
        try {
            $response = Http::get("{$this->blockfrost}/blocks/latest");
            return $response->json()['height'];
        } catch (\Exception $e) {
            Log::error('Error fetching latest block number: ' . $e->getMessage());
            return null;
        }
    }

    public function getTransactionMetadata($txHash)
    {
        try {
            $response = Http::get("{$this->blockfrost}/txs/{$txHash}/metadata");
            return $response->json();
        } catch (\Exception $e) {
            Log::error('Error fetching transaction metadata: ' . $e->getMessage());
            return null;
        }
    }

    public function getBlockTransactions($blockNumber)
    {
        try {
            $blockHash = $this->getBlockHash($blockNumber);
            $response = Http::get("{$this->blockfrost}/blocks/{$blockHash}/txs");
            return $response->json();
        } catch (\Exception $e) {
            Log::error('Error fetching block transactions: ' . $e->getMessage());
            return [];
        }
    }

    public function getTransactionDetails($txHash)
    {
        try {
            $response = Http::get("{$this->blockfrost}/txs/{$txHash}");
            return $response->json();
        } catch (\Exception $e) {
            Log::error('Error fetching transaction details: ' . $e->getMessage());
            return null;
        }
    }

    public function getPoolIdFromTicker($ticker, $network = 'mainnet')
    {
        $url = $network === 'mainnet' ? $this->koiosMainnet : $this->koiosTestnet;
        try {
            $response = Http::get("{$url}/pool_list");
            $pool = collect($response->json())->firstWhere('ticker', $ticker);
            return $pool ? $pool['pool_id_bech32'] : null;
        } catch (\Exception $e) {
            Log::error('Error fetching pool ID: ' . $e->getMessage());
            return null;
        }
    }


    private function getBlockHash($blockNumber)
    {
        try {
            $response = Http::get("{$this->blockfrost}/blocks/{$blockNumber}");
            return $response->json()['hash'];
        } catch (\Exception $e) {
            Log::error('Error fetching block hash: ' . $e->getMessage());
            return null;
        }
    }

}
