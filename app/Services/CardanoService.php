<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;

class CardanoService
{
    protected $baseUrl;

    public function __construct()
    {
        $this->baseUrl = env('BLOCKFROST_API_URL', 'http://localhost:3033');
    }

    public function getLatestBlockNumber()
    {
        try {
            $response = Http::get("{$this->baseUrl}/blocks/latest");
            return $response->json()['height'];
        } catch (\Exception $e) {
            Log::error('Error fetching latest block number: ' . $e->getMessage());
            return null;
        }
    }

    public function getTransactionMetadata($txHash)
    {
        try {
            $response = Http::get("{$this->baseUrl}/txs/{$txHash}/metadata");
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
            $response = Http::get("{$this->baseUrl}/blocks/{$blockHash}/txs");
            return $response->json();
        } catch (\Exception $e) {
            Log::error('Error fetching block transactions: ' . $e->getMessage());
            return [];
        }
    }

    public function getTransactionDetails($txHash)
    {
        try {
            $response = Http::get("{$this->baseUrl}/txs/{$txHash}");
            return $response->json();
        } catch (\Exception $e) {
            Log::error('Error fetching transaction details: ' . $e->getMessage());
            return null;
        }
    }

    private function getBlockHash($blockNumber)
    {
        try {
            $response = Http::get("{$this->baseUrl}/blocks/{$blockNumber}");
            return $response->json()['hash'];
        } catch (\Exception $e) {
            Log::error('Error fetching block hash: ' . $e->getMessage());
            return null;
        }
    }
}
