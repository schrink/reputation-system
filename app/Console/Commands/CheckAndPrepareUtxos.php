<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

class CheckAndPrepareUtxos extends Command
{
    protected $signature = 'utxos:check-and-prepare';
    protected $description = 'Check if there are less than 20 prepared UTXOs of 100 ADA and create 100 more if needed';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        // Fetch UTXOs
        $checkUtxosCommand = "docker exec -it prime3-testnet-tools-v3-apex-relay-1 cardano-cli query utxo --address $(cat payment.addr) --testnet-magic 1133 --socket-path /ipc/node.socket";
        $process = new Process(explode(' ', $checkUtxosCommand));
        $process->run();

        if (!$process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }

        // Parse the UTXO count and select a suitable UTXO
        $output = $process->getOutput();
        $lines = explode("\n", trim($output));
        $utxoCount = 0;
        $txIn = null;
        $txInAmount = 0;
        foreach ($lines as $line) {
            if (strpos($line, 'lovelace + 100000000') !== false) {
                $utxoCount++;
            }
            if (!$txIn && strpos($line, 'lovelace') !== false) {
                $parts = preg_split('/\s+/', $line);
                $txIn = $parts[0] . "#" . $parts[1];
                $txInAmount = (int)$parts[2];
            }
        }

        if ($utxoCount < 20 && $txIn) {
            // Calculate fee
            $txOutAmount = 100000000; // 100 ADA in Lovelace
            $changeAddress = trim(file_get_contents('payment.addr'));

            $buildRawCommand = "docker exec -it prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction build-raw --tx-in $txIn --tx-out $changeAddress+100000000 --fee 0 --out-file tx.draft --testnet-magic 1133 --socket-path /ipc/node.socket";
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

            $calculateFeeCommand = "docker exec -it prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction calculate-min-fee --tx-body-file tx.draft --tx-in-count 1 --tx-out-count 1 --witness-count 1 --testnet-magic 1133 --protocol-params-file protocol.json";
            $feeProcess = new Process(explode(' ', $calculateFeeCommand));
            $feeProcess->run();

            if (!$feeProcess->isSuccessful()) {
                throw new ProcessFailedException($feeProcess);
            }

            $feeOutput = $feeProcess->getOutput();
            $feeParts = preg_split('/\s+/', trim($feeOutput));
            $fee = (int)$feeParts[0];

            // Create 100 new UTXOs of 100 ADA each
            for ($i = 0; $i < 100; $i++) {
                $remainingAmount = $txInAmount - $txOutAmount - $fee;

                $buildRawCommand = "docker exec -it prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction build-raw --tx-in $txIn --tx-out $changeAddress+100000000 --tx-out $changeAddress+$remainingAmount --fee $fee --out-file tx$i.raw --testnet-magic 1133 --socket-path /ipc/node.socket";
                $buildProcess = new Process(explode(' ', $buildRawCommand));
                $buildProcess->run();

                if (!$buildProcess->isSuccessful()) {
                    throw new ProcessFailedException($buildProcess);
                }

                $signCommand = "docker exec -it prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction sign --signing-key-file payment.skey --testnet-magic 1133 --tx-body-file tx$i.raw --out-file tx$i.signed";
                $signProcess = new Process(explode(' ', $signCommand));
                $signProcess->run();

                if (!$signProcess->isSuccessful()) {
                    throw new ProcessFailedException($signProcess);
                }

                $submitCommand = "docker exec -it prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction submit --tx-file tx$i.signed --testnet-magic 1133 --socket-path /ipc/node.socket";
                $submitProcess = new Process(explode(' ', $submitCommand));
                $submitProcess->run();

                if (!$submitProcess->isSuccessful()) {
                    throw new ProcessFailedException($submitProcess);
                }
            }
            $this->info('Created 100 new UTXOs of 100 ADA each.');
        } else {
            $this->info('Sufficient UTXOs available.');
        }
    }
}
