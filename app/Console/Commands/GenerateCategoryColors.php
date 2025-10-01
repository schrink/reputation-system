<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Models\ReputationScoreCategory;
use Illuminate\Support\Facades\Storage;

class GenerateCategoryColors extends Command
{
    protected $signature = 'app:generate-category-colors';
    protected $description = 'Generates CSS file with category colors';

    public function handle()
    {
        $categories = ReputationScoreCategory::all();
        $cssContent = ":root {\n";


        foreach ($categories as $category) {

            $rgb = sscanf($category->color, "#%02x%02x%02x");

            $cssContent .= "\n    --category-color-{$category->id}: {$category->color};\n";
            $cssContent .= <<<CSS
            --category-color-{$category->id}-r: {$rgb[0]};
            --category-color-{$category->id}-g: {$rgb[1]};
            --category-color-{$category->id}-b: {$rgb[2]};
        CSS;
        }

        $cssContent .= "}\n";

        Storage::disk('public')->put('css/category-colors.css', $cssContent);

        $this->info('Category colors CSS generated successfully!');
    }
}
