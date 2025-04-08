<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ManageHal8Docs extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'hal8:docs {action? : Action to perform (add/list/clear)} {file? : File to add}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Manage documentation files for HAL8 computer assistant';

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $action = $this->argument('action') ?? $this->choice(
            'What action would you like to perform?',
            ['add', 'list', 'clear'],
            0
        );

        $docsDirectory = storage_path('app/apex_docs');
        
        // Create the docs directory if it doesn't exist
        if (!file_exists($docsDirectory)) {
            mkdir($docsDirectory, 0755, true);
            file_put_contents($docsDirectory . '/README.txt', "Place your Apex Fusion documentation files in this directory.\nThey will be used to provide HAL8 with knowledge about the project.");
        }

        switch ($action) {
            case 'add':
                $this->addDocumentation($docsDirectory);
                break;
            case 'list':
                $this->listDocumentation($docsDirectory);
                break;
            case 'clear':
                $this->clearDocumentation($docsDirectory);
                break;
            default:
                $this->error("Unknown action: $action");
                return 1;
        }

        return 0;
    }

    /**
     * Add documentation file
     */
    private function addDocumentation($docsDirectory)
    {
        $file = $this->argument('file');
        
        if (!$file) {
            $file = $this->ask('Enter the path to the documentation file to add');
        }
        
        if (!file_exists($file)) {
            $this->error("File not found: $file");
            return;
        }
        
        // Copy the file to the docs directory
        $filename = basename($file);
        copy($file, $docsDirectory . '/' . $filename);
        
        $this->info("File added to HAL8 documentation: $filename");
        $this->generateSummary($docsDirectory);
    }

    /**
     * List documentation files
     */
    private function listDocumentation($docsDirectory)
    {
        $files = glob($docsDirectory . '/*.{txt,md,html}', GLOB_BRACE);
        
        if (empty($files)) {
            $this->info('No documentation files found.');
            return;
        }
        
        $this->info('HAL8 Documentation Files:');
        $totalSize = 0;
        
        $rows = [];
        foreach ($files as $file) {
            $size = filesize($file);
            $totalSize += $size;
            $rows[] = [
                basename($file),
                number_format($size / 1024, 2) . ' KB',
                date('Y-m-d H:i:s', filemtime($file))
            ];
        }
        
        $this->table(['Filename', 'Size', 'Last Modified'], $rows);
        $this->info('Total Size: ' . number_format($totalSize / 1024, 2) . ' KB');
    }

    /**
     * Clear documentation files
     */
    private function clearDocumentation($docsDirectory)
    {
        if (!$this->confirm('Are you sure you want to remove all documentation files?')) {
            $this->info('Operation cancelled.');
            return;
        }
        
        $files = glob($docsDirectory . '/*.{txt,md,html}', GLOB_BRACE);
        
        foreach ($files as $file) {
            if (basename($file) !== 'README.txt') {
                unlink($file);
            }
        }
        
        $this->info('All documentation files have been removed.');
        
        // Re-create the README file
        file_put_contents($docsDirectory . '/README.txt', "Place your Apex Fusion documentation files in this directory.\nThey will be used to provide HAL8 with knowledge about the project.");
    }

    /**
     * Generate a summary file of all documentation
     */
    private function generateSummary($docsDirectory)
    {
        $files = glob($docsDirectory . '/*.{txt,md,html}', GLOB_BRACE);
        
        if (count($files) <= 1) {
            return; // No need for a summary with 0 or 1 files
        }
        
        $summary = "# HAL8 Documentation Summary\n\n";
        $summary .= "This file contains a summary of all documentation available to HAL8.\n\n";
        
        foreach ($files as $file) {
            if (basename($file) === 'README.txt' || basename($file) === '_SUMMARY.md') {
                continue;
            }
            
            $content = file_get_contents($file);
            $preview = substr($content, 0, 200);
            $preview = str_replace("\n", " ", $preview);
            $preview = trim($preview) . '...';
            
            $summary .= "## " . basename($file) . "\n\n";
            $summary .= "Preview: " . $preview . "\n\n";
        }
        
        file_put_contents($docsDirectory . '/_SUMMARY.md', $summary);
    }
}
