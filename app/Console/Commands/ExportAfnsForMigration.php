<?php

namespace App\Console\Commands;

use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Storage;

class ExportAfnsForMigration extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'afns:export-for-migration';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Export AFNS handles for mainnet migration';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('Exporting AFNS handles for migration...');

        $users = User::whereNotNull('afns')
            ->whereNotNull('wallet_address')
            ->where('afns', '!=', '')
            ->select('id', 'afns', 'wallet_address')
            ->get();

        if ($users->isEmpty()) {
            $this->warn('No users with AFNS handles found.');
            return 0;
        }

        $data = $users->map(function ($user) {
            return [
                'handle' => strtolower(trim($user->afns)),
                'owner' => $user->wallet_address,
            ];
        })->filter(function ($item) {
            // Filter out invalid entries
            return !empty($item['handle']) && !empty($item['owner']);
        })->values();

        $filename = 'afns_migration_' . date('Y-m-d_His') . '.json';
        $path = storage_path('app/' . $filename);

        file_put_contents($path, json_encode($data, JSON_PRETTY_PRINT));

        $batches = ceil($data->count() / 50);
        $estimatedGas = $batches * 500000 * 0.000000045; // Rough estimate

        $this->info("✓ Exported {$data->count()} handles to: {$path}");
        $this->info("  Estimated batches: {$batches}");
        $this->info("  Estimated gas: ~{$estimatedGas} APEX");
        $this->info("\nNext steps:");
        $this->info("  1. Copy file to afns project: cp {$path} ../afns/");
        $this->info("  2. Run migration: cd ../afns && MIGRATION_FILE=./{$filename} AFNS_MAINNET_ADDRESS=<address> npx hardhat run scripts/batch-migrate.ts --network nexus_mainnet");

        return 0;
    }
}

