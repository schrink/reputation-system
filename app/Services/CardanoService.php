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

    /**
     * Retrieve pool details from Blockfrost.
     *
     * @param string $poolId
     * @return array|null
     */
    public function getPoolData(string $poolId): ?array
    {
        try {
            $response = Http::get("{$this->blockfrost}/pools/{$poolId}");
            return $response->json();
        } catch (\Exception $e) {
            Log::error('Error fetching pool data: ' . $e->getMessage());
            return null;
        }
    }

    /**
     * Check if the pool is registered.
     *
     * @param string $poolId
     * @return bool
     */
    public function isPoolRegistered(string $poolId): bool
    {
        $data = $this->getPoolData($poolId);
        return $data && isset($data['registration']) && !empty($data['registration']);
    }

    /**
     * Check if the pool has already received delegations.
     *
     * @param string $poolId
     * @return bool
     */
    public function hasPoolReceivedDelegations(string $poolId): bool
    {
        $data = $this->getPoolData($poolId);
        return $data && isset($data['live_stake']) && $data['live_stake'] > 199999900000;
    }

    /**
     * Get the latest tip (block) information from Koios
     * 
     * @param string $network 'mainnet' or 'testnet'
     * @return array|null
     */
    public function getTipInfo($network = 'mainnet')
    {
        $url = $network === 'mainnet' ? $this->koiosMainnet : $this->koiosTestnet;
        try {
      //      \Log::info('Attempting to fetch tip info from: ' . $url . '/tip');
            $response = Http::get("{$url}/tip");
            $data = $response->json();
            
        //    \Log::info('Koios tip response: ', ['data' => $data]);
            
            if (is_array($data) && count($data) > 0) {
                return $data[0]; // Return the first tip object
            }
            
            // If API call fails, return mock data for development
            \Log::warning('No data returned from Koios, using mock data');
            return $this->getMockTipInfo();
            
        } catch (\Exception $e) {
            \Log::error('Error fetching tip info from Koios: ' . $e->getMessage());
            // Return mock data on error
            return $this->getMockTipInfo();
        }
    }
    
    /**
     * Get the epoch parameters from Koios
     * 
     * @param string $network 'mainnet' or 'testnet'
     * @return array|null
     */
    public function getEpochParams($network = 'mainnet')
    {
        $url = $network === 'mainnet' ? $this->koiosMainnet : $this->koiosTestnet;
        try {
          //  \Log::info('Attempting to fetch epoch params from: ' . $url . '/epoch_params');
            $response = Http::get("{$url}/epoch_params");
            $data = $response->json();
            
          //  \Log::info('Koios epoch params response: ', ['data' => $data]);
            
            if (is_array($data) && count($data) > 0) {
                return $data[0]; // Return the first epoch params object
            }
            
            // If API call fails, return mock data
            \Log::warning('No epoch params data returned from Koios, using mock data');
            return $this->getMockEpochParams();
            
        } catch (\Exception $e) {
            \Log::error('Error fetching epoch parameters from Koios: ' . $e->getMessage());
            // Return mock data on error
            return $this->getMockEpochParams();
        }
    }
    
    /**
     * Get mock tip info for development or when API fails
     * 
     * @return array
     */
    private function getMockTipInfo()
    {
        return [
            'epoch_no' => 66,  // Updated to match current epoch
            'abs_slot' => 27699516,
            'epoch_slot' => 8316, // Seconds since start of epoch 66
            'block_no' => 491332
        ];
    }
    
    /**
     * Get mock epoch parameters for development or when API fails
     * 
     * @return array
     */
    private function getMockEpochParams()
    {
        return [
            'epoch_length' => 432000 // 5 days in seconds
        ];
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
