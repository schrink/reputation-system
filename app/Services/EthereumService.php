<?php

namespace App\Services;


use Web3\Providers\HttpProvider;
use Web3\RequestManagers\HttpRequestManager;
use Web3\Web3;


class EthereumService
{
    protected $web3;
    protected $eth;

    public function __construct()
    {
        $this->web3 = new Web3(new HttpProvider(new HttpRequestManager(env('ETHEREUM_RPC_URL'))));
        $this->eth = $this->web3->eth;
    }

    public function getLatestBlockNumber()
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

    public function getBlockTransactions($blockNumber)
    {
        $transactions = [];
        $this->eth->getBlockByNumber('0x' . dechex($blockNumber), true, function ($err, $block) use (&$transactions) {
            if ($err !== null) {
                throw new \Exception("Error fetching block transactions: " . $err->getMessage());
            }
            $transactions = $block->transactions;
        });
        return $transactions;
    }
}
