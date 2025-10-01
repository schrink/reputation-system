<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class TelegramMiniAppQuestSeeder extends Seeder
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
                'name' => 'Telegram Mini App Integration',
                'description' => 'Connect your Telegram account and convert your TG Mini App points to Rep System points! This quest allows you to bridge your Telegram Mini App activity with the Apex Fusion Reputation System.',
                'score' => 0,
                'quest_type_id' => 1, // Social quest type
                'badge_name' => 'TG Points Converter',
                'badge_description' => 'Successfully converted Telegram Mini App points to Rep System points',
                'badge_benefits' => json_encode([
                    [
                        'key' => 'benefit_1',
                        'layout' => 'benefit',
                        'attributes' => [
                            'description' => 'Access to exclusive TG integration features'
                        ]
                    ],
                    [
                        'key' => 'benefit_2',
                        'layout' => 'benefit',
                        'attributes' => [
                            'description' => 'Bonus points for future TG activities'
                        ]
                    ],
                    [
                        'key' => 'benefit_3',
                        'layout' => 'benefit',
                        'attributes' => [
                            'description' => 'Bridge between Telegram Mini App and Rep System'
                        ]
                    ]
                ]),
                'is_team_quest' => false,
                'legacy_quest' => false,
                'status' => 'published',
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            $this->command->info("✅ Quest created with ID: {$questId}");
            
            // Create Step 1: Connect Telegram Account
            $step1Id = DB::table('quest_steps')->insertGetId([
                'quest_id' => $questId,
                'name' => 'Connect Telegram Account',
                'description' => 'Log in with your Telegram account to link it to your Rep System profile. This step establishes the connection between your Telegram identity and your reputation profile.',
                'validation_type' => 'script',
                'script_path' => 'SocialLoginVerifier',
                'script_params' => json_encode([
                    [
                        'layout' => 'social_login',
                        'key' => 'social_login_' . Str::random(12),
                        'attributes' => [
                            'description' => 'Click the button below to connect your Telegram account',
                            'widget_code' => '<script async src="https://telegram.org/js/telegram-widget.js?22" data-telegram-login="apexfusion_bot" data-size="large" data-onauth="onTelegramAuth(user)" data-request-access="write"></script>'
                        ]
                    ]
                ]),
                'sort_order' => 1,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            $this->command->info("✅ Step 1 created with ID: {$step1Id}");
            
            // Create Step 2: Convert TG Points
            $step2Id = DB::table('quest_steps')->insertGetId([
                'quest_id' => $questId,
                'name' => 'Convert TG Points',
                'description' => 'Convert your Telegram Mini App points to Rep System points using our conversion formula. Your TG points will be fetched from the API and converted using the formula: points = 5000*(1-exp(-tgpoints/25000))',
                'validation_type' => 'script',
                'script_path' => 'TelegramApiVerifier',
                'script_params' => json_encode([
                    [
                        'layout' => 'telegram_api',
                        'key' => 'telegram_api_' . Str::random(12),
                        'attributes' => [
                            'description' => 'Click the button below to fetch your TG points and convert them to Rep System points',
                            'api_endpoint' => 'https://api-tg-app.apexfusion.org/snapshot/user',
                            'conversion_formula' => 'points = 5000*(1-exp(-tgpoints/25000))',
                            'error_message_no_points' => 'You don\'t have any Telegram Mini App points. Complete some activities in the TG app first!',
                            'success_message' => 'Successfully converted your TG points to Rep System points!'
                        ]
                    ]
                ]),
                'sort_order' => 2,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            $this->command->info("✅ Step 2 created with ID: {$step2Id}");
            
            // Link quest to Social Media activity (ID: 2)
            $activityExists = DB::table('quest_activity_quest')
                ->where('quest_id', $questId)
                ->where('quest_activity_id', 2)
                ->exists();
                
            if (!$activityExists) {
                DB::table('quest_activity_quest')->insert([
                    'quest_id' => $questId,
                    'quest_activity_id' => 2, // Social Media activity
                    'weight' => 100, // Base points for completing the quest
                    'created_at' => now(),
                    'updated_at' => now()
                ]);
                $this->command->info("✅ Quest linked to Social Media activity (100 base points)");
            }
            
            // Add quest labels for categorization
            $questLabels = ['telegram', 'social', 'integration', 'points', 'conversion'];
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
            $this->command->info('🎉 Telegram Mini App Integration Quest created successfully!');
            $this->command->info("Quest ID: {$questId} (STATUS: PUBLISHED)");
            $this->command->info("Step 1 ID: {$step1Id} (Connect Telegram Account)");
            $this->command->info("Step 2 ID: {$step2Id} (Convert TG Points)");
            $this->command->info("Activity: Social Media (100 base points + converted TG points)");
            $this->command->info("ℹ️  Quest is ready for use - users can now connect their Telegram accounts and convert TG points!");
            
        } catch (\Exception $e) {
            DB::rollBack();
            $this->command->error("❌ Error creating Telegram Mini App Integration Quest: " . $e->getMessage());
            throw $e;
        }
    }
}
