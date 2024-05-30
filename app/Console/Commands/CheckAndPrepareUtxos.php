<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

class CheckAndPrepareUtxos extends Command
{
    protected $signature = 'utxos:check-and-prepare';
    protected $description = 'Check if there are less than 50 prepared UTXOs of 100 ADA and create more if needed';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        $keysDir = base_path('keys');
        $paymentAddrPath = "$keysDir/payment.addr";
        $paymentSkeyPath = "$keysDir/payment.skey";
        $address = trim(file_get_contents($paymentAddrPath));

        // Fetch UTXOs
        $this->info('Fetching UTXOs...');
        $checkUtxosCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli query utxo --address $address --testnet-magic 3311 --socket-path /ipc/node.socket";
        $process = Process::fromShellCommandline($checkUtxosCommand);
        $process->run();

        if (!$process->isSuccessful()) {
            $this->error('Failed to fetch UTXOs.');
            throw new ProcessFailedException($process);
        }

        $this->info('UTXOs fetched successfully.');
        $this->info('Output: ' . $process->getOutput());

        // Parse the UTXO count and select the largest UTXO for splitting
        $output = $process->getOutput();
        $lines = explode("\n", trim($output));
        $utxoCount = 0;
        $utxos = [];
        $largestUtxo = null;
        $largestUtxoAmount = 0;
        foreach ($lines as $line) {
            if (strpos($line, '100000000 lovelace') !== false) {
                $utxoCount++;
            }
            if (strpos($line, 'lovelace') !== false) {
                $parts = preg_split('/\s+/', $line);
                $txIn = $parts[0] . "#" . $parts[1];
                $amount = (int)$parts[2];
                $utxos[] = [
                    'txIn' => $txIn,
                    'amount' => $amount
                ];
                if ($amount > $largestUtxoAmount) {
                    $largestUtxo = $txIn;
                    $largestUtxoAmount = $amount;
                }
            }
        }

        $this->info("Number of 100 ADA UTXOs: $utxoCount");
        $this->info("Selected UTXO for splitting: $largestUtxo with amount: $largestUtxoAmount");

