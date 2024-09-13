<?php

namespace App\Jobs;

use App\Models\BridgeTransaction;
use Carbon\Carbon;
use Exception;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Symfony\Component\Process\Exception\ProcessFailedException;
use Symfony\Component\Process\Process;

class SendNexusBridgeTransaction implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $txHash;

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
        $transaction = BridgeTransaction::where('source_tx_hash', $this->txHash)->first();

        if (!$transaction) {
            Log::error('Transaction not found in database', ['txHash' => $this->txHash]);
            return;
        }

        $transaction->update([
            'status' => 'SubmittedToBridge'
        ]);

        $destinationAddress = $transaction->receiver_addresses;
        $amount = $transaction->amount; // Assumes the amount is in Ether

        Log::info('Starting SendNexusBridgeTransaction job', [
            'txHash' => $this->txHash,
            'destinationAddress' => $destinationAddress,
            'amount' => $amount
        ]);

        // Run the Node.js script
        $process = new Process(['node', base_path('ethereum-sender/sendTransaction.js'), $destinationAddress, $amount]);
        $process->setTimeout(300); // Set a timeout if needed

        try {
            $process->mustRun();
            Log::info('Transaction sent successfully', ['output' => $process->getOutput()]);
            // Get the output from the process
            
            $output = $process->getOutput();

            // Use regex to capture the transaction hash from the specific log message
            if (preg_match('/Transaction mined:\s*(\w+)/', $output, $matches)) {
                $txHash = $matches[1];  // The transaction hash will be in the second capture group
                echo 'Nexus Transaction Hash: ' . $txHash;
                $transaction->update([
                    'status' => 'ExecutedOnDestination',
                    'finished_at' => now(),
                    'destinationTxHash'=>$txHash
                ]);
                
            } else {
                echo 'Unable to fetch Nexus Transaction Hash';
                $transaction->update([
                    'status' => 'ExecutedOnDestination',
                    'finished_at' => now()
                ]);
            }
            
        } catch (ProcessFailedException $exception) {
            Log::error('Failed to send transaction', ['error' => $exception->getMessage()]);
            $transaction->update([
                'status' => 'Failed'
            ]);
        }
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
