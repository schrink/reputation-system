<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;

class GenerateDocsIndexes extends Command
{
    protected $signature = 'app:docs-index';
    protected $description = 'Generate index.md files for documentation';

    public function __construct()
    {
        parent::__construct();
    }

    public function handle()
    {
        $docsPath = resource_path('docs');
        $versions = File::directories($docsPath);

        foreach ($versions as $versionPath) {
            $version = basename($versionPath);
            $indexContent = $this->generateIndexContent($versionPath, $version);
            File::put("$versionPath/index.md", $indexContent);
            $this->info("Generated index.md for version $version");
        }

        return 0;
    }

    private function generateIndexContent($versionPath, $version)
    {
        $indexContent = "";
        $directories = File::directories($versionPath);

        foreach ($directories as $directoryPath) {
            $folderName = basename($directoryPath);
            $indexContent .= "- ## " . ucfirst($folderName) . "\n";

            $files = File::files($directoryPath);
            foreach ($files as $file) {
                $fileName = pathinfo($file, PATHINFO_FILENAME);
                $indexContent .= "    - [" . ucfirst($fileName) . "](/{{route}}/{{version}}/$folderName/$fileName)\n";
            }

            $indexContent .= "\n";
        }

        return $indexContent;
    }
}
