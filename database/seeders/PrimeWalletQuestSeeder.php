<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class PrimeWalletQuestSeeder extends Seeder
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
                'name' => 'Prime Wallet Verification',
                'description' => 'Verify that you own a Prime wallet and have a minimum balance on the Prime blockchain mainnet. This quest demonstrates your participation in the Prime ecosystem.',
                'score' => 150,
                'quest_type_id' => null,
                'badge_name' => 'Prime Holder',
                'badge_description' => 'Verified Prime wallet owner with active balance',
                'badge_benefits' => json_encode([
                    [
                        'key' => 'benefit_1',
                        'layout' => 'benefit',
                        'attributes' => [
                            'description' => 'Access to Prime-specific quests'
                        ]
                    ],
                    [
                        'key' => 'benefit_2',
                        'layout' => 'benefit',
                        'attributes' => [
                            'description' => 'Increased reputation in Prime ecosystem'
                        ]
                    ],
                    [
                        'key' => 'benefit_3',
                        'layout' => 'benefit',
                        'attributes' => [
                            'description' => 'Eligible for Prime network rewards'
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
            
            // Link quest to activity 7 with score 750 (if activity exists)
            $activityExists = DB::table('quest_activities')->where('id', 7)->exists();
            if ($activityExists) {
                DB::table('quest_activity_quest')->insert([
                    'quest_id' => $questId,
                    'quest_activity_id' => 7,
                    'weight' => 750
                ]);
                $this->command->info("✅ Quest linked to activity 7 with score 750");
            } else {
                $this->command->warn("⚠️  Activity 7 not found - quest created without activity linkage (add manually in production)");
            }
            
            // Create Step 1: Verify Prime Wallet Ownership
            $step1Id = DB::table('quest_steps')->insertGetId([
                'quest_id' => $questId,
                'name' => 'Verify Prime Wallet Ownership',
                'description' => 'Connect and verify your Prime wallet to prove ownership using cryptographic signature verification.',
                'validation_type' => 'script',
                'script_path' => 'WalletVerification',
                'script_params' => json_encode([
                    [
                        'layout' => 'execute_action',
                        'key' => 'execute_action_' . Str::random(12),
                        'attributes' => [
                            'action_name' => 'Verify Prime Wallet',
                            'description' => 'Click the button to verify your Prime wallet ownership. You will need to sign a message with your wallet to prove ownership.',
                            'parameters' => [
                                [
                                    'key' => 'script_path_' . Str::random(12),
                                    'layout' => 'field',
                                    'attributes' => [
                                        'key' => 'script_path',
                                        'value' => 'WalletVerification'
                                    ]
                                ],
                                [
                                    'key' => 'network_' . Str::random(12),
                                    'layout' => 'field',
                                    'attributes' => [
                                        'key' => 'network',
                                        'value' => 'prime'
                                    ]
                                ],
                                [
                                    'key' => 'testnet_' . Str::random(12),
                                    'layout' => 'field',
                                    'attributes' => [
                                        'key' => 'isTestnet',
                                        'value' => 'false'
                                    ]
                                ],
                                [
                                    'key' => 'staking_' . Str::random(12),
                                    'layout' => 'field',
                                    'attributes' => [
                                        'key' => 'isStakingAddress',
                                        'value' => 'false'
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]),
                'sort_order' => 1,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            $this->command->info("✅ Step 1 created with ID: {$step1Id}");
            
            // Create Step 2: Check Prime Wallet Balance  
            $step2Id = DB::table('quest_steps')->insertGetId([
                'quest_id' => $questId,
                'name' => 'Check Prime Wallet Balance',
                'description' => 'Verify that your Prime wallet has a minimum balance to show active participation in the Prime network.',
                'validation_type' => 'script',
                'script_path' => 'PrimeBalanceCheck',
                'script_params' => json_encode([
                    [
                        'layout' => 'execute_action',
                        'key' => 'execute_action_' . Str::random(12),
                        'attributes' => [
                            'action_name' => 'Check Prime Balance',
                            'description' => 'Verify your Prime wallet has at least 1 ADA balance to demonstrate active participation in the Prime ecosystem.',
                            'parameters' => [
                                [
                                    'key' => 'script_path_' . Str::random(12),
                                    'layout' => 'field',
                                    'attributes' => [
                                        'key' => 'script_path',
                                        'value' => 'PrimeBalanceCheck'
                                    ]
                                ],
                                [
                                    'key' => 'network_' . Str::random(12),
                                    'layout' => 'field',
                                    'attributes' => [
                                        'key' => 'network',
                                        'value' => 'prime'
                                    ]
                                ],
                                [
                                    'key' => 'balance_' . Str::random(12),
                                    'layout' => 'field',
                                    'attributes' => [
                                        'key' => 'minimumBalance',
                                        'value' => '1000000'
                                    ]
                                ],
                                [
                                    'key' => 'testnet_' . Str::random(12),
                                    'layout' => 'field',
                                    'attributes' => [
                                        'key' => 'isTestnet',
                                        'value' => 'false'
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]),
                'sort_order' => 2,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            $this->command->info("✅ Step 2 created with ID: {$step2Id}");
            
            // Add quest labels for categorization
            $questLabels = ['prime', 'wallet', 'verification', 'balance', 'mainnet'];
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
            $this->command->info('🎉 Prime Wallet Quest created successfully!');
            $this->command->info("Quest ID: {$questId} (STATUS: DRAFT)");
            $this->command->info("Step 1 ID: {$step1Id} (Wallet Verification)");
            $this->command->info("Step 2 ID: {$step2Id} (Balance Check)");
            if ($activityExists) {
                $this->command->info("✅ Linked to activity 7 with score 750");
            } else {
                $this->command->warn("⚠️  Remember to link to activity 7 manually in production!");
            }
            
        } catch (\Exception $e) {
            DB::rollback();
            $this->command->error('❌ Error creating quest: ' . $e->getMessage());
            throw $e;
        }
    }
} 