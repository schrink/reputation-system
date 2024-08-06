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
use phpseclib\Math\BigInteger;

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
        $amountString = $transaction->amount;

        // Log the amount to diagnose the problem
        Log::info('Transaction amount retrieved', ['amountString' => $amountString]);

        // Validate and format amount
        if (!is_numeric($amountString) || $amountString <= 0) {
            Log::error('Invalid transaction amount', ['amount' => $amountString]);
            return;
        }

        // Ensure the multiplier is a string
        $amount = new BigInteger(bcmul($amountString, '1000000000000000000', 0)); // Convert amount to Wei

        Log::info('Preparing to send transaction', [
            'txHash' => $this->txHash,
            'destinationAddress' => $destinationAddress,
            'amountWei' => $amount->toString()
        ]);

        $account = $this->util->toChecksumAddress(env('ETHEREUM_WATCH_ADDRESS'));

        // Check Ether balance before proceeding
        $this->web3->eth->getBalance($account, 'latest', function ($err, $balance) use ($account, $destinationAddress, $amount, $transaction) {
            if ($err !== null) {
                Log::error('Failed to get Ether balance', ['error' => $err->getMessage()]);
                return;
            }

            // If balance is an array, sum its elements to get the full balance
            if (is_array($balance)) {
                $balanceInWei = array_reduce($balance, function ($carry, $item) {
                    return $carry->add(new BigInteger($item));
                }, new BigInteger(0));
            } else {
                $balanceInWei = new BigInteger($balance);
            }

            $balanceInEther = $this->util->fromWei($balanceInWei, 'ether');
            Log::info('Ether balance', ['balanceEther' => $balanceInEther->toString()]);

            $this->web3->eth->getTransactionCount($account, 'latest', function ($err, $nonce) use ($balanceInWei, $destinationAddress, $amount, $transaction) {
                if ($err !== null) {
                    Log::error('Failed to fetch nonce', ['error' => $err->getMessage()]);
                    return;
                }

                $gasLimit = new BigInteger('21000');
                $gasPrice = new BigInteger('20000000000'); // 20 Gwei
                $transactionCost = $amount->add($gasLimit->multiply($gasPrice));

                Log::info('Transaction cost calculated', [
                    'valueWei' => $amount->toString(),
                    'gasLimit' => $gasLimit->toString(),
                    'gasPrice' => $gasPrice->toString(),
                    'transactionCostWei' => $transactionCost->toString()
                ]);

                if ($balanceInWei->compare($transactionCost) < 0) {
                    Log::error('Insufficient funds for transaction', [
                        'requiredWei' => $transactionCost->toString(),
                        'availableWei' => $balanceInWei->toString()
                    ]);
                    return;
                }

                $this->sendTransaction($nonce, $destinationAddress, $amount, $gasLimit, $gasPrice);
                $transaction->update([
                    'status' => 'ExecutedOnDestination'
                ]);
            });
        });
    }

    /**
     * Send the transaction to the blockchain.
     *
     * @param int $nonce
     * @param string $destinationAddress
     * @param BigInteger $amount
     * @param BigInteger $gasLimit
     * @param BigInteger $gasPrice
     */
    private function sendTransaction($nonce, $destinationAddress, BigInteger $amount, BigInteger $gasLimit, BigInteger $gasPrice)
    {
        $privateKey = env('ETHEREUM_PRIVATE_KEY');

        // Convert nonce to hexadecimal using BigInteger
        $nonceHex = '0x' . (new BigInteger($nonce))->toHex();
        $gasLimitHex = '0x' . $gasLimit->toHex();
        $gasPriceHex = '0x' . $gasPrice->toHex();
        $valueHex = '0x' . $amount->toHex(); // Convert value to hexadecimal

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
     * @param \Throwable $exception
     */
    public function failed(\Throwable $exception)
    {
        Log::error('Job SendNexusBridgeTransaction failed', ['error' => $exception->getMessage()]);
    }
}
