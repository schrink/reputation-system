<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class CardanoWalletQuestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     */
    public function run(): void
    {
        DB::beginTransaction();
        
        try {
            // Create the quest
            $questId = DB::table('quests')->insertGetId([
                'name' => 'Cardano Wallet Verification',
                'description' => 'Verify that you own a Cardano wallet and connect it to your account. This quest demonstrates your participation in the Cardano ecosystem.',
                'score' => 150,
                'quest_type_id' => null,
                'badge_name' => 'Cardano Holder',
                'badge_description' => 'Verified Cardano wallet owner',
                'badge_benefits' => json_encode([
                    [
                        'key' => 'benefit_1',
                        'layout' => 'benefit',
                        'attributes' => [
                            'description' => 'Access to Cardano-specific quests'
                        ]
                    ],
                    [
                        'key' => 'benefit_2',
                        'layout' => 'benefit',
                        'attributes' => [
                            'description' => 'Increased reputation in Cardano ecosystem'
                        ]
                    ],
                    [
                        'key' => 'benefit_3',
                        'layout' => 'benefit',
                        'attributes' => [
                            'description' => 'Eligible for Cardano network rewards'
                        ]
                    ]
                ]),
                'is_team_quest' => false,
                'legacy_quest' => false,
                'status' => 'draft',
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            $this->command->info("✅ Quest created with ID: {$questId}");
            
            // Note: Activity linking can be done manually in production if needed
            
            // Create Step 1: Verify Cardano Wallet Ownership
            $step1Id = DB::table('quest_steps')->insertGetId([
                'quest_id' => $questId,
                'name' => 'Verify Cardano Wallet Ownership',
                'description' => 'Connect and verify your Cardano wallet to prove ownership using cryptographic signature verification.',
                'validation_type' => 'script',
                'script_path' => 'WalletVerification',
                'script_params' => json_encode([
                    [
                        'layout' => 'execute_action',
                        'key' => 'execute_action_' . Str::random(12),
                        'attributes' => [
                            'action_name' => 'Verify Cardano Wallet',
                            'description' => 'Click the button to verify your Cardano wallet ownership. You will need to sign a message with your wallet to prove ownership.',
                            'parameters' => [
                                'network' => 'cardano',
                                'isTestnet' => false,
                                'isStakingAddress' => false
                            ]
                        ]
                    ]
                ]),
                'sort_order' => 1,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            $this->command->info("✅ Step 1 created with ID: {$step1Id}");
            
            // Add quest labels for categorization
            $questLabels = ['cardano', 'wallet', 'verification', 'mainnet'];
            foreach ($questLabels as $label) {
                // First, check if the label exists, if not create it
                $labelId = DB::table('quest_labels')->where('name', $label)->value('id');
                if (!$labelId) {
                    $labelId = DB::table('quest_labels')->insertGetId([
                        'name' => $label,
                        'slug' => Str::slug($label),
                        'created_at' => now(),
                        'updated_at' => now()
                    ]);
                    $this->command->info("✅ Label '{$label}' created with ID: {$labelId}");
                }
                
                // Link quest to label (check if already linked first)
                $exists = DB::table('quest_quest_label')
                    ->where('quest_id', $questId)
                    ->where('quest_label_id', $labelId)
                    ->exists();
                    
                if (!$exists) {
                    DB::table('quest_quest_label')->insert([
                        'quest_id' => $questId,
                        'quest_label_id' => $labelId
                    ]);
                }
            }
            
            DB::commit();
            
            $this->command->info('');
            $this->command->info('🎉 Cardano Wallet Quest created successfully!');
            $this->command->info("Quest ID: {$questId} (STATUS: DRAFT)");
            $this->command->info("Step 1 ID: {$step1Id} (Wallet Verification)");
            $this->command->info("ℹ️  Quest is ready for use - activity linking can be done manually if needed");
            
        } catch (\Exception $e) {
            DB::rollBack();
            $this->command->error("❌ Error creating Cardano Wallet Quest: " . $e->getMessage());
            throw $e;
        }
    }
}
