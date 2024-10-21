<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Symfony\Component\Process\Process;
use Symfony\Component\Process\Exception\ProcessFailedException;

class CheckAndPrepareUtxos extends Command
{
    protected $signature = 'utxos:check-and-prepare';
    protected $description = 'Check if there are less than 50 prepared UTxOs of 100 ADA and create more if needed';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        $hostKeysDir = base_path('keys'); // Host path
        $containerKeysDir = '/keys'; // Container path (ensure this is correct)
        $paymentAddrPath = "$hostKeysDir/payment.addr";
        $paymentSkeyPath = "$hostKeysDir/payment.skey";
        $address = trim(file_get_contents($paymentAddrPath));

        // Fetch UTxOs
        $this->info('Fetching UTxOs...');
        $checkUtxosCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli query utxo --address $address --testnet-magic 3311 --socket-path /ipc/node.socket";
        $process = Process::fromShellCommandline($checkUtxosCommand);
        $process->run();

        if (!$process->isSuccessful()) {
            $this->error('Failed to fetch UTxOs.');
            throw new ProcessFailedException($process);
        }

        $this->info('UTxOs fetched successfully.');

        // Parse the UTxO count and select the largest UTxO for splitting
        $output = $process->getOutput();
        $lines = explode("\n", trim($output));
        $utxoCount = 0;
        $feeUtxoCount = 0;
        $utxos = [];
        $largestUtxo = null;
        $largestUtxoAmount = 0;
        foreach ($lines as $line) {
            if (strpos($line, '100000000 lovelace') !== false) {
                $utxoCount++;
            }
            if (strpos($line, '2000000 lovelace') !== false) {
                $feeUtxoCount++;
            }
            if (strpos($line, 'lovelace') !== false && strpos($line, 'TxHash') === false) {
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

        $this->info("Number of 100 ADA UTxOs: $utxoCount");
        $this->info("Number of Fee UTxOs (2 ADA): $feeUtxoCount");
        $this->info("Selected UTxO for splitting: $largestUtxo with amount: $largestUtxoAmount");

        // Calculate the number of UTxOs needed, ensuring they are not negative
        $feeUtxosNeeded = max(0, 100 - $feeUtxoCount);
        $utxosNeeded = max(0, 100 - $utxoCount);

        $totalOutputs = $feeUtxosNeeded + $utxosNeeded;

        if ($totalOutputs == 0) {
            $this->info('No new UTxOs needed.');
            return;
        }

        if ($largestUtxo) {
            $this->info('Creating new UTxOs...');
            $outputs = "";

            // Create Fee UTxOs (2 ADA)
            $feeUtxoAmount = 2000000; // 2 ADA in Lovelace
            for ($i = 0; $i < $feeUtxosNeeded; $i++) {
                $outputs .= " --tx-out $address+$feeUtxoAmount";
            }

            // Create 100 ADA UTxOs
            $utxoAmount = 100000000; // 100 ADA in Lovelace
            for ($i = 0; $i < $utxosNeeded; $i++) {
                $outputs .= " --tx-out $address+$utxoAmount";
            }

            $uniqueId = uniqid();

            // Build the draft transaction with fee = 0
            $this->info("Building raw transaction with $totalOutputs outputs...");
            $draftTxPath = "$containerKeysDir/tx_$uniqueId.draft";
            $buildRawCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction build-raw --tx-in $largestUtxo $outputs --fee 0 --out-file $draftTxPath";
            $buildProcess = Process::fromShellCommandline($buildRawCommand);
            $buildProcess->run();

            if (!$buildProcess->isSuccessful()) {
                $this->error("Failed to build raw transaction.");
                $this->error($buildProcess->getErrorOutput()); // Log the error output
                throw new ProcessFailedException($buildProcess);
            }

            $this->info("Raw transaction built successfully.");

            // Fetch protocol parameters
            $this->info('Querying protocol parameters...');
            $protocolParamsPath = "$containerKeysDir/protocol_$uniqueId.json";
            $protocolParamsCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli query protocol-parameters --testnet-magic 3311 --out-file $protocolParamsPath --socket-path /ipc/node.socket";
            $protocolProcess = Process::fromShellCommandline($protocolParamsCommand);
            $protocolProcess->run();

            if (!$protocolProcess->isSuccessful()) {
                $this->error('Failed to fetch protocol parameters.');
                throw new ProcessFailedException($protocolProcess);
            }

            $this->info('Protocol parameters fetched successfully.');

            // Calculate fee
            $this->info("Calculating minimum fee for transaction...");
            $calculateFeeCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction calculate-min-fee --tx-body-file $draftTxPath --tx-in-count 1 --tx-out-count $totalOutputs --witness-count 1 --testnet-magic 3311 --protocol-params-file $protocolParamsPath";
            $feeProcess = Process::fromShellCommandline($calculateFeeCommand);
            $feeProcess->run();

            if (!$feeProcess->isSuccessful()) {
                $this->error("Failed to calculate minimum fee.");
                throw new ProcessFailedException($feeProcess);
            }

            $feeOutput = $feeProcess->getOutput();
            $feeParts = preg_split('/\s+/', trim($feeOutput));
            $fee = (int)$feeParts[0];

            $this->info("Minimum fee: $fee");

            $totalOutputAmount = ($feeUtxoAmount * $feeUtxosNeeded) + ($utxoAmount * $utxosNeeded);
            $remainingAmount = $largestUtxoAmount - $totalOutputAmount - $fee;

            // Ensure remaining amount is non-negative
            if ($remainingAmount < 0) {
                $this->error("Insufficient funds to cover fee and outputs.");
                return;
            }

            // Rebuild the transaction with the correct fee and outputs
            // Include the change output if there's any remaining amount
            $outputsFinal = $outputs;
            if ($remainingAmount > 0) {
                $outputsFinal .= " --tx-out $address+$remainingAmount";
                $totalOutputs += 1;
            }

            $this->info("Building final transaction...");
            $finalTxPath = "$containerKeysDir/tx_$uniqueId.raw";
            $buildRawCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction build-raw --tx-in $largestUtxo $outputsFinal --fee $fee --out-file $finalTxPath";
            $buildProcess = Process::fromShellCommandline($buildRawCommand);
            $buildProcess->run();

            if (!$buildProcess->isSuccessful()) {
                $this->error("Failed to build final transaction.");
                $this->error($buildProcess->getErrorOutput()); // Log the error output
                throw new ProcessFailedException($buildProcess);
            }

            $this->info("Final transaction built successfully.");

            // Sign transaction
            $this->info("Signing transaction...");
            $signedTxPath = "$containerKeysDir/tx_$uniqueId.signed";
            $signCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction sign --signing-key-file $containerKeysDir/payment.skey --testnet-magic 3311 --tx-body-file $finalTxPath --out-file $signedTxPath";
            $signProcess = Process::fromShellCommandline($signCommand);
            $signProcess->run();

            if (!$signProcess->isSuccessful()) {
                $this->error("Failed to sign transaction.");
                throw new ProcessFailedException($signProcess);
            }

            $this->info("Transaction signed successfully.");

            // Submit transaction
            $this->info("Submitting transaction...");
            $submitCommand = "docker exec -i prime-public-testnet-tools-v4-apex-relay-1 cardano-cli transaction submit --tx-file $signedTxPath --testnet-magic 3311 --socket-path /ipc/node.socket";
            $submitProcess = Process::fromShellCommandline($submitCommand);
            $submitProcess->run();

            if (!$submitProcess->isSuccessful()) {
                $this->error("Failed to submit transaction.");
                $this->error($submitProcess->getErrorOutput()); // Log the error output
                throw new ProcessFailedException($submitProcess);
            }

            $this->info("Transaction submitted successfully.");
            $this->info('Created new UTxOs.');

            // Clean up temporary files
            @unlink("$hostKeysDir/tx_$uniqueId.draft");
            @unlink("$hostKeysDir/tx_$uniqueId.raw");
            @unlink("$hostKeysDir/tx_$uniqueId.signed");
            @unlink("$hostKeysDir/protocol_$uniqueId.json");
        } else {
            $this->info('No suitable UTxO found for splitting.');
        }
    }
}
