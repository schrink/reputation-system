<?php

namespace App\Nova\Tools;

use Laravel\Nova\Menu\MenuSection;
use Laravel\Nova\Menu\MenuItem;
use Laravel\Nova\Nova;
use Laravel\Nova\Tool;

class QuestGenerationTool extends Tool
{
    /**
     * Perform any tasks that need to happen when the tool is booted.
     *
     * @return void
     */
    public function boot()
    {
        Nova::script('quest-generation-tool', __DIR__.'/../../resources/js/tool.js');
    }

    /**
     * Build the menu that renders the navigation links for the tool.
     *
     * @param  \Illuminate\Http\Request  $request
     * @return mixed
     */
    public function menu(\Illuminate\Http\Request $request)
    {
        return MenuSection::make('🤖 Quest AI Tools', [
            MenuItem::externalLink('Generate Daily Quest', '/nova-api/quest-generation'),
        ])->icon('lightning-bolt');
    }
} 