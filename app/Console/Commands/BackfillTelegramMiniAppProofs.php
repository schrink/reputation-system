<?php

namespace App\Console\Commands;

use App\Models\QuestStepCompletion;
use App\Models\SocialAccount;
use App\Services\TelegramApiService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class BackfillTelegramMiniAppProofs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * Note: Run on host as per project rules.
     */
    protected $signature = 'telegram:backfill-miniapp-proofs {--dry-run : Do not write changes, only log what would be updated}';

    /**
     * The console command description.
     */
    protected $description = 'Backfill TG MiniApp raw points and snapshot into proofs for users who already claimed, without re-awarding points';

    public function handle(TelegramApiService $telegramApiService): int
    {
        $this->info('Starting backfill of Telegram MiniApp proofs...');

        $dryRun = (bool)$this->option('dry-run');

        // Identify TG MiniApp verifier steps
        $stepIds = DB::table('quest_steps')
            ->where('script_path', 'TelegramApiVerifier')
            ->pluck('id')
            ->toArray();

        if (empty($stepIds)) {
            $this->warn('No quest steps found with script_path=TelegramApiVerifier. Nothing to do.');
            return self::SUCCESS;
        }

        $updatedCount = 0;
        $skippedAlreadyFilled = 0;
        $skippedNoTelegram = 0;
        $skippedApiFailure = 0;

        QuestStepCompletion::whereIn('quest_step_id', $stepIds)
            ->where('status', 'completed')
            ->orderBy('id')
            ->chunk(500, function ($completions) use ($telegramApiService, $dryRun, &$updatedCount, &$skippedAlreadyFilled, &$skippedNoTelegram, &$skippedApiFailure) {
                foreach ($completions as $completion) {
                    $proofs = is_array($completion->proofs) ? $completion->proofs : [];

                    // Skip if tg_points already exists to avoid touching already-correct rows
                    if (array_key_exists('tg_points', $proofs)) {
                        $skippedAlreadyFilled++;
                        continue;
                    }

                    // Find linked Telegram account
                    $telegramAccount = SocialAccount::withoutGlobalScopes()
                        ->where('user_id', $completion->user_id)
                        ->where('provider', 'telegram')
                        ->first();

                    if (!$telegramAccount) {
                        $skippedNoTelegram++;
                        continue;
                    }

                    $tgId = (int)$telegramAccount->provider_id;
                    $snapshot = $telegramApiService->getUserSnapshot($tgId);

                    if (!$snapshot) {
                        $skippedApiFailure++;
                        Log::warning('Backfill TG snapshot fetch failed', [
                            'user_id' => $completion->user_id,
                            'completion_id' => $completion->id,
                            'tg_id' => $tgId,
                        ]);
                        continue;
                    }

                    $tgPoints = (int)($snapshot['balance'] ?? 0);

                    // Update proofs only; do NOT re-award points
                    $proofs['tg_points'] = $tgPoints;
                    $proofs['user_snapshot'] = $snapshot;
                    $proofs['backfilled_at'] = now()->toISOString();

                    if ($dryRun) {
                        $updatedCount++;
                        continue;
                    }

                    $completion->proofs = $proofs;
                    $completion->save();
                    $updatedCount++;
                }
            });

        $this->info("Backfill complete. Updated: {$updatedCount}, Already filled: {$skippedAlreadyFilled}, No telegram: {$skippedNoTelegram}, API failures: {$skippedApiFailure}");

        return self::SUCCESS;
    }
}


