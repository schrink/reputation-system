<?php

namespace App\Console\Commands;

use App\Models\User;
use App\Models\Quest;
use App\Models\QuestActivityLog;
use App\Models\QuestUserCompletion;
use App\Models\QuestStepCompletion;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\Eloquent\Builder; // Added for type hinting

class ReputationLogAnalyzer extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    // Added options for filtering and focusing the report
    protected $signature = 'app:analyze-logs
                            {--user= : Analyze logs for a specific user ID.}
                            {--afns= : Analyze logs for a specific user by AFNS name.}
                            {--unsent : Show only logs that were not sent to the API.}
                            {--duplicates : Show only duplicate log entries (same user/activity).}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Analyzes QuestActivityLog for potential issues like unsent logs and duplicate entries.';

    /**
     * Execute the console command.
     *
     * @return int
     */
    public function handle()
    {
        $this->info('Starting Quest Activity Log Analysis...');

        $userId = $this->option('user');
        $afnsHandle = $this->option('afns');
        $showUnsentOnly = $this->option('unsent');
        $showDuplicatesOnly = $this->option('duplicates');

        // Determine run mode
        $runUnsent = !$showDuplicatesOnly || $showUnsentOnly;
        $runDuplicates = !$showUnsentOnly || $showDuplicatesOnly;

        // --- User Filtering Logic ---
        $userQuery = User::query(); // Base query to potentially find user IDs
        $targetUserIds = null; // null means all users
        $identifierInfo = 'all users';

        if ($userId && $afnsHandle) {
            $this->error('Please provide either --user or --afns, not both.');
            return Command::FAILURE;
        } elseif ($userId) {
            $targetUserIds = [$userId];
            $identifierInfo = "user ID: {$userId}";
        } elseif ($afnsHandle) {
            // Find user ID(s) matching AFNS
            $targetUserIds = $userQuery->where('afns', $afnsHandle)->pluck('id')->toArray();
            if (empty($targetUserIds)) {
                $this->warn("No user found with AFNS handle: {$afnsHandle}");
                return Command::SUCCESS;
            }
            $identifierInfo = "user(s) with AFNS handle: {$afnsHandle} (IDs: " . implode(', ', $targetUserIds) . ")";
        }
        $this->info("Analyzing logs for {$identifierInfo}.");


        // --- 1. Find Unsent Logs ---
        if ($runUnsent) {
            $this->line("\n--- Checking for Unsent Logs ---");
            $unsentQuery = QuestActivityLog::whereNull('sent_to_api_at');

            if ($targetUserIds !== null) {
                 $unsentQuery->whereIn('user_id', $targetUserIds);
            }

            $unsentLogs = $unsentQuery->orderBy('user_id')->orderBy('created_at')->get([
                 'id', 'user_id', 'activity_id', 'quest_id', 'points', 'score', 'weighted_score', 'source', 'created_at'
            ]);

            if ($unsentLogs->isEmpty()) {
                $this->info('No unsent logs found' . ($targetUserIds !== null ? ' for the specified user(s).' : '.'));
            } else {
                $this->warn("Found {$unsentLogs->count()} unsent log entries:");
                $this->table(
                    ['Log ID', 'User ID', 'Activity ID', 'Quest ID', 'Source', 'Points', 'Score', 'W. Score', 'Created At'],
                    $unsentLogs->map(function ($log) {
                        return [
                             $log->id,
                             $log->user_id,
                             $log->activity_id,
                             $log->quest_id ?? 'N/A', // Handle potentially null quest_id
                             $log->source,
                             $log->points,
                             round($log->score, 5),
                             round($log->weighted_score, 5),
                             $log->created_at->toDateTimeString(),
                        ];
                    })
                );
            }
        }

        // --- 2. Find Duplicate Logs (Same User/Activity/Quest) ---
         if ($runDuplicates) {
            $this->line("\n--- Checking for Duplicate User/Activity/Quest Logs (where Quest ID is not null) ---");

             // Find combinations of user_id, activity_id, and quest_id that appear more than once
             $duplicateGroupsQuery = QuestActivityLog::select('user_id', 'activity_id', 'quest_id', DB::raw('COUNT(*) as count'))
                 ->whereNotNull('quest_id') // Only consider logs linked to a quest
                 ->groupBy('user_id', 'activity_id', 'quest_id')
                 ->having('count', '>', 1);

             if ($targetUserIds !== null) {
                 $duplicateGroupsQuery->whereIn('user_id', $targetUserIds);
             }

             $duplicateGroups = $duplicateGroupsQuery->get();


            if ($duplicateGroups->isEmpty()) {
                $this->info('No duplicate user/activity/quest log entries found' . ($targetUserIds !== null ? ' for the specified user(s).' : '.'));
            } else {
                $this->warn("Found {$duplicateGroups->count()} user/activity/quest combinations with duplicate log entries:");

                foreach ($duplicateGroups as $group) {
                    $this->line("\n--- Duplicates Found ---");
                    $this->line("User ID: {$group->user_id}, Activity ID: {$group->activity_id}, Quest ID: {$group->quest_id} ({$group->count} log entries)");

                    // Fetch Quest Completion Context
                    $questCompletion = QuestUserCompletion::where('user_id', $group->user_id)
                                        ->where('quest_id', $group->quest_id)
                                        ->orderBy('created_at', 'desc') // Get the latest if multiple somehow exist
                                        ->first();

                    if ($questCompletion) {
                        $this->line("  Quest Completion Status: " . ($questCompletion->completed ? 'Completed' : 'Not Completed') . " at " . ($questCompletion->completed_at ? $questCompletion->completed_at->toDateTimeString() : 'N/A'));
                    } else {
                        $this->warn("  Quest Completion record not found for this user/quest.");
                    }

                    // Fetch Quest Step Completion Context
                    $quest = Quest::find($group->quest_id);
                    if ($quest) {
                        $stepIds = $quest->steps()->pluck('id');
                        if ($stepIds->isNotEmpty()) {
                             $stepCompletions = QuestStepCompletion::where('user_id', $group->user_id)
                                ->whereIn('quest_step_id', $stepIds)
                                 ->whereNotNull('quest_completion_id') // Optionally filter steps linked to *a* completion
                                ->with('questStep:id,name') // Eager load step name
                                ->get(['id', 'quest_step_id', 'status', 'proofs', 'quest_completion_id']); // Include quest_completion_id

                             if ($stepCompletions->isNotEmpty()) {
                                 $this->line("  Associated Step Completions:");
                                 $stepTableData = $stepCompletions->map(function ($step) use ($questCompletion) {
                                     $isLinkedToThisCompletion = $questCompletion && $step->quest_completion_id === $questCompletion->id;
                                     return [
                                         $step->questStep->name ?? $step->quest_step_id, // Show name or ID
                                         $step->status,
                                         !empty($step->proofs) ? 'Yes' : 'No',
                                         $step->quest_completion_id ?? 'N/A', // Show which completion it's linked to
                                         $isLinkedToThisCompletion ? '*' : '' // Mark steps linked to the specific completion record found above
                                     ];
                                 });
                                 $this->table(['Step Name/ID', 'Status', 'Has Proofs', 'Completion ID', 'Linked'], $stepTableData);
                                 if($questCompletion) $this->line("    (*) Indicates step linked to Quest Completion ID: {$questCompletion->id}");
                             } else {
                                 $this->line("  No associated step completion records found for this user/quest.");
                             }
                        } else {
                            $this->line("  Quest ID {$group->quest_id} has no steps defined.");
                        }
                    } else {
                         $this->warn("  Quest details not found for Quest ID: {$group->quest_id}. Cannot fetch step details.");
                    }


                    // Fetch the actual duplicate log entries for this specific group
                    $duplicateLogs = QuestActivityLog::where('user_id', $group->user_id)
                        ->where('activity_id', $group->activity_id)
                        ->where('quest_id', $group->quest_id) // Filter by quest_id as well
                        ->orderBy('created_at', 'asc') // Order by time to see sequence
                        ->get(['id', 'quest_id', 'points', 'total_points', 'score', 'weighted_score', 'source', 'created_at', 'sent_to_api_at']);

                    $this->line("  Duplicate Log Entries:");
                    $this->table(
                         ['Log ID', 'Quest ID', 'Source', 'Points', 'Total Pts', 'Score', 'W. Score', 'Created At', 'Sent At'],
                         $duplicateLogs->map(function ($log) {
                             return [
                                 $log->id,
                                 $log->quest_id ?? 'N/A',
                                 $log->source,
                                 $log->points,
                                 $log->total_points,
                                 round($log->score, 5),
                                 round($log->weighted_score, 5),
                                 $log->created_at->toDateTimeString(),
                                 $log->sent_to_api_at ? $log->sent_to_api_at->toDateTimeString() : 'NO',
                             ];
                         })
                    );
                }
            }
        }


        $this->info("\nQuest Activity Log Analysis Finished.");
        return Command::SUCCESS;
    }
}
