<?php

namespace App\Console\Commands;

use App\Models\Quest;
use App\Models\QuestStep;
use Illuminate\Console\Command;
use Illuminate\Support\Str;

class FixMainnetMigrationQuiz extends Command
{
    protected $signature = 'quest:fix-mainnet-quiz {--quest-id= : The quest ID to fix}';
    protected $description = 'Fixes the quiz structure in Mainnet Migration quest to match the correct format';

    public function handle()
    {
        $questId = $this->option('quest-id');
        
        if (!$questId) {
            // Try to find the quest by name
            $quest = Quest::where('name', 'like', '%Mainnet%')
                ->orWhere('name', 'like', '%mainnet%')
                ->orWhere('name', 'like', '%Migrate%')
                ->orWhere('name', 'like', '%migrate%')
                ->first();
            
            if (!$quest) {
                $this->error('Mainnet Migration quest not found. Please provide --quest-id option.');
                return Command::FAILURE;
            }
            
            $questId = $quest->id;
        }
        
        $quest = Quest::findOrFail($questId);
        $this->info("Found quest: {$quest->name} (ID: {$questId})");
        
        // Find the quiz step
        $step = $quest->steps()
            ->where('name', 'like', '%Understand%')
            ->orWhere('name', 'like', '%Quiz%')
            ->orWhere('name', 'like', '%quiz%')
            ->first();
        
        if (!$step) {
            $this->error('Quiz step not found in this quest.');
            return Command::FAILURE;
        }
        
        $this->info("Found step: {$step->name} (ID: {$step->id})");
        
        // Update the step with correct structure
        $step->script_path = 'QuizVerifier';
        $step->script_params = [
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
        ];
        
        $step->save();
        
        $this->info("✅ Quiz step updated successfully!");
        $this->info("   Script Path: {$step->script_path}");
        $this->info("   Questions: " . count($step->script_params[0]['attributes']['questions']));
        
        return Command::SUCCESS;
    }
}

