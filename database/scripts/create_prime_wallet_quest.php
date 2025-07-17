<?php

/**
 * Script to create Prime Wallet Verification Quest in database
 * 
 * This script creates a quest with two steps:
 * 1. Verify Prime wallet ownership
 * 2. Check Prime wallet balance
 * 
 * Run this script from the Laravel project root:
 * php database/scripts/create_prime_wallet_quest.php
 */

require_once __DIR__ . '/../../vendor/autoload.php';

use Illuminate\Database\Capsule\Manager as Capsule;
use Illuminate\Database\Schema\Blueprint;

// Bootstrap Laravel
$app = require_once __DIR__ . '/../../bootstrap/app.php';
$app->make(Illuminate\Contracts\Console\Kernel::class)->bootstrap();

try {
    // Begin transaction
    DB::beginTransaction();
    
    // Create the quest
    $questId = DB::table('quests')->insertGetId([
        'name' => 'Prime Wallet Verification',
        'description' => 'Verify that you own a Prime wallet and have a minimum balance on the Prime blockchain mainnet. This quest demonstrates your participation in the Prime ecosystem.',
        'score' => 750,
        'quest_type_id' => null, // Adjust based on your quest types
        'badge_name' => 'Prime Holder',
        'badge_description' => 'Verified Prime wallet owner with active balance',
        'badge_benefits' => json_encode([
            'Access to Prime-specific quests',
            'Increased reputation in Prime ecosystem',
            'Eligible for Prime network rewards'
        ]),
        'is_team_quest' => false,
        'legacy_quest' => false,
        'status' => 'published',
        'created_at' => now(),
        'updated_at' => now()
    ]);
    
    echo "✅ Quest created with ID: {$questId}\n";
    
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
                'attributes' => [
                    'script_path' => 'WalletVerification',
                    'title' => 'Verify Prime Wallet',
                    'description' => 'Click the button to verify your Prime wallet ownership. You will need to sign a message with your wallet to prove ownership.',
                    'button_text' => 'Verify Wallet',
                    'help_text' => 'Make sure you have your Prime wallet (like Eternl, Nami, or Typhon) installed and connected.',
                    'parameters' => [
                        'network' => 'prime',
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
    
    echo "✅ Step 1 created with ID: {$step1Id}\n";
    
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
                'attributes' => [
                    'script_path' => 'PrimeBalanceCheck',
                    'title' => 'Check Prime Balance',
                    'description' => 'Verify your Prime wallet has at least 1 ADA balance to demonstrate active participation in the Prime ecosystem.',
                    'button_text' => 'Check Balance',
                    'help_text' => 'This step checks your wallet balance using the Prime blockchain. A minimum of 1 ADA is required.',
                    'parameters' => [
                        'network' => 'prime',
                        'minimumBalance' => 1000000, // 1 ADA in lovelace
                        'isTestnet' => false
                    ]
                ]
            ]
        ]),
        'sort_order' => 2,
        'created_at' => now(),
        'updated_at' => now()
    ]);
    
    echo "✅ Step 2 created with ID: {$step2Id}\n";
    
    // Optional: Add quest labels for categorization
    $questLabels = ['prime', 'wallet', 'verification', 'balance', 'mainnet'];
    foreach ($questLabels as $label) {
        // First, check if the label exists, if not create it
        $labelId = DB::table('quest_labels')->where('name', $label)->value('id');
        if (!$labelId) {
            $labelId = DB::table('quest_labels')->insertGetId([
                'name' => $label,
                'description' => ucfirst($label) . ' related quest',
                'created_at' => now(),
                'updated_at' => now()
            ]);
            echo "✅ Label '{$label}' created with ID: {$labelId}\n";
        }
        
        // Link quest to label
        DB::table('quest_quest_label')->insert([
            'quest_id' => $questId,
            'quest_label_id' => $labelId
        ]);
    }
    
    // Optional: Add quest to appropriate reputation category
    // Update the quest to link to a reputation category if needed
    // DB::table('quests')->where('id', $questId)->update([
    //     'reputation_score_category_id' => 1 // Adjust based on your categories
    // ]);
    
    // Commit transaction
    DB::commit();
    
    echo "\n🎉 Prime Wallet Quest created successfully!\n";
    echo "Quest ID: {$questId}\n";
    echo "Step 1 ID: {$step1Id} (Wallet Verification)\n";
    echo "Step 2 ID: {$step2Id} (Balance Check)\n";
    echo "\nNext Steps:\n";
    echo "1. Make sure the PrimeBalanceCheck script is available in your verification service\n";
    echo "2. Test the quest by going to the quest page\n";
    echo "3. Verify that the balance check works with your Prime wallet\n";
    
} catch (Exception $e) {
    // Rollback transaction on error
    DB::rollback();
    echo "❌ Error creating quest: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
    exit(1);
} 