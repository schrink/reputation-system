<?php

namespace App\Nova\Metrics;

use Laravel\Nova\Card;

class QuestGenerationCard extends Card
{
    /**
     * The width of the card (1/3, 1/2, or full).
     *
     * @var string
     */
    public $width = '1/2';

    public function __construct()
    {
        parent::__construct();
        $this->withMeta([
            'title' => '🤖 Quest Generation Tools',
            'links' => [
                [
                    'title' => 'Generate Daily Quest',
                    'url' => '/nova-api/quest-generation',
                    'description' => 'Create AI-powered quests with custom themes',
                    'icon' => '🚀'
                ],
                [
                    'title' => 'Generate via Command',
                    'url' => '#',
                    'description' => 'Use: php artisan reputation:quests-generate-daily --theme="Your Theme" --text',
                    'icon' => '⚡'
                ]
            ]
        ]);
    }

    /**
     * Get the component name for the card.
     *
     * @return string
     */
    public function component()
    {
        return 'quest-generation-card';
    }
} 