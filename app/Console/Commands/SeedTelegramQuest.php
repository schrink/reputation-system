<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Database\Seeders\TelegramMiniAppQuestSeeder;

class SeedTelegramQuest extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'quest:seed-telegram';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Seed the Telegram Mini App Integration quest';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $this->info('🌐 Seeding Telegram Mini App Integration Quest...');
        
        try {
            $seeder = new TelegramMiniAppQuestSeeder();
            $seeder->setCommand($this);
            $seeder->run();
            
            $this->info('');
            $this->info('✅ Telegram Mini App Integration Quest seeded successfully!');
            $this->info('ℹ️  Users can now connect their Telegram accounts and convert TG points to Rep System points.');
            
        } catch (\Exception $e) {
            $this->error('❌ Error seeding Telegram quest: ' . $e->getMessage());
            return 1;
        }
        
        return 0;
    }
}