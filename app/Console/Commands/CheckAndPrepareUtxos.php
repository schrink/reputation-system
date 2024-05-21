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
        $paymentAddrPath = base_path('keys/payment.addr');
        $paymentSkeyPath = base_path('keys/payment.skey');
        $address = trim(file_get_contents($paymentAddrPath));

        // Fetch UTXOs
        $checkUtxosCommand = "docker exec -i prime3-testnet-tools-v3-apex-relay-1 cardano-cli query utxo --address $address --testnet-magic 1133 --socket-path /ipc/node.socket";
        $process = Process::fromShellCommandline($checkUtxosCommand);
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
            if (strpos($line, 'lovelace') !== false) {
                $parts = preg_split('/\s+/', $line);
                $txIn = $parts[0] . "#" . $parts[1];
                $txInAmount = (int)$parts[2];
                break;
            }
        }

        if ($utxoCount < 20 && $txIn) {
            // Calculate fee
            $txOutAmount = 100000000; // 100 ADA in Lovelace

            $outputs = "";
            for ($i = 0; $i < 100; $i++) {
                $outputs .= " --tx-out $address+100000000";
            }

            $buildRawCommand = "docker exec -i prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction build-raw --tx-in $txIn $outputs --fee 0 --out-file tx.draft --testnet-magic 1133 --socket-path /ipc/node.socket";
            $buildProcess = Process::fromShellCommandline($buildRawCommand);
            $buildProcess->run();

            if (!$buildProcess->isSuccessful()) {
                throw new ProcessFailedException($buildProcess);
            }

            $protocolParamsCommand = "docker exec -i prime3-testnet-tools-v3-apex-relay-1 cardano-cli query protocol-parameters --testnet-magic 1133 --out-file protocol.json --socket-path /ipc/node.socket";
            $protocolProcess = Process::fromShellCommandline($protocolParamsCommand);
            $protocolProcess->run();

            if (!$protocolProcess->isSuccessful()) {
                throw new ProcessFailedException($protocolProcess);
            }

            $calculateFeeCommand = "docker exec -i prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction calculate-min-fee --tx-body-file tx.draft --tx-in-count 1 --tx-out-count 100 --witness-count 1 --testnet-magic 1133 --protocol-params-file protocol.json";
            $feeProcess = Process::fromShellCommandline($calculateFeeCommand);
            $feeProcess->run();

            if (!$feeProcess->isSuccessful()) {
                throw new ProcessFailedException($feeProcess);
            }

            $feeOutput = $feeProcess->getOutput();
            $feeParts = preg_split('/\s+/', trim($feeOutput));
            $fee = (int)$feeParts[0];

            $remainingAmount = $txInAmount - ($txOutAmount * 100) - $fee;

            $finalOutputs = "$outputs --tx-out $address+$remainingAmount";

            $buildRawCommand = "docker exec -i prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction build-raw --tx-in $txIn $finalOutputs --fee $fee --out-file tx.raw --testnet-magic 1133 --socket-path /ipc/node.socket";
            $buildProcess = Process::fromShellCommandline($buildRawCommand);
            $buildProcess->run();

            if (!$buildProcess->isSuccessful()) {
                throw new ProcessFailedException($buildProcess);
            }

            $signCommand = "docker exec -i prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction sign --signing-key-file $paymentSkeyPath --testnet-magic 1133 --tx-body-file tx.raw --out-file tx.signed";
            $signProcess = Process::fromShellCommandline($signCommand);
            $signProcess->run();

            if (!$signProcess->isSuccessful()) {
                throw new ProcessFailedException($signProcess);
            }

            $submitCommand = "docker exec -i prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction submit --tx-file tx.signed --testnet-magic 1133 --socket-path /ipc/node.socket";
            $submitProcess = Process::fromShellCommandline($submitCommand);
            $submitProcess->run();

            if (!$submitProcess->isSuccessful()) {
                throw new ProcessFailedException($submitProcess);
            }

            $this->info('Created 100 new UTXOs of 100 ADA each.');
        } else {
            $this->info('Sufficient UTXOs available.');
        }
    }
}