        if ($utxoCount < 50 && $largestUtxo) {
            $this->info('Less than 50 UTXOs available, creating new UTXOs...');
            $txOutAmount = 100000000; // 100 ADA in Lovelace
            $maxOutputsPerTx = 50;
            $numOutputsNeeded = 50;
            $numTxs = ceil($numOutputsNeeded / $maxOutputsPerTx);

            for ($txIndex = 0; $txIndex < $numTxs; $txIndex++) {
                $outputs = "";
                $outputsCount = min($maxOutputsPerTx, $numOutputsNeeded - $txIndex * $maxOutputsPerTx);

                for ($i = 0; $i < $outputsCount; $i++) {
                    $outputs .= " --tx-out $address+100000000";
                }

                $this->info("Building raw transaction $txIndex with $outputsCount outputs...");
                $buildRawCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction build-raw --tx-in $largestUtxo $outputs --fee 0 --out-file tx$txIndex.draft";
                $buildProcess = Process::fromShellCommandline($buildRawCommand);
                $buildProcess->run();

                if (!$buildProcess->isSuccessful()) {
                    $this->error("Failed to build raw transaction $txIndex.");
                    throw new ProcessFailedException($buildProcess);
                }

                $this->info("Raw transaction $txIndex built successfully.");

                $this->info('Querying protocol parameters...');
                $protocolParamsCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli query protocol-parameters --testnet-magic 3311 --out-file protocol.json --socket-path /ipc/node.socket";
                $protocolProcess = Process::fromShellCommandline($protocolParamsCommand);
                $protocolProcess->run();

                if (!$protocolProcess->isSuccessful()) {
                    $this->error('Failed to fetch protocol parameters.');
                    throw new ProcessFailedException($protocolProcess);
                }

                $this->info('Protocol parameters fetched successfully.');

                $this->info("Calculating minimum fee for transaction $txIndex...");
                $calculateFeeCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction calculate-min-fee --tx-body-file tx$txIndex.draft --tx-in-count 1 --tx-out-count $outputsCount --witness-count 1 --testnet-magic 3311 --protocol-params-file protocol.json";
                $feeProcess = Process::fromShellCommandline($calculateFeeCommand);
                $feeProcess->run();

                if (!$feeProcess->isSuccessful()) {
                    $this->error("Failed to calculate minimum fee for transaction $txIndex.");
                    throw new ProcessFailedException($feeProcess);
                }

                $feeOutput = $feeProcess->getOutput();
                $feeParts = preg_split('/\s+/', trim($feeOutput));
                $fee = (int)$feeParts[0];

                $this->info("Minimum fee for transaction $txIndex: $fee");

                $remainingAmount = $largestUtxoAmount - ($txOutAmount * $outputsCount) - $fee;

                // Ensure remaining amount is non-negative
                if ($remainingAmount < 0) {
                    $this->error("Insufficient funds to cover fee and outputs.");
                    return;
                }

                $this->info("Building final transaction $txIndex...");
                $buildRawCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction build-raw --tx-in $largestUtxo $outputs --tx-out $address+$remainingAmount --fee $fee --out-file tx$txIndex.raw";
                $buildProcess = Process::fromShellCommandline($buildRawCommand);
                $buildProcess->run();

                if (!$buildProcess->isSuccessful()) {
                    $this->error("Failed to build final transaction $txIndex.");
                    throw new ProcessFailedException($buildProcess);
                }

                $this->info("Final transaction $txIndex built successfully.");

                $this->info("Signing transaction $txIndex...");
                $signCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction sign --signing-key-file /keys/payment.skey --testnet-magic 3311 --tx-body-file tx$txIndex.raw --out-file tx$txIndex.signed";
                $signProcess = Process::fromShellCommandline($signCommand);
                $signProcess->run();

                if (!$signProcess->isSuccessful()) {
                    $this->error("Failed to sign transaction $txIndex.");
                    throw new ProcessFailedException($signProcess);
                }

                $this->info("Transaction $txIndex signed successfully.");

                $this->info("Submitting transaction $txIndex...");
                $submitCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction submit --tx-file tx$txIndex.signed --testnet-magic 3311 --socket-path /ipc/node.socket";
                $submitProcess = Process::fromShellCommandline($submitCommand);
                $submitProcess->run();

                if (!$submitProcess->isSuccessful()) {
                    $this->error("Failed to submit transaction $txIndex.");
                    throw new ProcessFailedException($submitProcess);
                }

                $this->info("Transaction $txIndex submitted successfully.");

                // Update the largestUtxo to the new UTXO created from this transaction
                $largestUtxo = $this->getLargestUtxoFromTransaction($address);
                $largestUtxoAmount = $this->getLargestUtxoAmountFromTransaction($address);
            }
            $this->info('Created new UTXOs of 100 ADA each.');
        } else {
            $this->info('Sufficient UTXOs available.');
        }
    }

    private function getLargestUtxoFromTransaction($address)
    {
        $checkUtxosCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli query utxo --address $address --testnet-magic 3311 --socket-path /ipc/node.socket";
        $process = Process::fromShellCommandline($checkUtxosCommand);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }

        $output = $process->getOutput();
        $lines = explode("\n", trim($output));
        $largestUtxo = null;
        $largestUtxoAmount = 0;
        foreach ($lines as $line) {
            if (strpos($line, 'lovelace') !== false) {
                $parts = preg_split('/\s+/', $line);
                $txIn = $parts[0] . "#" . $parts[1];
                $amount = (int)$parts[2];
                if ($amount > $largestUtxoAmount) {
                    $largestUtxo = $txIn;
                    $largestUtxoAmount = $amount;
                }
            }
        }

        return $largestUtxo;
    }

    private function getLargestUtxoAmountFromTransaction($address)
    {
        $checkUtxosCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli query utxo --address $address --testnet-magic 3311 --socket-path /ipc/node.socket";
        $process = Process::fromShellCommandline($checkUtxosCommand);
        $process->run();

        if (!$process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }

        $output = $process->getOutput();
        $lines = explode("\n", trim($output));
        $largestUtxoAmount = 0;
        foreach ($lines as $line) {
            if (strpos($line, 'lovelace') !== false) {
                $parts = preg_split('/\s+/', $line);
                $amount = (int)$parts[2];
                if ($amount > $largestUtxoAmount) {
                    $largestUtxoAmount = $amount;
                }
            }
        }

        return $largestUtxoAmount;
    }
}
