<?php

namespace App\Http\Controllers\Nova;

use App\Console\Commands\GenerateDailyQuest;
use App\Http\Controllers\Controller;
use App\Services\AI\AIContentEnhancer;
use App\Services\AI\AIImageGenerationService;
use App\Services\AI\AIBadgeCompositionService;
use App\Services\AI\QuestContextAnalyzer;
use App\Services\AI\ApexFusionKnowledgeBase;
use App\Services\QuestService;
use Illuminate\Http\Request;

class QuestGenerationController extends Controller
{
    public function index()
    {
        return view('nova.quest-generation');
    }

    public function generate(Request $request)
    {
        try {
            $command = new GenerateDailyQuest(
                app(AIContentEnhancer::class),
                app(AIImageGenerationService::class),
                app(AIBadgeCompositionService::class),
                app(QuestService::class),
                app(QuestContextAnalyzer::class),
                app(ApexFusionKnowledgeBase::class)
            );

            // Build command options
            $options = [];
            
            if ($request->template) {
                $options['--template'] = $request->template;
            }
            
            if ($request->difficulty) {
                $options['--difficulty'] = $request->difficulty;
            }
            
            if ($request->points) {
                $options['--points'] = $request->points;
            }
            
            if ($request->theme) {
                $options['--theme'] = $request->theme;
            }
            
            if ($request->text) {
                $options['--text'] = true;
            }
            
            if ($request->badge) {
                $options['--badge'] = true;
            }
            
            if ($request->cover) {
                $options['--cover'] = true;
            }
            
            if ($request->all) {
                $options['--all'] = true;
            }
            
            if ($request->force) {
                $options['--force'] = true;
            }

            // Execute command programmatically
            $command->setLaravel(app());
            
            // Set command options
            $command->input = new \Symfony\Component\Console\Input\ArrayInput($options);
            $command->output = new \Symfony\Component\Console\Output\BufferedOutput();
            
            $exitCode = $command->handle();
            
            if ($exitCode === 0) {
                return response()->json([
                    'success' => true,
                    'message' => 'Daily quest generated successfully!'
                ]);
            } else {
                return response()->json([
                    'success' => false,
                    'message' => 'Failed to generate daily quest. Check logs for details.'
                ], 500);
            }

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'Error: ' . $e->getMessage()
            ], 500);
        }
    }
} 