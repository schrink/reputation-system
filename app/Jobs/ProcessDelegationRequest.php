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
use Illuminate\Support\Facades\Log;
use Exception;

class ProcessDelegationRequest implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    protected $delegationRequest;
    protected $keysDir = '/keys';
    protected $maxRetries = 60; // Max retries for checking transaction status
    protected $retryInterval = 10; // Interval in seconds between retries

    public function __construct(DelegationRequest $delegationRequest)
    {
        $this->delegationRequest = $delegationRequest;
    }

    public function handle()
    {
        $uniqueId = uniqid();

        $paymentSkeyPath = "{$this->keysDir}/payment.skey";
        $stakeSkeyPath = "{$this->keysDir}/stake_{$uniqueId}.skey";
        $stakeVkeyPath = "{$this->keysDir}/stake_{$uniqueId}.vkey";
        $paymentAddress = trim(file_get_contents(base_path('keys/payment.addr')));

        $poolId = $this->delegationRequest->pool_id;
        $amountToDelegate = $this->delegationRequest->amount;

        Log::info('Starting ProcessDelegationRequest job', [
            'poolId' => $poolId,
            'amount' => $amountToDelegate,
            'paymentAddress' => $paymentAddress
        ]);

        // Step 1: Create new payment address with payment and stake keys
        $newPaymentAddrPath = "{$this->keysDir}/new_payment_$uniqueId.addr";
        $newPaymentVkeyPath = "{$this->keysDir}/new_payment_$uniqueId.vkey";
        $newPaymentSkeyPath = "{$this->keysDir}/new_payment_$uniqueId.skey";

        $this->runCommand("docker exec -i prime3-testnet-tools-v3-apex-relay-1 cardano-cli address key-gen --verification-key-file $newPaymentVkeyPath --signing-key-file $newPaymentSkeyPath");
        $this->runCommand("docker exec -i prime3-testnet-tools-v3-apex-relay-1 cardano-cli stake-address key-gen --verification-key-file $stakeVkeyPath --signing-key-file $stakeSkeyPath");
        $this->runCommand("docker exec -i prime3-testnet-tools-v3-apex-relay-1 cardano-cli address build --payment-verification-key-file $newPaymentVkeyPath --stake-verification-key-file $stakeVkeyPath --out-file $newPaymentAddrPath --testnet-magic 1133");

        $newPaymentAddress = shell_exec("docker exec -i prime3-testnet-tools-v3-apex-relay-1 sh -c 'cat $newPaymentAddrPath'");

        Log::info('Created new payment address', ['newPaymentAddress' => $newPaymentAddress]);

        // Step 2: Transfer exact amount from original address to new payment address
        $this->transferAmount($paymentAddress, $newPaymentAddress, $amountToDelegate, $uniqueId);

        // Register the stake address and wait for confirmation
        $this->registerStakeAddress($newPaymentAddress, $stakeVkeyPath, $newPaymentSkeyPath, $uniqueId);
        $this->waitForTransaction($newPaymentAddress, $amountToDelegate, $uniqueId, "{$this->keysDir}/tx_reg_{$uniqueId}.signed");

        // Step 3: Delegate from new payment address to pool
        $this->delegateToPool($newPaymentAddress, $newPaymentSkeyPath, $stakeSkeyPath, $stakeVkeyPath, $poolId, $uniqueId, $amountToDelegate);

        Log::info('Delegation process completed successfully.');
    }

    private function runCommand($command)
    {
        $process = new Process(explode(' ', $command));
        $process->setWorkingDirectory(base_path());
        $process->run();

        if (!$process->isSuccessful()) {
            throw new ProcessFailedException($process);
        }

        return $process->getOutput();
    }

    private function registerStakeAddress($paymentAddress, $stakeVkeyPath, $paymentSkeyPath, $uniqueId)
    {
        $registrationCertPath = "{$this->keysDir}/stake_reg_{$uniqueId}.cert";
        $this->runCommand("docker exec -i prime3-testnet-tools-v3-apex-relay-1 cardano-cli stake-address registration-certificate --stake-verification-key-file $stakeVkeyPath --out-file $registrationCertPath");

        $draftTxPath = "{$this->keysDir}/tx_reg_{$uniqueId}.draft";
        $rawTxPath = "{$this->keysDir}/tx_reg_{$uniqueId}.raw";
        $signedTxPath = "{$this->keysDir}/tx_reg_{$uniqueId}.signed";
        $protocolParamsPath = "{$this->keysDir}/protocol_{$uniqueId}.json";

        // Fetch UTXOs for the payment address
        $utxoOutput = $this->runCommand("docker exec -i prime3-testnet-tools-v3-apex-relay-1 cardano-cli query utxo --address $paymentAddress --testnet-magic 1133 --socket-path /ipc/node.socket");
        Log::info('Fetched UTXOs for stake registration', ['output' => $utxoOutput]);

        // Parse the UTXO and select the largest one
        $lines = explode("\n", trim($utxoOutput));
        $largestUtxo = null;
        $largestUtxoAmount = 0;

        foreach ($lines as $line) {
            if (strpos($line, 'lovelace') !== false) {
                $parts = preg_split('/\s+/', $line);
                $txIn = $parts[0] . "#" . $parts[1];
                $utxoAmount = (int)$parts[2];

                if ($utxoAmount > $largestUtxoAmount) {
                    $largestUtxo = $txIn;
                    $largestUtxoAmount = $utxoAmount;
                }
            }
        }

        Log::info("Selected UTXO for stake registration: $largestUtxo with amount: $largestUtxoAmount");

        if ($largestUtxo) {
            $this->runCommand("docker exec -i prime3-testnet-tools-v3-apex-relay-1 cardano-cli query protocol-parameters --testnet-magic 1133 --out-file $protocolParamsPath --socket-path /ipc/node.socket");

            $this->runCommand("docker exec -i prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction build-raw --tx-in $largestUtxo --tx-out $paymentAddress+0 --fee 0 --certificate-file $registrationCertPath --out-file $draftTxPath");

            $feeOutput = $this->runCommand("docker exec -i prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction calculate-min-fee --tx-body-file $draftTxPath --tx-in-count 1 --tx-out-count 1 --witness-count 1 --testnet-magic 1133 --protocol-params-file $protocolParamsPath");
            $feeParts = preg_split('/\s+/', trim($feeOutput));
            $fee = (int)$feeParts[0];

            $remainingAmount = $largestUtxoAmount - $fee;

            $this->runCommand("docker exec -i prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction build-raw --tx-in $largestUtxo --tx-out $paymentAddress+{$remainingAmount} --fee $fee --certificate-file $registrationCertPath --out-file $rawTxPath");
            $this->runCommand("docker exec -i prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction sign --signing-key-file $paymentSkeyPath --tx-body-file $rawTxPath --out-file $signedTxPath");
            $this->runCommand("docker exec -i prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction submit --tx-file $signedTxPath --testnet-magic 1133 --socket-path /ipc/node.socket");

            Log::info('Stake address registered successfully.');
        } else {
            Log::error('No suitable UTXO found for stake registration');
            throw new Exception('No suitable UTXO found for stake registration');
        }
    }

    private function transferAmount($fromAddress, $toAddress, $amount, $uniqueId)
    {
        // Fetch UTXOs
        $checkUtxosCommand = "docker exec -i prime3-testnet-tools-v3-apex-relay-1 cardano-cli query utxo --address $fromAddress --testnet-magic 1133 --socket-path /ipc/node.socket";
        $output = $this->runCommand($checkUtxosCommand);

        Log::info('Fetched UTXOs', ['output' => $output]);

        // Parse the UTXO and select the largest one
        $lines = explode("\n", trim($output));
        $largestUtxo = null;
        $largestUtxoAmount = 0;

        foreach ($lines as $line) {
            if (strpos($line, 'lovelace') !== false) {
                $parts = preg_split('/\s+/', $line);
                $txIn = $parts[0] . "#" . $parts[1];
                $utxoAmount = (int)$parts[2];

                if ($utxoAmount > $largestUtxoAmount) {
                    $largestUtxo = $txIn;
                    $largestUtxoAmount = $utxoAmount;
                }
            }
        }

        Log::info("Selected UTXO for transfer: $largestUtxo with amount: $largestUtxoAmount");

        if ($largestUtxo && $largestUtxoAmount >= $amount) {
            // Calculate fee
            $draftTxPath = "{$this->keysDir}/tx_$uniqueId.draft";
            $protocolParamsPath = "{$this->keysDir}/protocol_$uniqueId.json";

            $this->runCommand("docker exec -i prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction build-raw --tx-in $largestUtxo --tx-out $toAddress+$amount --tx-out $fromAddress+0 --fee 0 --out-file $draftTxPath");
            $this->runCommand("docker exec -i prime3-testnet-tools-v3-apex-relay-1 cardano-cli query protocol-parameters --testnet-magic 1133 --out-file $protocolParamsPath --socket-path /ipc/node.socket");

            $feeOutput = $this->runCommand("docker exec -i prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction calculate-min-fee --tx-body-file $draftTxPath --tx-in-count 1 --tx-out-count 2 --witness-count 1 --testnet-magic 1133 --protocol-params-file $protocolParamsPath");
            $feeParts = preg_split('/\s+/', trim($feeOutput));
            $fee = (int)$feeParts[0];

            Log::info('Calculated minimum fee', ['fee' => $fee]);

            $remainingAmount = $largestUtxoAmount - $amount - $fee;

            if ($remainingAmount < 0) {
                Log::error('Insufficient funds to cover the transfer and fee', ['remainingAmount' => $remainingAmount]);
                throw new Exception('Insufficient funds to cover the transfer and fee');
            }

            // Build the final transaction
            $rawTxPath = "{$this->keysDir}/tx_$uniqueId.raw";
            $signedTxPath = "{$this->keysDir}/tx_$uniqueId.signed";

            $this->runCommand("docker exec -i prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction build-raw --tx-in $largestUtxo --tx-out $toAddress+$amount --tx-out $fromAddress+$remainingAmount --fee $fee --out-file $rawTxPath");
            $this->runCommand("docker exec -i prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction sign --signing-key-file {$this->keysDir}/payment.skey --tx-body-file $rawTxPath --out-file $signedTxPath");
            $this->runCommand("docker exec -i prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction submit --tx-file $signedTxPath --testnet-magic 1133 --socket-path /ipc/node.socket");

            Log::info('Transfer transaction submitted successfully.');
            $this->waitForTransaction($toAddress, $amount, $uniqueId, "{$this->keysDir}/tx_$uniqueId.signed");

        } else {
            Log::error('No suitable UTXO found for transfer');
            throw new Exception('No suitable UTXO found for transfer');
        }
    }

    private function delegateToPool($paymentAddress, $paymentSkeyPath, $stakeSkeyPath, $stakeVkeyPath, $poolId, $uniqueId, $amountToDelegate)
    {
        $commandsExecuted = [];

        // Create delegation certificate
        $delegateCertPath = "{$this->keysDir}/delegate_$uniqueId.cert";
        $createDelegateCertCmd = "cardano-cli stake-address delegation-certificate --stake-verification-key-file $stakeVkeyPath --stake-pool-id $poolId --out-file $delegateCertPath";
        $this->runCommand("docker exec -i prime3-testnet-tools-v3-apex-relay-1 $createDelegateCertCmd");
        Log::info('Created delegation certificate', ['command' => $createDelegateCertCmd, 'delegateCertPath' => $delegateCertPath]);
        $commandsExecuted[] = $createDelegateCertCmd;

        // Fetch UTXOs for the new payment address
        $checkUtxosCommand = "cardano-cli query utxo --address $paymentAddress --testnet-magic 1133 --socket-path /ipc/node.socket";
        $output = $this->runCommand("docker exec -i prime3-testnet-tools-v3-apex-relay-1 $checkUtxosCommand");
        Log::info('Fetched UTXOs for new payment address', ['command' => $checkUtxosCommand, 'output' => $output]);
        $commandsExecuted[] = $checkUtxosCommand;

        // Parse the UTXO and select the largest one
        $lines = explode("\n", trim($output));
        $selectedUtxo = null;
        $selectedUtxoAmount = 0;

        foreach ($lines as $line) {
            if (strpos($line, 'lovelace') !== false) {
                $parts = preg_split('/\s+/', $line);
                $txIn = $parts[0] . "#" . $parts[1];
                $amount = (int)$parts[2];

                if ($amount > $selectedUtxoAmount) {
                    $selectedUtxo = $txIn;
                    $selectedUtxoAmount = $amount;
                }
            }
        }

        Log::info("Selected UTXO for delegation", ['selectedUtxo' => $selectedUtxo, 'selectedUtxoAmount' => $selectedUtxoAmount]);

        if ($selectedUtxo) {
            // Calculate fee
            $draftTxPath = "{$this->keysDir}/tx_$uniqueId.draft";
            $protocolParamsPath = "{$this->keysDir}/protocol_$uniqueId.json";

            // Build the raw transaction with a zero fee to calculate the minimum fee
            $buildDraftTxCmd = "cardano-cli transaction build-raw --tx-in $selectedUtxo --tx-out $paymentAddress+0 --fee 0 --certificate-file $delegateCertPath --out-file $draftTxPath";
            $this->runCommand("docker exec -i prime3-testnet-tools-v3-apex-relay-1 $buildDraftTxCmd");
            Log::info('Built draft transaction', ['command' => $buildDraftTxCmd]);
            $commandsExecuted[] = $buildDraftTxCmd;

            $queryProtocolParamsCmd = "cardano-cli query protocol-parameters --testnet-magic 1133 --out-file $protocolParamsPath --socket-path /ipc/node.socket";
            $this->runCommand("docker exec -i prime3-testnet-tools-v3-apex-relay-1 $queryProtocolParamsCmd");
            Log::info('Queried protocol parameters', ['command' => $queryProtocolParamsCmd]);
            $commandsExecuted[] = $queryProtocolParamsCmd;

            $calculateFeeCmd = "cardano-cli transaction calculate-min-fee --tx-body-file $draftTxPath --tx-in-count 1 --tx-out-count 1 --witness-count 2 --testnet-magic 1133 --protocol-params-file $protocolParamsPath";
            $feeOutput = $this->runCommand("docker exec -i prime3-testnet-tools-v3-apex-relay-1 $calculateFeeCmd");
            $feeParts = preg_split('/\s+/', trim($feeOutput));
            $fee = (int)$feeParts[0];
            Log::info('Calculated minimum fee', ['command' => $calculateFeeCmd, 'fee' => $fee]);
            $commandsExecuted[] = $calculateFeeCmd;

            $remainingAmount = $selectedUtxoAmount - $fee;

            if ($remainingAmount < 0) {
                Log::error('Insufficient funds to cover the delegation and fee', ['remainingAmount' => $remainingAmount]);
                throw new Exception('Insufficient funds to cover the delegation and fee');
            }

            // Initialize paths for raw and signed transactions
            $rawTxPath = "{$this->keysDir}/tx_$uniqueId.raw";
            $signedTxPath = "{$this->keysDir}/tx_$uniqueId.signed";

            // Log the input, output, and fee details for debugging
            Log::info('Transaction details', [
                'selectedUtxoAmount' => $selectedUtxoAmount,
                'remainingAmount' => $remainingAmount,
                'fee' => $fee,
                'delegateCertPath' => $delegateCertPath,
                'rawTxPath' => $rawTxPath,
                'signedTxPath' => $signedTxPath
            ]);

            // Build the final transaction with the calculated fee
            $buildFinalTxCmd = "cardano-cli transaction build-raw --tx-in $selectedUtxo --tx-out $paymentAddress+$remainingAmount --fee $fee --certificate-file $delegateCertPath --out-file $rawTxPath";
            $this->runCommand("docker exec -i prime3-testnet-tools-v3-apex-relay-1 $buildFinalTxCmd");
            Log::info('Built final transaction', ['command' => $buildFinalTxCmd]);
            $commandsExecuted[] = $buildFinalTxCmd;

            // Sign the transaction with both the payment and stake keys
            $signTxCmd = "cardano-cli transaction sign --signing-key-file $paymentSkeyPath --signing-key-file $stakeSkeyPath --tx-body-file $rawTxPath --out-file $signedTxPath";
            $this->runCommand("docker exec -i prime3-testnet-tools-v3-apex-relay-1 $signTxCmd");
            Log::info('Signed transaction', ['command' => $signTxCmd]);
            $commandsExecuted[] = $signTxCmd;

            // Verify the transaction before submitting
            $viewTxCmd = "cardano-cli transaction view --tx-file $signedTxPath";
            $verifyOutput = $this->runCommand("docker exec -i prime3-testnet-tools-v3-apex-relay-1 $viewTxCmd");
            Log::info('Verified transaction', ['command' => $viewTxCmd, 'output' => $verifyOutput]);
            $commandsExecuted[] = $viewTxCmd;

            // Log all commands before submission
            Log::info('Commands executed before submission', ['commandsExecuted' => $commandsExecuted]);

            // Submit the transaction
            $submitTxCmd = "cardano-cli transaction submit --tx-file $signedTxPath --testnet-magic 1133 --socket-path /ipc/node.socket";
            $submitOutput = $this->runCommand("docker exec -i prime3-testnet-tools-v3-apex-relay-1 $submitTxCmd");
            Log::info('Delegation transaction submitted successfully', ['command' => $submitTxCmd, 'output' => $submitOutput]);

        } else {
            Log::error('No suitable UTXO found for delegation');
            throw new Exception('No suitable UTXO found for delegation');
        }
    }


    private function waitForTransaction($address, $txOutAmount, $uniqueId, $signedTxFile)
    {
        $retries = 0;

        // Get the transaction ID
        $getTxIdCommand = "docker exec -i prime3-testnet-tools-v3-apex-relay-1 cardano-cli transaction txid --tx-file $signedTxFile";
        $txIdProcess = new Process(explode(' ', $getTxIdCommand));
        $txIdProcess->setWorkingDirectory(base_path());
        $txIdProcess->run();

        if (!$txIdProcess->isSuccessful()) {
            Log::error('Failed to get transaction ID', ['output' => $txIdProcess->getErrorOutput()]);
            throw new ProcessFailedException($txIdProcess);
        }

        $txId = trim($txIdProcess->getOutput());
        Log::info('Transaction ID obtained', ['txId' => $txId]);

        while ($retries < $this->maxRetries) {
            // Check UTXO again to see if the transaction output exists at the destination address
            $checkUtxosCommand = "docker exec -i prime3-testnet-tools-v3-apex-relay-1 cardano-cli query utxo --address $address --testnet-magic 1133 --socket-path /ipc/node.socket";
            $process = new Process(explode(' ', $checkUtxosCommand));
            $process->setWorkingDirectory(base_path());
            $process->run();

            if ($process->isSuccessful()) {
                $output = $process->getOutput();

                // Split the output into lines and parse each line
                $lines = explode("\n", trim($output));
                foreach ($lines as $line) {
                    if (strpos($line, 'lovelace') !== false) {
                        $parts = preg_split('/\s+/', $line);
                        $utxoTxId = $parts[0];
                        $txIx = $parts[1];
                        $amount = (int)$parts[2];

                        // Check if the txId and amount matches the expected output
                        if ($utxoTxId === $txId && $amount === $txOutAmount) {
                            Log::info('Transaction confirmed', [
                                'address' => $address,
                                'amount' => $txOutAmount,
                                'txId' => $utxoTxId,
                                'txIx' => $txIx,
                                'uniqueId' => $uniqueId
                            ]);
                            // $this->delegationRequest->update(['status' => 'finished']);
                            return;
                        }
                    }
                }
            }

            Log::info('Waiting for transaction confirmation', [
                'retries' => $retries,
                'address' => $address,
                'amount' => $txOutAmount,
                'uniqueId' => $uniqueId
            ]);
            sleep($this->retryInterval);
            $retries++;
        }

        Log::error('Transaction confirmation timeout', [
            'address' => $address,
            'amount' => $txOutAmount,
            'uniqueId' => $uniqueId
        ]);
        throw new Exception('Transaction confirmation timeout');
    }
}
