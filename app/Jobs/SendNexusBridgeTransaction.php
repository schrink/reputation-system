<?php

namespace App\Jobs;

use App\Models\BridgeTransaction;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Exception;

use Web3\Utils;
use Web3\Web3;
use Web3p\EthereumTx\Transaction;

class SendNexusBridgeTransaction implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $txHash;
    protected $web3;
    protected $util;

    /**
     * Create a new job instance.
     *
     * @param string $txHash
     */
    public function __construct($txHash)
    {
        $this->txHash = $txHash;
    }

    /**
     * Execute the job.
     *
     * @return void
     * @throws Exception
     */
    public function handle()
    {
        $this->web3 = new Web3(env('ETHEREUM_RPC_URL'));
        $this->util = new Utils();

        $transaction = BridgeTransaction::where('source_tx_hash', $this->txHash)->first();

        if (!$transaction) {
            Log::error('Transaction not found in database', ['txHash' => $this->txHash]);
            return;
        }

        $transaction->update([
            'status' => 'SubmittedToBridge'
        ]);

        Log::info('Starting SendNexusBridgeTransaction job', [
            'txHash' => $this->txHash,
        ]);

        $destinationAddress = $transaction->receiver_addresses;
        $amount = floor($transaction->amount * 1e18); // Convert to Wei

        Log::info('Starting SendEvmBridgeTransaction job', [
            'txHash' => $this->txHash,
            'destinationAddress' => $destinationAddress,
            'amount' => $amount
        ]);

        $account = $this->util->toChecksumAddress(env('ETHEREUM_WATCH_ADDRESS'));

        $this->web3->eth->getTransactionCount($account, 'latest', function ($err, $nonce) use ($destinationAddress, $amount, $transaction) {
            if ($err !== null) {
                Log::error('Failed to fetch nonce', ['error' => $err->getMessage()]);
                return;
            }

            $transaction->update([
                'status' => 'SubmittedToDestination'
            ]);

            $this->sendTransaction($nonce, $destinationAddress, $amount);
            $transaction->update([
                'status' => 'ExecutedOnDestination'
            ]);
        });
    }

    /**
     * Send the transaction to the blockchain.
     *
     * @param int $nonce
     * @param string $destinationAddress
     * @param float $amount
     */
    private function sendTransaction($nonce, $destinationAddress, $amount)
    {
        $gasLimit = 21000;
        $gasPrice = '20000000000'; // 20 Gwei in Wei
        $privateKey = env('ETHEREUM_PRIVATE_KEY');

        // Convert nonce to hexadecimal
        $nonceHex = '0x' . dechex($nonce);
        $gasLimitHex = '0x' . dechex($gasLimit);
        $gasPriceHex = '0x' . dechex($gasPrice);
        $valueHex = '0x' . dechex($amount); // Convert value to hexadecimal

        // Create the legacy transaction
        $transaction = new Transaction([
            'nonce' => $nonceHex,
            'from' => env('ETHEREUM_WATCH_ADDRESS'),
            'to' => $destinationAddress,
            'gas' => $gasLimitHex,
            'gasPrice' => $gasPriceHex,
            'value' => $valueHex,
            'chainId' => (int)env('ETHEREUM_CHAIN_ID', 5777),
            'data' => '' // Optional data field if needed
        ]);

        $signedTx = $transaction->sign($privateKey);

        Log::info('Transaction signed', ['signedTx' => $signedTx]);

        $this->web3->eth->sendRawTransaction('0x' . $signedTx, function ($err, $txHash) {
            if ($err !== null) {
                Log::error('Failed to send transaction', ['error' => $err->getMessage()]);
                return;
            }

            Log::info('Transaction sent successfully', ['txHash' => $txHash]);
        });
    }

    /**
     * Handle a job failure.
     *
     * @param \Exception $exception
     */
    public function failed(Exception $exception)
    {
        Log::error('Job SendNexusBridgeTransaction failed', ['error' => $exception->getMessage()]);
    }
}
