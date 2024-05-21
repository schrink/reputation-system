<?php

namespace App\Jobs;

use App\Models\FaucetRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

class ProcessFaucetRequest implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $faucetRequest;

    public function __construct(FaucetRequest $faucetRequest)
    {
        $this->faucetRequest = $faucetRequest;
    }

    public function handle()
    {
        $keysDir = base_path('keys');
        $address = $this->faucetRequest->address;
        $amount = $this->faucetRequest->amount;

        $paymentAddrPath = "$keysDir/payment.addr";
        $paymentAddress = trim(file_get_contents($paymentAddrPath));

        // Fetch UTXOs
        $checkUtxosCommand = "docker exec -it prime3-testnet-tools-v3-apex-relay-1 cardano-cli query utxo --address $paymentAddress --testnet-magic 1133 --socket-path /ipc/node.socket";
        $process = new Process(explode(' ', $checkUtxosCommand));
        $process->run();

        if (!$process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }

        // Parse the UTXO and select a suitable one
        $output = $process->getOutput();
        $lines = explode("\n", trim($output));
        $txIn = null;
        $txInAmount = 0;
        foreach ($lines as $line) {
            if (strpos($line, '100000000 lovelace') !== false) {
                $parts = preg_split('/\s+/', $line);
                $txIn = $parts[0] . "#" . $parts[1];
                $txInAmount = (int)$parts[2];
                break;
            }
        }

        if ($txIn) {
            // Calculate fee
            $changeAddress = trim(file_get_contents('payment.addr'));
            $txOutAmount = $amount;

            $buildRawCommand = "docker exec -it prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction build-raw --tx-in $txIn --tx-out $address+$txOutAmount --tx-out $changeAddress+0 --fee 0 --out-file tx.draft";
            $buildProcess = new Process(explode(' ', $buildRawCommand));
            $buildProcess->run();

            if (!$buildProcess->isSuccessful()) {
                throw new ProcessFailedException($buildProcess);
            }

            $protocolParamsCommand = "docker exec -it prime3-testnet-tools-v3-apex-relay-1 cardano-cli query protocol-parameters --testnet-magic 1133 --out-file protocol.json";
            $protocolProcess = new Process(explode(' ', $protocolParamsCommand));
            $protocolProcess->run();

            if (!$protocolProcess->isSuccessful()) {
                throw new ProcessFailedException($protocolProcess);
            }

            $calculateFeeCommand = "docker exec -it prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction calculate-min-fee --tx-body-file tx.draft --tx-in-count 1 --tx-out-count 2 --witness-count 1 --testnet-magic 1133 --protocol-params-file protocol.json";
            $feeProcess = new Process(explode(' ', $calculateFeeCommand));
            $feeProcess->run();

            if (!$feeProcess->isSuccessful()) {
                throw new ProcessFailedException($feeProcess);
            }

            $feeOutput = $feeProcess->getOutput();
            $feeParts = preg_split('/\s+/', trim($feeOutput));
            $fee = (int)$feeParts[0];

            $remainingAmount = $txInAmount - $txOutAmount - $fee;

            // Build the final transaction
            $buildRawCommand = "docker exec -it prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction build-raw --tx-in $txIn --tx-out $address+$txOutAmount --tx-out $changeAddress+$remainingAmount --fee $fee --out-file tx.raw";
            $buildProcess = new Process(explode(' ', $buildRawCommand));
            $buildProcess->run();

            if (!$buildProcess->isSuccessful()) {
                throw new ProcessFailedException($buildProcess);
            }

            $signCommand = "docker exec -it prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction sign --signing-key-file payment.skey --testnet-magic 1133 --tx-body-file tx.raw --out-file tx.signed";
            $signProcess = new Process(explode(' ', $signCommand));
            $signProcess->run();

            if (!$signProcess->isSuccessful()) {
                throw new ProcessFailedException($signProcess);
            }

            $submitCommand = "docker exec -it prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction submit --tx-file tx.signed --testnet-magic 1133 --socket-path /ipc/node.socket";
            $submitProcess = new Process(explode(' ', $submitCommand));
            $submitProcess->run();

            if (!$submitProcess->isSuccessful()) {
                throw new ProcessFailedException($submitProcess);
            }
        }
    }
}
