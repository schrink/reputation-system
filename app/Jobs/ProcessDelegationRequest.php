<?php
namespace App\Jobs;

use App\Models\DelegationRequest;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

class ProcessDelegationRequest implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $delegationRequest;

    public function __construct(DelegationRequest $delegationRequest)
    {
        $this->delegationRequest = $delegationRequest;
    }

    public function handle()
    {
        $poolId = $this->delegationRequest->pool_id;

        // Fetch UTXOs
        $checkUtxosCommand = "docker exec -it prime3-testnet-tools-v3-apex-relay-1 cardano-cli query utxo --address $(cat payment.addr) --testnet-magic 1133 --socket-path /ipc/node.socket";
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
            if (strpos($line, 'lovelace') !== false) {
                $parts = preg_split('/\s+/', $line);
                $txIn = $parts[0] . "#" . $parts[1];
                $txInAmount = (int)$parts[2];
                break;
            }
        }

        if ($txIn) {
            // Create delegation certificate
            $delegateCommand = "docker exec -it prime3-testnet-tools-v3-apex-relay-1 cardano-cli stake-address delegation-certificate --stake-verification-key-file stake.vkey --stake-pool-id $poolId --out-file delegate.cert";
            $delegateProcess = new Process(explode(' ', $delegateCommand));
            $delegateProcess->run();

            if (!$delegateProcess->isSuccessful()) {
                throw new ProcessFailedException($delegateProcess);
            }

            // Calculate fee
            $changeAddress = trim(file_get_contents('payment.addr'));

            $buildRawCommand = "docker exec -it prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction build-raw --tx-in $txIn --tx-out $changeAddress+0 --fee 0 --certificate-file delegate.cert --out-file tx.draft --testnet-magic 1133 --socket-path /ipc/node.socket";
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

            $calculateFeeCommand = "docker exec -it prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction calculate-min-fee --tx-body-file tx.draft --tx-in-count 1 --tx-out-count 1 --witness-count 2 --testnet-magic 1133 --protocol-params-file protocol.json";
            $feeProcess = new Process(explode(' ', $calculateFeeCommand));
            $feeProcess->run();

            if (!$feeProcess->isSuccessful()) {
                throw new ProcessFailedException($feeProcess);
            }

            $feeOutput = $feeProcess->getOutput();
            $feeParts = preg_split('/\s+/', trim($feeOutput));
            $fee = (int)$feeParts[0];

            $remainingAmount = $txInAmount - $fee;

            // Build the final transaction
            $buildRawCommand = "docker exec -it prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction build-raw --tx-in $txIn --tx-out $changeAddress+$remainingAmount --fee $fee --certificate-file delegate.cert --out-file tx.raw --testnet-magic 1133 --socket-path /ipc/node.socket";
            $buildProcess = new Process(explode(' ', $buildRawCommand));
            $buildProcess->run();

            if (!$buildProcess->isSuccessful()) {
                throw new ProcessFailedException($buildProcess);
            }

            $signCommand = "docker exec -it prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction sign --signing-key-file payment.skey --signing-key-file stake.skey --testnet-magic 1133 --tx-body-file tx.raw --out-file tx.signed";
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
