<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class MainnetMigrationQuestSeeder extends Seeder
{
    /**
     * Run the database seeds.
     * 
     * Creates a quest for users to migrate their identity from testnet to mainnet.
     */
    public function run(): void
    {
        DB::beginTransaction();
        
        try {
            // Create the quest
            $questId = DB::table('quests')->insertGetId([
                'name' => 'Migrate to Mainnet',
                'description' => 'Complete your journey to the mainnet! Migrate your digital identity from testnet to the Nexus mainnet to unlock full platform capabilities and secure your reputation permanently on the blockchain.',
                'score' => 500,
                'quest_type_id' => null,
                'badge_name' => 'Mainnet Pioneer',
                'badge_description' => 'Successfully migrated identity to Nexus mainnet',
                'badge_benefits' => json_encode([
                    [
                        'key' => 'benefit_1',
                        'layout' => 'benefit',
                        'attributes' => [
                            'description' => 'Your identity is now permanently secured on mainnet'
                        ]
                    ],
                    [
                        'key' => 'benefit_2',
                        'layout' => 'benefit',
                        'attributes' => [
                            'description' => 'Full access to all platform features'
                        ]
                    ],
                    [
                        'key' => 'benefit_3',
                        'layout' => 'benefit',
                        'attributes' => [
                            'description' => 'Eligible for mainnet-exclusive rewards and airdrops'
                        ]
                    ],
                    [
                        'key' => 'benefit_4',
                        'layout' => 'benefit',
                        'attributes' => [
                            'description' => 'Pioneer status in the Apex Fusion ecosystem'
                        ]
                    ]
                ]),
                'is_team_quest' => false,
                'legacy_quest' => false,
                'status' => 'draft',
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            $this->command->info("Quest created with ID: {$questId}");
            
            // Create Step 1: Educational step about mainnet migration
            $step1Id = DB::table('quest_steps')->insertGetId([
                'quest_id' => $questId,
                'name' => 'Understand Mainnet Migration',
                'description' => 'Learn why migrating to mainnet matters and what it means for your digital identity.',
                'validation_type' => 'script',
                'script_path' => 'QuizVerifier',
                'script_params' => json_encode([
                    [
                        'layout' => 'quiz',
                        'key' => 'quiz_' . Str::random(12),
                        'attributes' => [
                            'questions' => [
                                [
                                    'key' => 'question_1',
                                    'layout' => 'question',
                                    'attributes' => [
                                        'question_text' => 'What is the main benefit of migrating your identity to mainnet?',
                                        'answers' => [
                                            [
                                                'key' => 'answer_1',
                                                'layout' => 'answer',
                                                'attributes' => [
                                                    'answer_text' => 'Your identity becomes permanent and secured on the live blockchain',
                                                    'is_correct' => true
                                                ]
                                            ],
                                            [
                                                'key' => 'answer_2',
                                                'layout' => 'answer',
                                                'attributes' => [
                                                    'answer_text' => 'You can earn more testnet tokens',
                                                    'is_correct' => false
                                                ]
                                            ],
                                            [
                                                'key' => 'answer_3',
                                                'layout' => 'answer',
                                                'attributes' => [
                                                    'answer_text' => 'Your account gets deleted',
                                                    'is_correct' => false
                                                ]
                                            ],
                                            [
                                                'key' => 'answer_4',
                                                'layout' => 'answer',
                                                'attributes' => [
                                                    'answer_text' => 'Nothing changes',
                                                    'is_correct' => false
                                                ]
                                            ]
                                        ]
                                    ]
                                ],
                                [
                                    'key' => 'question_2',
                                    'layout' => 'question',
                                    'attributes' => [
                                        'question_text' => 'What network is Apex Fusion\'s mainnet built on?',
                                        'answers' => [
                                            [
                                                'key' => 'answer_1',
                                                'layout' => 'answer',
                                                'attributes' => [
                                                    'answer_text' => 'Nexus Mainnet',
                                                    'is_correct' => true
                                                ]
                                            ],
                                            [
                                                'key' => 'answer_2',
                                                'layout' => 'answer',
                                                'attributes' => [
                                                    'answer_text' => 'Ethereum Mainnet',
                                                    'is_correct' => false
                                                ]
                                            ],
                                            [
                                                'key' => 'answer_3',
                                                'layout' => 'answer',
                                                'attributes' => [
                                                    'answer_text' => 'Bitcoin Network',
                                                    'is_correct' => false
                                                ]
                                            ],
                                            [
                                                'key' => 'answer_4',
                                                'layout' => 'answer',
                                                'attributes' => [
                                                    'answer_text' => 'Solana Mainnet',
                                                    'is_correct' => false
                                                ]
                                            ]
                                        ]
                                    ]
                                ],
                                [
                                    'key' => 'question_3',
                                    'layout' => 'question',
                                    'attributes' => [
                                        'question_text' => 'Who covers the gas fees for identity migration on Apex Fusion?',
                                        'answers' => [
                                            [
                                                'key' => 'answer_1',
                                                'layout' => 'answer',
                                                'attributes' => [
                                                    'answer_text' => 'The user must pay all gas fees',
                                                    'is_correct' => false
                                                ]
                                            ],
                                            [
                                                'key' => 'answer_2',
                                                'layout' => 'answer',
                                                'attributes' => [
                                                    'answer_text' => 'Apex Fusion platform covers all gas fees',
                                                    'is_correct' => true
                                                ]
                                            ],
                                            [
                                                'key' => 'answer_3',
                                                'layout' => 'answer',
                                                'attributes' => [
                                                    'answer_text' => 'Validators cover the fees',
                                                    'is_correct' => false
                                                ]
                                            ],
                                            [
                                                'key' => 'answer_4',
                                                'layout' => 'answer',
                                                'attributes' => [
                                                    'answer_text' => 'Gas fees are not required',
                                                    'is_correct' => false
                                                ]
                                            ]
                                        ]
                                    ]
                                ]
                            ],
                            'description' => 'Test your knowledge about mainnet migration and its benefits'
                        ]
                    ]
                ]),
                'sort_order' => 1,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            $this->command->info("Step 1 (Quiz) created with ID: {$step1Id}");
            
            // Create Step 2: Complete identity generation on mainnet
            $step2Id = DB::table('quest_steps')->insertGetId([
                'quest_id' => $questId,
                'name' => 'Generate Mainnet Identity',
                'description' => 'Create your permanent digital identity on the Nexus mainnet. You will need to connect your wallet and sign a transaction to deploy your identity contract.',
                'validation_type' => 'script',
                'script_path' => 'MainnetMigrationVerification',
                'script_params' => json_encode([
                    [
                        'layout' => 'execute_action',
                        'key' => 'execute_action_' . Str::random(12),
                        'attributes' => [
                            'action_name' => 'Verify Mainnet Identity',
                            'description' => 'Click to verify that your identity has been successfully deployed on mainnet. Make sure you have completed the identity generation process first.',
                            'parameters' => [
                                'verification_type' => 'mainnet_identity'
                            ]
                        ]
                    ]
                ]),
                'sort_order' => 2,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            $this->command->info("Step 2 (Mainnet Verification) created with ID: {$step2Id}");
            
            // Add quest labels for categorization
            $questLabels = ['mainnet', 'migration', 'identity', 'blockchain', 'onboarding'];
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
                    $this->command->info("Label '{$label}' created with ID: {$labelId}");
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
            $this->command->info('========================================');
            $this->command->info('Mainnet Migration Quest created successfully!');
            $this->command->info('========================================');
            $this->command->info("Quest ID: {$questId} (STATUS: DRAFT)");
            $this->command->info("Step 1 ID: {$step1Id} (Educational Quiz)");
            $this->command->info("Step 2 ID: {$step2Id} (Mainnet Identity Verification)");
            $this->command->info('');
            $this->command->info('Next steps:');
            $this->command->info('  1. Review the quest in Nova admin panel');
            $this->command->info('  2. Link quest to appropriate activity for points');
            $this->command->info('  3. Change status to "published" when ready');
            
        } catch (\Exception $e) {
            DB::rollBack();
            $this->command->error("Error creating Mainnet Migration Quest: " . $e->getMessage());
            throw $e;
        }
    }
}

