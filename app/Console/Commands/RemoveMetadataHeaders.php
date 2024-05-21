<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class RemoveMetadataHeaders extends Command
{
    protected $signature = 'app:metadata-headers';
    protected $description = 'Remove metadata headers from markdown files';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        $docsPath = resource_path('docs');
        $this->removeHeadersFromDirectory($docsPath);
        $this->info('Metadata headers removed from all markdown files.');

        return 0;
    }

    private function removeHeadersFromDirectory($directory)
    {
        $items = File::allFiles($directory);

        foreach ($items as $item) {
            if ($item->getExtension() === 'md') {
                $this->removeHeaderFromFile($item->getRealPath());
            }
        }

        $subdirectories = File::directories($directory);
        foreach ($subdirectories as $subdirectory) {
            $this->removeHeadersFromDirectory($subdirectory);
        }
    }

    private function removeHeaderFromFile($filePath)
    {
        $content = File::get($filePath);
        $content = preg_replace('/^---[\s\S]+?---\n/', '', $content);
        File::put($filePath, $content);
        $this->info("Removed metadata header from: $filePath");
    }
}
