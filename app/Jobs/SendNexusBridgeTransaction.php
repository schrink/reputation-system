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
use Web3p\EthereumTx\EIP1559Transaction;
use Web3p\EthereumTx\EIP2930Transaction;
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
    public function __construct($txHash = "0x0")
    {
        $this->txHash = $txHash || "0x0";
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

        $transaction->update([
            'status' => 'SubmittedToBridge'
        ]);

        if (!$transaction) {
            Log::error('Transaction not found in database', ['txHash' => $this->txHash]);
            return;
        }

        Log::info('Starting SendNexusBridgeTransaction job', [
            'txHash' => $this->txHash,
        ]);
        $destinationAddress = $transaction->receiver_addresses;

        $amount = floor($transaction->amount * 1e18) / 1e18; // Round down to 6 decimals in Ether

        echo "Destination Address: $destinationAddress\n";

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
     * @param string $privateKey
     */
    private function sendTransaction($nonce, $destinationAddress, $amount)
{
    $gasLimit = 21000;
    $privateKey = env('ETHEREUM_PRIVATE_KEY');

    // Fetch the current base fee and adjust transaction parameters
    $this->web3->eth->getBlockByNumber('latest', false, function ($err, $block) use ($nonce, $destinationAddress, $amount, $gasLimit, $privateKey) {
        if ($err !== null) {
            Log::error('Failed to fetch latest block', ['error' => $err->getMessage()]);
            return;
        }

        // Handle the base fee as a BigInteger, converting from hex
        $baseFeePerGas = new \phpseclib\Math\BigInteger(substr($block->baseFeePerGas, 2), 16);
        $maxPriorityFeePerGas = new \phpseclib\Math\BigInteger('2000000000'); // 2 Gwei in Wei
        $maxFeePerGas = $baseFeePerGas->add($maxPriorityFeePerGas);

        // Log the calculated gas fees
        Log::info('Gas Fees Calculated', [
            'baseFeePerGas' => $baseFeePerGas->toHex(),
            'maxPriorityFeePerGas' => $maxPriorityFeePerGas->toHex(),
            'maxFeePerGas' => $maxFeePerGas->toHex(),
        ]);

        // Convert nonce and gas values using BigInteger
        $nonceHex = '0x' . (new \phpseclib\Math\BigInteger($nonce))->toHex();
        $gasLimitHex = '0x' . dechex($gasLimit);
        $valueWei = bcmul($amount, bcpow('10', '18')); // Convert Ether to Wei
        $valueHex = '0x' . (new \phpseclib\Math\BigInteger($valueWei))->toHex(); // Convert value to hexadecimal

        // Create the EIP-2930 transaction
        $transaction = new EIP1559Transaction([
            'nonce' => $nonceHex,
            'from' => env('ETHEREUM_WATCH_ADDRESS'),
            'to' => $destinationAddress,
            'gas' => $gasLimitHex,
            'value' => $valueHex,
            'chainId' => (int)env('ETHEREUM_CHAIN_ID', 5777),
            'accessList' => [],
            'maxFeePerGas' => '0x' . $maxFeePerGas->toHex(),
            'maxPriorityFeePerGas' => '0x' . $maxPriorityFeePerGas->toHex(),
            'data' => ''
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
