<?php

namespace App\Services\AI;

use App\Models\Quest;
use App\Models\QuestStep;
use App\RepScore\Verification\Factories\ActionVerificationHandlerFactory;
use App\RepScore\Verification\Factories\FormVerificationHandlerFactory;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use ReflectionClass;

class QuestContextAnalyzer
{
    private string $verificationApiUrl;

    public function __construct()
    {
        $this->verificationApiUrl = config('services.verification.base_url');
    }

    /**
     * Get comprehensive context for AI quest generation
     */
    public function getQuestGenerationContext(): array
    {
        $context = [
            'available_verification_scripts' => $this->getAvailableVerificationScripts(),
            'laravel_verification_handlers' => $this->getLaravelVerificationHandlers(),
            'combined_verification_catalog' => $this->getCombinedVerificationCatalog(),
            'existing_quest_patterns' => $this->analyzeExistingQuestPatterns(),
            'layout_examples' => $this->getLayoutExamples(),
            'verification_script_usage' => $this->getVerificationScriptUsage(),
            'quest_difficulty_analysis' => $this->analyzeQuestDifficulty(),
            'recommendations' => $this->generateRecommendations()
        ];

        return $context;
    }

    /**
     * Get all available verification scripts from API with their parameters
     */
    public function getAvailableVerificationScripts(): array
    {
        $cacheKey = 'api_verification_scripts_context';
        
        return Cache::remember($cacheKey, now()->addMinutes(30), function () {
            try {
                $response = Http::get($this->verificationApiUrl . '/api/scripts');
                
                if ($response->successful()) {
                    $data = $response->json();
                    
                    // Process and enhance script data for AI consumption
                    $enhancedScripts = [];
                    foreach ($data['scripts'] as $script) {
                        // Skip ExampleVerification - it's just a template/example
                        if ($script['name'] === 'ExampleVerification') {
                            continue;
                        }
                        
                        $enhancedScripts[] = [
                            'source' => 'api',
                            'name' => $script['name'],
                            'description' => $script['description'],
                            'parameters' => $script['parameters'] ?? [],
                            'use_cases' => $this->inferUseCasesFromDescription($script['description']),
                            'difficulty_level' => $this->inferDifficultyFromParameters($script['parameters'] ?? []),
                            'quest_types' => $this->inferQuestTypesFromName($script['name']),
                            'layout_recommendation' => $this->recommendLayoutForScript($script['name']),
                            'script_params_template' => $this->generateScriptParamsTemplate($script['name'], $script['parameters'] ?? [])
                        ];
                    }
                    
                    return $enhancedScripts;
                }
                
                Log::warning('Failed to fetch verification scripts from API', ['status' => $response->status()]);
                return [];
                
            } catch (\Exception $e) {
                Log::error('Error fetching verification scripts from API', ['error' => $e->getMessage()]);
                return [];
            }
        });
    }

    /**
     * Get Laravel verification handlers from factory mappings
     */
    public function getLaravelVerificationHandlers(): array
    {
        $cacheKey = 'laravel_verification_handlers_context';
        
        return Cache::remember($cacheKey, now()->addMinutes(60), function () {
            $handlers = [];
            
            // Get Action handlers
            $actionHandlers = $this->extractFactoryMappings(ActionVerificationHandlerFactory::class);
            foreach ($actionHandlers as $scriptPath => $handlerClass) {
                $handlers[] = [
                    'source' => 'laravel',
                    'type' => 'action',
                    'name' => $scriptPath,
                    'handler_class' => $handlerClass,
                    'description' => $this->getHandlerDescription($handlerClass),
                    'use_cases' => $this->inferUseCasesFromHandler($handlerClass),
                    'difficulty_level' => $this->inferDifficultyFromHandler($handlerClass),
                    'quest_types' => $this->inferQuestTypesFromName($scriptPath),
                    'layout_recommendation' => 'execute_action',
                    'script_params_template' => $this->generateActionScriptParamsTemplate($scriptPath)
                ];
            }
            
            // Get Form handlers
            $formHandlers = $this->extractFactoryMappings(FormVerificationHandlerFactory::class);
            foreach ($formHandlers as $scriptPath => $handlerClass) {
                $handlers[] = [
                    'source' => 'laravel',
                    'type' => 'form',
                    'name' => $scriptPath,
                    'handler_class' => $handlerClass,
                    'description' => $this->getHandlerDescription($handlerClass),
                    'use_cases' => $this->inferUseCasesFromHandler($handlerClass),
                    'difficulty_level' => $this->inferDifficultyFromHandler($handlerClass),
                    'quest_types' => $this->inferQuestTypesFromName($scriptPath),
                    'layout_recommendation' => 'input_fields',
                    'script_params_template' => $this->generateFormScriptParamsTemplate($scriptPath)
                ];
            }
            
            return $handlers;
        });
    }

    /**
     * Combine API and Laravel verifications into unified catalog
     */
    public function getCombinedVerificationCatalog(): array
    {
        $apiScripts = $this->getAvailableVerificationScripts();
        $laravelHandlers = $this->getLaravelVerificationHandlers();
        
        $combined = array_merge($apiScripts, $laravelHandlers);
        
        // Sort by difficulty level and name
        usort($combined, function($a, $b) {
            if ($a['difficulty_level'] === $b['difficulty_level']) {
                return strcmp($a['name'], $b['name']);
            }
            return $a['difficulty_level'] <=> $b['difficulty_level'];
        });
        
        return $combined;
    }

    /**
     * Extract factory mappings using reflection
     */
    private function extractFactoryMappings(string $factoryClass): array
    {
        try {
            $factory = new $factoryClass();
            $reflection = new ReflectionClass($factory);
            
            // Look for make method
            $makeMethod = $reflection->getMethod('make');
            $methodBody = $this->getMethodBody($makeMethod, $factoryClass);
            
            // Extract mappings array from method body
            return $this->parseMappingsFromMethodBody($methodBody);
            
        } catch (\Exception $e) {
            Log::error("Error extracting factory mappings from {$factoryClass}", ['error' => $e->getMessage()]);
            return [];
        }
    }

    /**
     * Get method body for parsing (simplified approach)
     */
    private function getMethodBody($method, $factoryClass): string
    {
        $filename = $method->getFileName();
        $startLine = $method->getStartLine();
        $endLine = $method->getEndLine();
        
        if (!$filename || !$startLine || !$endLine) {
            return '';
        }
        
        $lines = file($filename);
        $methodLines = array_slice($lines, $startLine - 1, $endLine - $startLine + 1);
        
        return implode('', $methodLines);
    }

    /**
     * Parse mappings from method body (simplified regex approach)
     */
    private function parseMappingsFromMethodBody(string $methodBody): array
    {
        $mappings = [];
        
        // Look for array patterns like 'script_name' => Handler::class
        preg_match('/\$mappings\s*=\s*\[(.*?)\];/s', $methodBody, $matches);
        
        if (isset($matches[1])) {
            $mappingContent = $matches[1];
            
            // Extract individual mappings
            preg_match_all("/'([^']+)'\s*=>\s*([^,\n]+)/", $mappingContent, $mappingMatches, PREG_SET_ORDER);
            
            foreach ($mappingMatches as $match) {
                $scriptPath = $match[1];
                $handlerClass = trim($match[2]);
                
                // Clean up handler class name
                $handlerClass = str_replace('::class', '', $handlerClass);
                $handlerClass = trim($handlerClass);
                
                $mappings[$scriptPath] = $handlerClass;
            }
        }
        
        return $mappings;
    }

    /**
     * Infer use cases from description
     */
    private function inferUseCasesFromDescription(string $description): array
    {
        $useCases = [];
        
        // Look for keywords in description
        $keywords = [
            'twitter' => ['social_media', 'engagement'],
            'telegram' => ['community', 'messaging'],
            'discord' => ['community', 'gaming'],
            'wallet' => ['blockchain', 'ownership'],
            'prime' => ['prime_network', 'staking'],
            'delegation' => ['staking', 'governance'],
            'pool' => ['pool_operator', 'staking'],
            'balance' => ['token_holding', 'verification'],
            'transaction' => ['blockchain', 'activity'],
            'metadata' => ['validation', 'technical'],
            'youtube' => ['content', 'educational'],
            'openai' => ['ai', 'content_analysis'],
            'image' => ['visual', 'verification']
        ];
        
        $description = strtolower($description);
        
        foreach ($keywords as $keyword => $cases) {
            if (strpos($description, $keyword) !== false) {
                $useCases = array_merge($useCases, $cases);
            }
        }
        
        return array_unique($useCases ?: ['general']);
    }

    /**
     * Infer difficulty from parameters
     */
    private function inferDifficultyFromParameters(array $parameters): int
    {
        $difficulty = 1;
        
        // More parameters = higher difficulty
        if (count($parameters) >= 4) {
            $difficulty += 2;
        } elseif (count($parameters) >= 2) {
            $difficulty += 1;
        }
        
        // Check for complex parameter types
        foreach ($parameters as $param) {
            if (isset($param['type']) && $param['type'] === 'object') {
                $difficulty += 1;
            }
            if (isset($param['required']) && $param['required']) {
                $difficulty += 0.5;
            }
        }
        
        return min((int) $difficulty, 5);
    }

    /**
     * Infer quest types from script name
     */
    private function inferQuestTypesFromName(string $scriptName): array
    {
        $types = [];
        
        $patterns = [
            'wallet' => ['Wallet', 'Balance', 'Address'],
            'social' => ['Twitter', 'Telegram', 'Discord', 'Youtube'],
            'staking' => ['Delegation', 'Pool', 'Stake'],
            'technical' => ['Metadata', 'Performance', 'Registration'],
            'blockchain' => ['Tx', 'Transaction', 'Nexus', 'Prime'],
            'ai' => ['OpenAI', 'Query', 'Image'],
            'community' => ['Group', 'Follow', 'Subscribe']
        ];
        
        foreach ($patterns as $type => $keywords) {
            foreach ($keywords as $keyword) {
                if (stripos($scriptName, $keyword) !== false) {
                    $types[] = $type;
                }
            }
        }
        
        return array_unique($types ?: ['general']);
    }

    /**
     * Recommend layout for script based on whether it requires user input
     */
    private function recommendLayoutForScript(string $scriptName): string
    {
        // Scripts that use quiz layout
        $quizScripts = [
            'apex_fusion_basics_quiz',        // Apex Fusion fundamentals
            'nexus_evm_quiz',                 // Nexus EVM chain quiz
            'prime_blockchain_quiz',          // Prime blockchain quiz
            'vector_blockchain_quiz',         // Vector blockchain quiz
            'apex_staking_quiz',              // Apex Fusion staking quiz
            'apex_wallet_security_quiz',      // Apex wallet security quiz
            'apex_defi_quiz',                 // Apex DeFi ecosystem quiz
        ];

        // Scripts that use display_text layout
        $displayTextScripts = [
            'apex_fusion_introduction',       // Introduction to Apex Fusion
            'nexus_overview',                 // Overview of Nexus chain
            'prime_features',                 // Prime blockchain features
            'vector_capabilities',            // Vector blockchain capabilities
            'staking_explanation',            // Staking concept explanation
            'wallet_security_tips',           // Wallet security best practices
        ];

        // Scripts that use watch_video layout
        $watchVideoScripts = [
            'apex_fusion_intro_video',        // Intro video to Apex Fusion
            'nexus_tutorial_video',           // Nexus tutorial video
            'staking_guide_video',            // Staking guide video
            'wallet_setup_video',             // Wallet setup video
            'defi_basics_video',              // DeFi basics video
        ];

        // Scripts that use image verification
        $imageVerificationScripts = [
            'screenshot_verification',        // Screenshot verification
            'wallet_screenshot_verification', // Wallet screenshot verification
            'staking_screenshot_verification', // Staking screenshot verification
            'transaction_screenshot_verification', // Transaction screenshot verification
        ];
        
        // Scripts that require user input (input_fields)
        $inputFieldsScripts = [
            // Form-based verifications where user enters data
            'developer_portal_account',       // User enters email, username
            'PoolRegistrationVerification',   // User enters ticker, pool name
            'PoolMetadataVerification',       // User enters metadata URL, ticker
            'tweet_verification',             // User enters tweet URL
            'faucet_verification',            // User enters address, network
            'evm_wallet_verification',        // User enters address, signature
            'utxo_wallet_verification',       // User enters address, signature
            'event_code_verifier',            // User enters voucher code
            'MetadataValidation',             // User enters metadata URL
        ];
        
        // Scripts that use hardcoded values (execute_action)
        $executeActionScripts = [
            // API scripts with automated parameters
            'WalletVerification',             // Uses connected wallet
            'PrimeBalanceCheck',              // Uses connected wallet + hardcoded balance
            'PrimeDelegationCheck',           // Uses connected wallet
            'TxNumNexusVerification',         // Uses connected wallet + hardcoded threshold
            'PoolPerformanceVerification',    // Uses connected pool + hardcoded thresholds
            'PoolTotalBlocksVerification',    // Uses connected pool + hardcoded thresholds
            'TelegramGroupVerification',      // Uses connected Telegram + hardcoded group
            'TwitterFollowVerification',      // Uses connected Twitter + hardcoded account
            'TwitterLikeRetweetVerification', // Uses connected Twitter + hardcoded posts
            'DiscordJoinVerification',        // Uses connected Discord + hardcoded server
            'YoutubeSubscriptionVerification', // Uses connected YouTube + hardcoded channel
            
            // Laravel handlers with automated logic
            'streak_verification',            // Uses hardcoded streak number
            'referral_verification',          // Uses hardcoded referral count
        ];
        
        // Check for specific script types
        if (in_array($scriptName, $quizScripts)) {
            return 'quiz';
        }
        
        if (in_array($scriptName, $displayTextScripts)) {
            return 'display_text';
        }
        
        if (in_array($scriptName, $watchVideoScripts)) {
            return 'watch_video';
        }
        
        if (in_array($scriptName, $imageVerificationScripts)) {
            return 'input_fields'; // Image verification uses input fields for URL/upload
        }
        
        if (in_array($scriptName, $inputFieldsScripts)) {
            return 'input_fields';
        }
        
        if (in_array($scriptName, $executeActionScripts)) {
            return 'execute_action';
        }
        
        // Fallback logic based on script name patterns
        if (stripos($scriptName, 'quiz') !== false) {
            return 'quiz';
        }
        
        if (stripos($scriptName, 'introduction') !== false || 
            stripos($scriptName, 'explanation') !== false ||
            stripos($scriptName, 'overview') !== false ||
            stripos($scriptName, 'features') !== false ||
            stripos($scriptName, 'tips') !== false) {
            return 'display_text';
        }
        
        if (stripos($scriptName, 'video') !== false) {
            return 'watch_video';
        }
        
        if (stripos($scriptName, 'screenshot') !== false ||
            stripos($scriptName, 'image') !== false) {
            return 'input_fields';
        }
        
        if (stripos($scriptName, 'metadata') !== false || 
            stripos($scriptName, 'registration') !== false ||
            stripos($scriptName, 'portal') !== false ||
            stripos($scriptName, 'code') !== false ||
            stripos($scriptName, 'faucet') !== false ||
            stripos($scriptName, 'tweet') !== false) {
            return 'input_fields';
        }
        
        // Default to execute_action for verification scripts
        return 'execute_action';
    }

    /**
     * Generate script params template for API script
     */
    private function generateScriptParamsTemplate(string $scriptName, array $parameters): array
    {
        $layout = $this->recommendLayoutForScript($scriptName);
        
        $template = [
            [
                'layout' => $layout,
                'key' => 'auto_generated_' . md5($scriptName),
                'attributes' => []
            ]
        ];
        
        if ($layout === 'quiz') {
            return $this->generateQuizScriptParams($scriptName);
        } elseif ($layout === 'display_text') {
            return $this->generateDisplayTextScriptParams($scriptName);
        } elseif ($layout === 'watch_video') {
            return $this->generateWatchVideoScriptParams($scriptName);
        } elseif ($layout === 'execute_action') {
            $template[0]['attributes'] = [
                'action_name' => $this->generateActionName($scriptName),
                'description' => $this->generateActionDescription($scriptName),
                'parameters' => $this->generateParametersFromApiParams($parameters, $scriptName)
            ];
        } elseif ($layout === 'input_fields') {
            // Check if it's an image verification script
            if (stripos($scriptName, 'screenshot') !== false || stripos($scriptName, 'image') !== false) {
                return $this->generateImageVerificationScriptParams($scriptName);
            } else {
                $template[0]['attributes'] = [
                    'description' => $this->generateFormDescription($scriptName),
                    'fields' => $this->generateFieldsFromApiParams($parameters, $scriptName)
                ];
            }
        }
        
        return $template;
    }

    /**
     * Generate action script params template
     */
    private function generateActionScriptParamsTemplate(string $scriptPath): array
    {
        return [
            [
                'layout' => 'execute_action',
                'key' => 'action_' . md5($scriptPath),
                'attributes' => [
                    'action_name' => $this->generateActionName($scriptPath),
                    'description' => $this->generateActionDescription($scriptPath),
                    'parameters' => []
                ]
            ]
        ];
    }

    /**
     * Generate form script params template
     */
    private function generateFormScriptParamsTemplate(string $scriptPath): array
    {
        return [
            [
                'layout' => 'input_fields',
                'key' => 'form_' . md5($scriptPath),
                'attributes' => [
                    'description' => $this->generateFormDescription($scriptPath),
                    'fields' => $this->generateDefaultFields($scriptPath)
                ]
            ]
        ];
    }

    /**
     * Generate action name from script name
     */
    private function generateActionName(string $scriptName): string
    {
        // Convert camelCase/PascalCase to readable format
        $readable = preg_replace('/([A-Z])/', ' $1', $scriptName);
        $readable = trim($readable);
        
        // Remove common suffixes
        $readable = str_replace(['Verification', 'Check', 'Script'], '', $readable);
        $readable = trim($readable);
        
        return $readable ?: 'Verify Action';
    }

    /**
     * Generate action description from script name
     */
    private function generateActionDescription(string $scriptName): string
    {
        $actionName = $this->generateActionName($scriptName);
        return "Click to verify {$actionName}";
    }

    /**
     * Generate form description from script name
     */
    private function generateFormDescription(string $scriptName): string
    {
        $actionName = $this->generateActionName($scriptName);
        return "Please provide information for {$actionName}";
    }

    /**
     * Generate parameters from API parameters with script-specific values
     */
    private function generateParametersFromApiParams(array $apiParams, string $scriptName): array
    {
        $parameters = [];
        
        foreach ($apiParams as $param) {
            $parameters[] = [
                'key' => 'param_' . md5($param['name']),
                'layout' => 'field',
                'attributes' => [
                    'key' => $param['name'],
                    'value' => $this->generateDefaultValueForParam($param['name'], $param['type'], $scriptName)
                ]
            ];
        }
        
        return $parameters;
    }

    /**
     * Generate fields from API parameters with script-specific configurations
     */
    private function generateFieldsFromApiParams(array $apiParams, string $scriptName): array
    {
        $fields = [];
        
        foreach ($apiParams as $param) {
            $fields[] = [
                'key' => 'field_' . md5($param['name']),
                'layout' => 'field',
                'attributes' => [
                    'key' => $param['name'],
                    'label' => $this->generateLabelForParam($param['name'], $scriptName),
                    'type' => $this->mapApiTypeToFieldType($param['type']),
                    'required' => $param['required'] ?? false,
                    'description' => $param['description'] ?? $this->generateDescriptionForParam($param['name'], $scriptName),
                    'placeholder' => $this->generatePlaceholderForParam($param['name'], $scriptName)
                ]
            ];
        }
        
        return $fields;
    }

    /**
     * Generate default fields for Laravel handlers
     */
    private function generateDefaultFields(string $scriptPath): array
    {
        return [
            [
                'key' => 'field_' . md5($scriptPath),
                'layout' => 'field',
                'attributes' => [
                    'key' => 'verification_input',
                    'label' => 'Verification Input',
                    'type' => 'text',
                    'required' => true,
                    'description' => 'Please provide the required verification information'
                ]
            ]
        ];
    }

    /**
     * Map API parameter type to field type
     */
    private function mapApiTypeToFieldType(string $apiType): string
    {
        $mapping = [
            'string' => 'text',
            'number' => 'number',
            'boolean' => 'checkbox',
            'object' => 'textarea',
            'array' => 'textarea'
        ];
        
        return $mapping[$apiType] ?? 'text';
    }

    /**
     * Get handler description from class name
     */
    private function getHandlerDescription(string $handlerClass): string
    {
        // Extract description from class name
        $className = class_basename($handlerClass);
        $description = str_replace(['Handler', 'Verification'], '', $className);
        
        // Convert camelCase to readable
        $description = preg_replace('/([A-Z])/', ' $1', $description);
        $description = trim($description);
        
        return $description ?: 'Laravel verification handler';
    }

    /**
     * Infer use cases from handler class
     */
    private function inferUseCasesFromHandler(string $handlerClass): array
    {
        return $this->inferUseCasesFromDescription($handlerClass);
    }

    /**
     * Infer difficulty from handler class
     */
    private function inferDifficultyFromHandler(string $handlerClass): int
    {
        // Laravel handlers are generally simpler
        $className = class_basename($handlerClass);
        
        if (stripos($className, 'Pool') !== false || stripos($className, 'Metadata') !== false) {
            return 3;
        }
        
        if (stripos($className, 'Wallet') !== false || stripos($className, 'Balance') !== false) {
            return 2;
        }
        
        return 1;
    }

    /**
     * Generate recommendations based on analysis
     */
    private function generateRecommendations(): array
    {
        $allScripts = $this->getCombinedVerificationCatalog();
        
        $recommendations = [
            'easy_quests' => [],
            'medium_quests' => [],
            'hard_quests' => [],
            'popular_scripts' => [],
            'underutilized_scripts' => []
        ];
        
        foreach ($allScripts as $script) {
            $difficulty = $script['difficulty_level'];
            
            if ($difficulty <= 2) {
                $recommendations['easy_quests'][] = $script['name'];
            } elseif ($difficulty <= 3) {
                $recommendations['medium_quests'][] = $script['name'];
            } else {
                $recommendations['hard_quests'][] = $script['name'];
            }
        }
        
        return $recommendations;
    }

    /**
     * Analyze existing quest patterns to understand common structures
     */
    public function analyzeExistingQuestPatterns(): array
    {
        $quests = Quest::with(['steps', 'questType'])
            ->take(20)
            ->get();

        $patterns = [
            'common_quest_structures' => [],
            'step_sequences' => [],
            'verification_types' => [],
            'script_param_patterns' => []
        ];

        foreach ($quests as $quest) {
            // Analyze quest structure
            $structure = [
                'name' => $quest->name,
                'description_length' => strlen($quest->description ?? ''),
                'step_count' => $quest->steps->count(),
                'has_badge' => !empty($quest->badge_name),
                'quest_type' => $quest->questType->name ?? 'Unknown',
                'steps' => []
            ];

            foreach ($quest->steps as $step) {
                $stepData = [
                    'name' => $step->name,
                    'validation_type' => $step->validation_type,
                    'script_path' => $step->script_path,
                    'layout_type' => $this->extractLayoutType($step->script_params),
                    'has_parameters' => !empty($step->script_params)
                ];
                
                $structure['steps'][] = $stepData;
                
                // Collect verification types
                if ($step->validation_type) {
                    $patterns['verification_types'][$step->validation_type] = 
                        ($patterns['verification_types'][$step->validation_type] ?? 0) + 1;
                }
                
                // Collect script param patterns
                if ($step->script_params) {
                    $layout = $this->extractLayoutType($step->script_params);
                    if ($layout) {
                        $patterns['script_param_patterns'][$layout] = 
                            ($patterns['script_param_patterns'][$layout] ?? 0) + 1;
                    }
                }
            }

            $patterns['common_quest_structures'][] = $structure;
        }

        return $patterns;
    }

    /**
     * Get examples of different layout types used in quest steps
     */
    public function getLayoutExamples(): array
    {
        $examples = [];
        
        $steps = QuestStep::whereNotNull('script_params')
            ->with('quest:id,name')
            ->get();

        foreach ($steps as $step) {
            $layout = $this->extractLayoutType($step->script_params);
            if ($layout && !isset($examples[$layout])) {
                $examples[$layout] = [
                    'layout_type' => $layout,
                    'validation_type' => $step->validation_type,
                    'script_path' => $step->script_path,
                    'example_structure' => $step->script_params,
                    'quest_name' => $step->quest->name ?? 'Unknown',
                    'step_name' => $step->name
                ];
            }
        }

        return $examples;
    }

    /**
     * Analyze how verification scripts are currently used
     */
    public function getVerificationScriptUsage(): array
    {
        $usage = [];
        
        $steps = QuestStep::whereNotNull('script_path')
            ->with('quest:id,name')
            ->get();

        foreach ($steps as $step) {
            $scriptPath = $step->script_path;
            
            if (!isset($usage[$scriptPath])) {
                $usage[$scriptPath] = [
                    'script_name' => $scriptPath,
                    'usage_count' => 0,
                    'common_layouts' => [],
                    'example_quest_names' => [],
                    'typical_parameters' => []
                ];
            }
            
            $usage[$scriptPath]['usage_count']++;
            $usage[$scriptPath]['example_quest_names'][] = $step->quest->name ?? 'Unknown';
            
            $layout = $this->extractLayoutType($step->script_params);
            if ($layout) {
                $usage[$scriptPath]['common_layouts'][$layout] = 
                    ($usage[$scriptPath]['common_layouts'][$layout] ?? 0) + 1;
            }
            
            if ($step->script_params) {
                $usage[$scriptPath]['typical_parameters'][] = $step->script_params;
            }
        }

        return $usage;
    }

    /**
     * Analyze quest difficulty patterns
     */
    public function analyzeQuestDifficulty(): array
    {
        $quests = Quest::with(['steps', 'questActivities'])
            ->get();

        $analysis = [
            'difficulty_by_step_count' => [],
            'difficulty_by_verification_type' => [],
            'difficulty_by_points' => [],
            'recommendations' => []
        ];

        foreach ($quests as $quest) {
            $stepCount = $quest->steps->count();
            $totalPoints = $quest->questActivities->sum('pivot.weight');
            
            $difficulty = $this->calculateDifficultyLevel($stepCount, $totalPoints, $quest->steps);
            
            $analysis['difficulty_by_step_count'][$stepCount] = $difficulty;
            $analysis['difficulty_by_points'][$totalPoints] = $difficulty;
            
            foreach ($quest->steps as $step) {
                $analysis['difficulty_by_verification_type'][$step->validation_type] = 
                    ($analysis['difficulty_by_verification_type'][$step->validation_type] ?? 0) + 1;
            }
        }

        return $analysis;
    }

    /**
     * Extract layout type from script_params
     */
    private function extractLayoutType($scriptParams): ?string
    {
        if (!$scriptParams || !is_array($scriptParams)) {
            return null;
        }

        // Handle different script_params structures
        if (isset($scriptParams['layout'])) {
            return $scriptParams['layout'];
        }
        
        if (isset($scriptParams[0]['layout'])) {
            return $scriptParams[0]['layout'];
        }

        return null;
    }

    /**
     * Calculate difficulty level based on various factors
     */
    private function calculateDifficultyLevel(int $stepCount, int $totalPoints, $steps): int
    {
        $difficulty = 1;
        
        // Factor in step count
        if ($stepCount >= 5) {
            $difficulty += 2;
        } elseif ($stepCount >= 3) {
            $difficulty += 1;
        }
        
        // Factor in point value
        if ($totalPoints >= 2000) {
            $difficulty += 2;
        } elseif ($totalPoints >= 1000) {
            $difficulty += 1;
        }
        
        // Factor in verification complexity
        $combinedCatalog = $this->getCombinedVerificationCatalog();
        $scriptDifficulties = [];
        
        foreach ($combinedCatalog as $script) {
            $scriptDifficulties[$script['name']] = $script['difficulty_level'];
        }
        
        foreach ($steps as $step) {
            if ($step->script_path && isset($scriptDifficulties[$step->script_path])) {
                $scriptDifficulty = $scriptDifficulties[$step->script_path];
                if ($scriptDifficulty >= 4) {
                    $difficulty += 1;
                }
            }
        }
        
        return min($difficulty, 5); // Cap at 5
    }

    /**
     * Create semantic verification sequences based on quest themes
     */
    public function createSemanticVerificationSequences(string $template, int $difficulty = 1): array
    {
        $sequences = [
            'wallet' => [
                'beginner' => [
                    ['script' => 'apex_fusion_introduction', 'description' => 'Learn about Apex Fusion'],
                    ['script' => 'apex_wallet_security_quiz', 'description' => 'Test your wallet security knowledge'],
                    ['script' => 'WalletVerification', 'description' => 'Connect and verify your wallet']
                ],
                'intermediate' => [
                    ['script' => 'wallet_setup_video', 'description' => 'Watch wallet setup tutorial'],
                    ['script' => 'prime_blockchain_quiz', 'description' => 'Test your Prime blockchain knowledge'],
                    ['script' => 'WalletVerification', 'description' => 'Connect and verify your wallet'],
                    ['script' => 'wallet_screenshot_verification', 'description' => 'Provide wallet screenshot']
                ],
                'advanced' => [
                    ['script' => 'apex_defi_quiz', 'description' => 'Test your DeFi knowledge'],
                    ['script' => 'WalletVerification', 'description' => 'Connect and verify your wallet'],
                    ['script' => 'PrimeBalanceCheck', 'description' => 'Maintain significant balance'],
                    ['script' => 'PrimeDelegationCheck', 'description' => 'Delegate to a stake pool']
                ]
            ],
            'social' => [
                'beginner' => [
                    ['script' => 'apex_fusion_intro_video', 'description' => 'Watch Apex Fusion introduction'],
                    ['script' => 'apex_fusion_basics_quiz', 'description' => 'Test your blockchain basics'],
                    ['script' => 'TelegramGroupVerification', 'description' => 'Join our Telegram group']
                ],
                'intermediate' => [
                    ['script' => 'nexus_overview', 'description' => 'Learn about Nexus chain'],
                    ['script' => 'nexus_evm_quiz', 'description' => 'Test your Nexus EVM knowledge'],
                    ['script' => 'TelegramGroupVerification', 'description' => 'Join our Telegram group'],
                    ['script' => 'TwitterFollowVerification', 'description' => 'Follow us on Twitter']
                ],
                'advanced' => [
                    ['script' => 'defi_basics_video', 'description' => 'Watch DeFi basics tutorial'],
                    ['script' => 'apex_defi_quiz', 'description' => 'Test your DeFi understanding'],
                    ['script' => 'TelegramGroupVerification', 'description' => 'Join our Telegram group'],
                    ['script' => 'TwitterFollowVerification', 'description' => 'Follow us on Twitter'],
                    ['script' => 'TwitterLikeRetweetVerification', 'description' => 'Engage with our posts']
                ]
            ],
            'staking' => [
                'beginner' => [
                    ['script' => 'staking_explanation', 'description' => 'Learn about staking concepts'],
                    ['script' => 'apex_staking_quiz', 'description' => 'Test your staking knowledge'],
                    ['script' => 'PoolRegistrationVerification', 'description' => 'Register your stake pool']
                ],
                'intermediate' => [
                    ['script' => 'staking_guide_video', 'description' => 'Watch staking guide'],
                    ['script' => 'apex_staking_quiz', 'description' => 'Test your staking concepts'],
                    ['script' => 'PoolRegistrationVerification', 'description' => 'Register your stake pool'],
                    ['script' => 'staking_screenshot_verification', 'description' => 'Provide staking screenshot']
                ],
                'advanced' => [
                    ['script' => 'prime_features', 'description' => 'Learn about Prime features'],
                    ['script' => 'prime_blockchain_quiz', 'description' => 'Test your Prime blockchain knowledge'],
                    ['script' => 'PoolRegistrationVerification', 'description' => 'Register your stake pool'],
                    ['script' => 'PoolMetadataVerification', 'description' => 'Setup comprehensive pool metadata'],
                    ['script' => 'PoolPerformanceVerification', 'description' => 'Maintain excellent performance']
                ]
            ],
            'technical' => [
                'beginner' => [
                    ['script' => 'nexus_overview', 'description' => 'Learn about Nexus EVM'],
                    ['script' => 'nexus_evm_quiz', 'description' => 'Test your Nexus basics'],
                    ['script' => 'developer_portal_account', 'description' => 'Create developer account']
                ],
                'intermediate' => [
                    ['script' => 'nexus_tutorial_video', 'description' => 'Watch Nexus tutorial'],
                    ['script' => 'nexus_evm_quiz', 'description' => 'Test your smart contract knowledge'],
                    ['script' => 'developer_portal_account', 'description' => 'Create developer account'],
                    ['script' => 'faucet_verification', 'description' => 'Use testnet faucet']
                ],
                'advanced' => [
                    ['script' => 'vector_capabilities', 'description' => 'Learn about Vector blockchain'],
                    ['script' => 'vector_blockchain_quiz', 'description' => 'Test your Vector knowledge'],
                    ['script' => 'developer_portal_account', 'description' => 'Create developer account'],
                    ['script' => 'faucet_verification', 'description' => 'Use testnet faucet'],
                    ['script' => 'transaction_screenshot_verification', 'description' => 'Provide transaction screenshot']
                ]
            ],
            'general' => [
                'beginner' => [
                    ['script' => 'apex_fusion_introduction', 'description' => 'Welcome to Apex Fusion'],
                    ['script' => 'apex_fusion_basics_quiz', 'description' => 'Test your blockchain knowledge'],
                    ['script' => 'WalletVerification', 'description' => 'Connect your wallet']
                ],
                'intermediate' => [
                    ['script' => 'apex_fusion_intro_video', 'description' => 'Watch introduction video'],
                    ['script' => 'apex_wallet_security_quiz', 'description' => 'Test your wallet security knowledge'],
                    ['script' => 'WalletVerification', 'description' => 'Connect your wallet'],
                    ['script' => 'TelegramGroupVerification', 'description' => 'Join our community']
                ],
                'advanced' => [
                    ['script' => 'prime_features', 'description' => 'Learn about Prime features'],
                    ['script' => 'apex_defi_quiz', 'description' => 'Test your DeFi understanding'],
                    ['script' => 'WalletVerification', 'description' => 'Connect your wallet'],
                    ['script' => 'TelegramGroupVerification', 'description' => 'Join our community'],
                    ['script' => 'TwitterFollowVerification', 'description' => 'Follow us on social media'],
                    ['script' => 'streak_verification', 'description' => 'Maintain daily login streak']
                ]
            ]
        ];

        $difficultyLevels = ['beginner', 'intermediate', 'advanced'];
        $difficultyLevel = $difficultyLevels[min($difficulty - 1, 2)];
        
        return $sequences[$template][$difficultyLevel] ?? $sequences['general']['beginner'];
    }

    /**
     * Generate proper script_params for each verification script
     */
    public function generateScriptParamsForSequence(array $sequence): array
    {
        $scriptParams = [];
        
        foreach ($sequence as $index => $step) {
            $scriptName = $step['script'];
            $params = $this->generateScriptParamsTemplate($scriptName, $this->getScriptParameters($scriptName));
            $scriptParams[$index] = $params;
        }
        
        return $scriptParams;
    }

    /**
     * Get script parameters for a specific script
     */
    private function getScriptParameters(string $scriptName): array
    {
        $apiScripts = $this->getAvailableVerificationScripts();
        
        // Find in API scripts
        foreach ($apiScripts as $script) {
            if ($script['name'] === $scriptName) {
                return $script['parameters'];
            }
        }
        
        // For Laravel handlers, return appropriate parameters
        $laravelParams = [
            'developer_portal_account' => [
                ['name' => 'email', 'type' => 'string', 'required' => true],
                ['name' => 'username', 'type' => 'string', 'required' => true]
            ],
            'PoolRegistrationVerification' => [
                ['name' => 'ticker', 'type' => 'string', 'required' => true],
                ['name' => 'pool_name', 'type' => 'string', 'required' => true]
            ],
            'tweet_verification' => [
                ['name' => 'tweet_url', 'type' => 'string', 'required' => true]
            ],
            'faucet_verification' => [
                ['name' => 'address', 'type' => 'string', 'required' => true],
                ['name' => 'network', 'type' => 'string', 'required' => false]
            ],
            'evm_wallet_verification' => [
                ['name' => 'address', 'type' => 'string', 'required' => true],
                ['name' => 'signature', 'type' => 'string', 'required' => true]
            ],
            'utxo_wallet_verification' => [
                ['name' => 'address', 'type' => 'string', 'required' => true],
                ['name' => 'signature', 'type' => 'object', 'required' => true]
            ],
            'event_code_verifier' => [
                ['name' => 'voucher_code', 'type' => 'string', 'required' => true],
                ['name' => 'code_value', 'type' => 'string', 'required' => true]
            ],
            'streak_verification' => [
                ['name' => 'streak_number', 'type' => 'number', 'required' => true]
            ],
            'referral_verification' => [
                ['name' => 'referrals_number', 'type' => 'number', 'required' => true]
            ]
        ];
        
        return $laravelParams[$scriptName] ?? [];
    }

    /**
     * Generate default values for common parameters
     */
    private function generateDefaultValueForParam(string $paramName, string $type, string $scriptName): string
    {
        $defaults = [
            // Common API parameters
            'minimumBalance' => '1000000', // 1 ADA in lovelace
            'thresholdMissedPct' => '5',
            'minProducedBlocks' => '1',
            'historyEpochs' => '1',
            'network' => 'mainnet',
            'minTxThreshold' => '5',
            'noPosts' => '3',
            'isTestnet' => 'false',
            'isStakingAddress' => 'false',
            
            // Laravel-specific parameters
            'streak_number' => '7',
            'referrals_number' => '3',
            
            // Social media parameters
            'botToken' => env('TELEGRAM_TOKEN', ''),
            'chatId' => env('TELEGRAM_CHAT_ID', ''),
            'bearerToken' => env('TWITTER_BEARER_TOKEN', ''),
            'apexTwitterId' => env('APEX_TWITTER_ID', ''),
            'apexChannelId' => env('APEX_YOUTUBE_CHANNEL_ID', ''),
            'apiKey' => env('YOUTUBE_API_KEY', ''),
            'serverId' => env('DISCORD_SERVER_ID', ''),
        ];
        
        if (isset($defaults[$paramName])) {
            return $defaults[$paramName];
        }
        
        // Type-based defaults
        switch ($type) {
            case 'number':
                return '1';
            case 'boolean':
                return 'false';
            case 'object':
                return '{}';
            case 'array':
                return '[]';
            default:
                return '';
        }
    }

    /**
     * Generate user-friendly labels for parameters
     */
    private function generateLabelForParam(string $paramName, string $scriptName): string
    {
        $labels = [
            'minimumBalance' => 'Minimum Balance (lovelace)',
            'thresholdMissedPct' => 'Allowed Missed Blocks (%)',
            'minProducedBlocks' => 'Minimum Produced Blocks',
            'historyEpochs' => 'History Epochs',
            'network' => 'Network',
            'minTxThreshold' => 'Minimum Transactions',
            'noPosts' => 'Required Posts',
            'isTestnet' => 'Use Testnet',
            'isStakingAddress' => 'Is Staking Address',
            'poolBech32' => 'Pool ID (Bech32)',
            'address' => 'Wallet Address',
            'walletAddress' => 'Wallet Address',
            'signature' => 'Signature',
            'meta_url' => 'Metadata URL',
            'question' => 'Question',
            'text' => 'Text Content',
            'imageUrl' => 'Image URL',
            'ticker' => 'Pool Ticker',
            'pool_name' => 'Pool Name',
            'tweet_url' => 'Tweet URL',
            'voucher_code' => 'Voucher Code',
            'code_value' => 'Code Value',
            'streak_number' => 'Required Streak Days',
            'referrals_number' => 'Required Referrals',
            'email' => 'Email Address',
            'username' => 'Username',
        ];
        
        return $labels[$paramName] ?? ucfirst(str_replace('_', ' ', $paramName));
    }

    /**
     * Generate descriptions for parameters
     */
    private function generateDescriptionForParam(string $paramName, string $scriptName): string
    {
        $descriptions = [
            'minimumBalance' => 'Minimum balance required in lovelace (1 ADA = 1,000,000 lovelace)',
            'thresholdMissedPct' => 'Percentage of blocks allowed to be missed',
            'minProducedBlocks' => 'Minimum number of blocks that must be produced',
            'network' => 'Blockchain network (mainnet or testnet)',
            'minTxThreshold' => 'Minimum number of transactions required',
            'address' => 'Your wallet address',
            'ticker' => 'Your stake pool ticker symbol',
            'tweet_url' => 'URL of the tweet to verify',
            'voucher_code' => 'The voucher code you received',
            'streak_number' => 'Number of consecutive days required',
            'referrals_number' => 'Number of successful referrals required',
        ];
        
        return $descriptions[$paramName] ?? "Enter your {$paramName}";
    }

    /**
     * Generate placeholders for parameters
     */
    private function generatePlaceholderForParam(string $paramName, string $scriptName): string
    {
        $placeholders = [
            'address' => 'addr1...',
            'walletAddress' => 'addr1...',
            'poolBech32' => 'pool1...',
            'ticker' => 'APEX',
            'pool_name' => 'My Stake Pool',
            'tweet_url' => 'https://twitter.com/user/status/...',
            'email' => 'user@example.com',
            'username' => 'myusername',
            'meta_url' => 'https://my-pool.com/metadata.json',
            'question' => 'What do you see in this image?',
            'text' => 'Enter text to analyze...',
            'imageUrl' => 'https://example.com/image.jpg',
            'voucher_code' => 'QUEST2024',
            'minimumBalance' => '1000000',
            'thresholdMissedPct' => '5',
            'minProducedBlocks' => '1',
            'minTxThreshold' => '5',
            'noPosts' => '3',
            'streak_number' => '7',
            'referrals_number' => '3',
        ];
        
        return $placeholders[$paramName] ?? '';
    }

    /**
     * Get quest uniqueness context to avoid repetitive quests
     */
    public function getQuestUniquenessContext(): array
    {
        $cacheKey = 'quest_uniqueness_context';
        
        return Cache::remember($cacheKey, now()->addHours(6), function () {
            // Get recent quests (last 30 days)
            $recentQuests = Quest::where('created_at', '>=', now()->subDays(30))
                ->select('id', 'name', 'description', 'badge_name', 'created_at')
                ->with(['steps:id,quest_id,name,script_path'])
                ->orderBy('created_at', 'desc')
                ->limit(50)
                ->get();
            
            // Analyze patterns
            $patterns = [
                'used_names' => $recentQuests->pluck('name')->toArray(),
                'used_badge_names' => $recentQuests->pluck('badge_name')->filter()->toArray(),
                'script_combinations' => [],
                'template_frequency' => [],
                'recent_themes' => []
            ];
            
            foreach ($recentQuests as $quest) {
                // Track script combinations
                $scripts = $quest->steps->pluck('script_path')->filter()->toArray();
                if (!empty($scripts)) {
                    $sortedScripts = $scripts;
                    sort($sortedScripts);
                    $combination = implode(',', $sortedScripts);
                    $patterns['script_combinations'][] = $combination;
                }
                
                // Extract themes from names and descriptions
                $themes = $this->extractThemes($quest->name . ' ' . $quest->description);
                $patterns['recent_themes'] = array_merge($patterns['recent_themes'], $themes);
            }
            
            // Count frequencies
            $patterns['script_combinations'] = array_count_values($patterns['script_combinations']);
            $patterns['recent_themes'] = array_count_values($patterns['recent_themes']);
            
            return $patterns;
        });
    }

    /**
     * Extract themes from quest text
     */
    private function extractThemes(string $text): array
    {
        $themes = [];
        $text = strtolower($text);
        
        $themeKeywords = [
            'wallet' => ['wallet', 'balance', 'payment', 'address', 'crypto'],
            'staking' => ['stake', 'delegation', 'pool', 'validator', 'rewards'],
            'social' => ['twitter', 'telegram', 'discord', 'youtube', 'social', 'community'],
            'technical' => ['developer', 'code', 'api', 'technical', 'programming'],
            'adventure' => ['quest', 'journey', 'adventure', 'explore', 'discover'],
            'mastery' => ['master', 'expert', 'skilled', 'advanced', 'proficient'],
            'blockchain' => ['blockchain', 'crypto', 'defi', 'web3', 'decentralized'],
            'achievement' => ['achievement', 'badge', 'reward', 'milestone', 'success']
        ];
        
        foreach ($themeKeywords as $theme => $keywords) {
            foreach ($keywords as $keyword) {
                if (strpos($text, $keyword) !== false) {
                    $themes[] = $theme;
                    break;
                }
            }
        }
        
        return array_unique($themes);
    }

    /**
     * Generate diverse verification sequences avoiding recent patterns
     */
    public function createDiverseVerificationSequences(string $template, int $difficulty): array
    {
        $uniquenessContext = $this->getQuestUniquenessContext();
        $baseSequences = $this->createSemanticVerificationSequences($template, $difficulty);
        
        // Check if this exact combination was used recently
        $currentCombination = implode(',', array_map(function($step) {
            return $step['script'];
        }, $baseSequences));
        
        // If combination was used recently, try to create variation
        if (isset($uniquenessContext['script_combinations'][$currentCombination]) && 
            $uniquenessContext['script_combinations'][$currentCombination] > 1) {
            
            return $this->createAlternativeSequence($template, $difficulty, $uniquenessContext);
        }
        
        return $baseSequences;
    }

    /**
     * Create alternative verification sequence to avoid repetition
     */
    private function createAlternativeSequence(string $template, int $difficulty, array $uniquenessContext): array
    {
        // Get all possible sequences for this template
        $allSequences = [
            'wallet' => [
                'basic' => [
                    ['script' => 'wallet_security_quiz', 'description' => 'Test wallet security knowledge'],
                    ['script' => 'WalletVerification', 'description' => 'Connect and verify your wallet'],
                    ['script' => 'PrimeBalanceCheck', 'description' => 'Check wallet balance']
                ],
                'intermediate' => [
                    ['script' => 'blockchain_knowledge_quiz', 'description' => 'Test blockchain fundamentals'],
                    ['script' => 'WalletVerification', 'description' => 'Connect and verify your wallet'],
                    ['script' => 'PrimeBalanceCheck', 'description' => 'Maintain minimum balance'],
                    ['script' => 'faucet_verification', 'description' => 'Use testnet faucet']
                ],
                'advanced' => [
                    ['script' => 'defi_fundamentals_quiz', 'description' => 'Test DeFi knowledge'],
                    ['script' => 'WalletVerification', 'description' => 'Connect and verify your wallet'],
                    ['script' => 'evm_wallet_verification', 'description' => 'Verify EVM wallet'],
                    ['script' => 'TxNumNexusVerification', 'description' => 'Execute complex transactions']
                ]
            ],
            'social' => [
                'basic' => [
                    ['script' => 'blockchain_knowledge_quiz', 'description' => 'Test blockchain basics'],
                    ['script' => 'TelegramGroupVerification', 'description' => 'Join our Telegram group'],
                    ['script' => 'tweet_verification', 'description' => 'Share a tweet about us']
                ],
                'intermediate' => [
                    ['script' => 'defi_fundamentals_quiz', 'description' => 'Test DeFi understanding'],
                    ['script' => 'DiscordJoinVerification', 'description' => 'Join our Discord server'],
                    ['script' => 'YoutubeSubscriptionVerification', 'description' => 'Subscribe to our channel']
                ],
                'advanced' => [
                    ['script' => 'smart_contract_quiz', 'description' => 'Test smart contract knowledge'],
                    ['script' => 'TelegramGroupVerification', 'description' => 'Join our Telegram group'],
                    ['script' => 'TwitterFollowVerification', 'description' => 'Follow us on Twitter'],
                    ['script' => 'TwitterLikeRetweetVerification', 'description' => 'Engage with our posts'],
                    ['script' => 'DiscordJoinVerification', 'description' => 'Join our Discord server']
                ]
            ],
            'staking' => [
                'basic' => [
                    ['script' => 'staking_knowledge_quiz', 'description' => 'Test staking knowledge'],
                    ['script' => 'PoolRegistrationVerification', 'description' => 'Register your stake pool'],
                    ['script' => 'PrimeDelegationCheck', 'description' => 'Delegate to demonstrate understanding']
                ],
                'intermediate' => [
                    ['script' => 'blockchain_knowledge_quiz', 'description' => 'Test blockchain fundamentals'],
                    ['script' => 'PoolRegistrationVerification', 'description' => 'Register your stake pool'],
                    ['script' => 'PoolMetadataVerification', 'description' => 'Setup proper pool metadata'],
                    ['script' => 'MetadataValidation', 'description' => 'Validate metadata standards']
                ],
                'advanced' => [
                    ['script' => 'staking_knowledge_quiz', 'description' => 'Test advanced staking concepts'],
                    ['script' => 'PoolRegistrationVerification', 'description' => 'Register your stake pool'],
                    ['script' => 'PoolMetadataVerification', 'description' => 'Setup comprehensive metadata'],
                    ['script' => 'PoolPerformanceVerification', 'description' => 'Maintain excellent performance']
                ]
            ],
            'technical' => [
                'basic' => [
                    ['script' => 'blockchain_knowledge_quiz', 'description' => 'Test blockchain basics'],
                    ['script' => 'developer_portal_account', 'description' => 'Create developer account'],
                    ['script' => 'OpenAIQueryScript', 'description' => 'Analyze blockchain concepts']
                ],
                'intermediate' => [
                    ['script' => 'smart_contract_quiz', 'description' => 'Test smart contract knowledge'],
                    ['script' => 'developer_portal_account', 'description' => 'Create developer account'],
                    ['script' => 'evm_wallet_verification', 'description' => 'Verify EVM wallet'],
                    ['script' => 'OpenAIImageQueryScript', 'description' => 'Analyze blockchain diagrams']
                ],
                'advanced' => [
                    ['script' => 'defi_fundamentals_quiz', 'description' => 'Test DeFi expertise'],
                    ['script' => 'developer_portal_account', 'description' => 'Create developer account'],
                    ['script' => 'evm_wallet_verification', 'description' => 'Verify EVM wallet'],
                    ['script' => 'utxo_wallet_verification', 'description' => 'Verify UTXO wallet'],
                    ['script' => 'MetadataValidation', 'description' => 'Validate technical metadata']
                ]
            ]
        ];
        
        // Select alternative based on difficulty
        $variants = $allSequences[$template] ?? $allSequences['wallet'];
        $difficultyLevel = $difficulty <= 2 ? 'basic' : ($difficulty <= 3 ? 'intermediate' : 'advanced');
        
        // Try different variant if available
        $variantKeys = array_keys($variants);
        $currentVariantIndex = array_search($difficultyLevel, $variantKeys);
        $alternativeIndex = ($currentVariantIndex + 1) % count($variantKeys);
        $alternativeVariant = $variantKeys[$alternativeIndex];
        
        return array_slice($variants[$alternativeVariant], 0, min($difficulty + 1, count($variants[$alternativeVariant])));
    }

    /**
     * Generate quiz script params template
     */
    private function generateQuizScriptParams(string $scriptName): array
    {
        $quizzes = [
            'apex_fusion_basics_quiz' => [
                'description' => 'Test your knowledge of Apex Fusion and its ecosystem',
                'questions' => [
                    [
                        'question' => 'What is Apex Fusion?',
                        'answers' => [
                            'A decentralized social network',
                            'A cryptocurrency exchange',
                            'A blockchain platform',
                            'A gaming platform'
                        ],
                        'correct' => 0
                    ],
                    [
                        'question' => 'What is Nexus?',
                        'answers' => [
                            'A blockchain network',
                            'A cryptocurrency',
                            'A mining algorithm',
                            'A wallet application'
                        ],
                        'correct' => 0
                    ],
                    [
                        'question' => 'What is Prime?',
                        'answers' => [
                            'A blockchain network',
                            'A cryptocurrency',
                            'A mining algorithm',
                            'A wallet application'
                        ],
                        'correct' => 0
                    ]
                ]
            ],
            'nexus_evm_quiz' => [
                'description' => 'Test your knowledge of the Nexus EVM chain',
                'questions' => [
                    [
                        'question' => 'What is the main purpose of the Nexus EVM chain?',
                        'answers' => [
                            'To provide a bridge for Ethereum applications',
                            'To mine cryptocurrency',
                            'To create a new blockchain',
                            'To run a social network'
                        ],
                        'correct' => 0
                    ],
                    [
                        'question' => 'What is a smart contract?',
                        'answers' => [
                            'A legal document',
                            'Self-executing contract with terms in code',
                            'A type of cryptocurrency',
                            'A mining algorithm'
                        ],
                        'correct' => 1
                    ],
                    [
                        'question' => 'What is gas in smart contracts?',
                        'answers' => [
                            'A type of fuel',
                            'The fee for executing transactions',
                            'A programming language',
                            'A wallet type'
                        ],
                        'correct' => 1
                    ]
                ]
            ],
            'prime_blockchain_quiz' => [
                'description' => 'Test your knowledge of the Prime blockchain',
                'questions' => [
                    [
                        'question' => 'What is the Prime blockchain?',
                        'answers' => [
                            'A decentralized social network',
                            'A cryptocurrency',
                            'A blockchain platform',
                            'A gaming platform'
                        ],
                        'correct' => 0
                    ],
                    [
                        'question' => 'What is a transaction?',
                        'answers' => [
                            'A transfer of funds',
                            'A block on the blockchain',
                            'A type of cryptocurrency',
                            'A mining algorithm'
                        ],
                        'correct' => 0
                    ],
                    [
                        'question' => 'What is a block?',
                        'answers' => [
                            'A transfer of funds',
                            'A unit of data on the blockchain',
                            'A type of cryptocurrency',
                            'A mining algorithm'
                        ],
                        'correct' => 1
                    ]
                ]
            ],
            'vector_blockchain_quiz' => [
                'description' => 'Test your knowledge of the Vector blockchain',
                'questions' => [
                    [
                        'question' => 'What is Vector?',
                        'answers' => [
                            'A decentralized social network',
                            'A cryptocurrency',
                            'A blockchain platform',
                            'A gaming platform'
                        ],
                        'correct' => 0
                    ],
                    [
                        'question' => 'What is a node?',
                        'answers' => [
                            'A computer that participates in the network',
                            'A type of cryptocurrency',
                            'A mining algorithm',
                            'A wallet application'
                        ],
                        'correct' => 0
                    ],
                    [
                        'question' => 'What is a validator?',
                        'answers' => [
                            'A computer that validates transactions',
                            'A type of cryptocurrency',
                            'A mining algorithm',
                            'A wallet application'
                        ],
                        'correct' => 1
                    ]
                ]
            ],
            'apex_staking_quiz' => [
                'description' => 'Test your understanding of staking in blockchain',
                'questions' => [
                    [
                        'question' => 'What is staking?',
                        'answers' => [
                            'Mining with GPUs',
                            'Locking tokens to secure the network',
                            'Trading cryptocurrencies',
                            'Creating new blockchains'
                        ],
                        'correct' => 1
                    ],
                    [
                        'question' => 'What is a stake pool?',
                        'answers' => [
                            'A place to buy tokens',
                            'A group of validators working together',
                            'A mining facility',
                            'A cryptocurrency exchange'
                        ],
                        'correct' => 1
                    ],
                    [
                        'question' => 'What happens when you delegate your stake?',
                        'answers' => [
                            'You lose your tokens',
                            'You give voting power to a pool operator',
                            'You must run your own node',
                            'You cannot earn rewards'
                        ],
                        'correct' => 1
                    ]
                ]
            ],
            'apex_wallet_security_quiz' => [
                'description' => 'Test your knowledge of wallet security best practices',
                'questions' => [
                    [
                        'question' => 'What is a private key?',
                        'answers' => [
                            'Your wallet address',
                            'Secret key that controls your funds',
                            'Your username',
                            'A public identifier'
                        ],
                        'correct' => 1
                    ],
                    [
                        'question' => 'What is a seed phrase?',
                        'answers' => [
                            'A password for websites',
                            'A set of words to recover your wallet',
                            'Your email address',
                            'A type of cryptocurrency'
                        ],
                        'correct' => 1
                    ],
                    [
                        'question' => 'How should you store your seed phrase?',
                        'answers' => [
                            'Take a screenshot',
                            'Write it on paper and store securely',
                            'Save it in email drafts',
                            'Share it with friends'
                        ],
                        'correct' => 1
                    ]
                ]
            ],
            'apex_defi_quiz' => [
                'description' => 'Test your understanding of DeFi concepts in Apex Fusion',
                'questions' => [
                    [
                        'question' => 'What does DeFi stand for?',
                        'answers' => [
                            'Digital Finance',
                            'Decentralized Finance',
                            'Distributed Finance',
                            'Deferred Finance'
                        ],
                        'correct' => 1
                    ],
                    [
                        'question' => 'What is yield farming?',
                        'answers' => [
                            'Growing vegetables',
                            'Earning rewards by providing liquidity',
                            'Mining cryptocurrencies',
                            'Selling tokens'
                        ],
                        'correct' => 1
                    ],
                    [
                        'question' => 'What is a liquidity pool?',
                        'answers' => [
                            'A place to store water',
                            'A collection of funds locked in a smart contract',
                            'A type of cryptocurrency',
                            'A mining pool'
                        ],
                        'correct' => 1
                    ]
                ]
            ]
        ];
        
        $quizData = $quizzes[$scriptName] ?? $quizzes['apex_fusion_basics_quiz'];
        
        return [
            [
                'layout' => 'quiz',
                'key' => 'quiz_' . md5($scriptName),
                'attributes' => [
                    'description' => $quizData['description'],
                    'questions' => $this->formatQuizQuestions($quizData['questions'])
                ]
            ]
        ];
    }

    /**
     * Generate display text script params
     */
    private function generateDisplayTextScriptParams(string $scriptName): array
    {
        $displayTexts = [
            'apex_fusion_introduction' => [
                'description' => 'Welcome to Apex Fusion - the next generation blockchain platform that combines the best of DeFi, social features, and cutting-edge technology.',
                'info' => 'Apex Fusion consists of three main chains: Prime (main chain), Nexus (EVM-compatible), and Vector (high-performance).'
            ],
            'nexus_overview' => [
                'description' => 'Nexus is Apex Fusion\'s EVM-compatible blockchain that allows you to run Ethereum smart contracts and DApps seamlessly.',
                'info' => 'With Nexus, you can use familiar tools like MetaMask and deploy Solidity contracts with lower fees and faster transactions.'
            ],
            'prime_features' => [
                'description' => 'Prime is the main blockchain of Apex Fusion, featuring native staking, governance, and cross-chain interoperability.',
                'info' => 'Prime uses a Proof-of-Stake consensus mechanism and supports delegation to stake pools for passive income.'
            ],
            'vector_capabilities' => [
                'description' => 'Vector is designed for high-performance applications requiring fast transaction processing and low latency.',
                'info' => 'Vector is perfect for gaming, real-time applications, and high-frequency trading scenarios.'
            ],
            'staking_explanation' => [
                'description' => 'Staking in Apex Fusion allows you to earn rewards by participating in network security. You can either run your own validator or delegate to existing stake pools.',
                'info' => 'Staking rewards are distributed based on your stake amount and the performance of your chosen validator.'
            ],
            'wallet_security_tips' => [
                'description' => 'Protecting your wallet is crucial in the blockchain world. Always keep your private keys secure and never share them with anyone.',
                'info' => 'Use hardware wallets for large amounts, enable 2FA where possible, and regularly backup your seed phrase in a secure location.'
            ]
        ];
        
        $displayData = $displayTexts[$scriptName] ?? $displayTexts['apex_fusion_introduction'];
        
        return [
            [
                'layout' => 'display_text',
                'key' => 'display_' . md5($scriptName),
                'attributes' => [
                    'description' => $displayData['description'],
                    'info' => $displayData['info']
                ]
            ]
        ];
    }

    /**
     * Generate watch video script params
     */
    private function generateWatchVideoScriptParams(string $scriptName): array
    {
        $videos = [
            'apex_fusion_intro_video' => [
                'description' => 'Watch this comprehensive introduction to Apex Fusion and learn about our ecosystem.',
                'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ' // Replace with actual video
            ],
            'nexus_tutorial_video' => [
                'description' => 'Learn how to use the Nexus EVM chain and deploy your first smart contract.',
                'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ' // Replace with actual video
            ],
            'staking_guide_video' => [
                'description' => 'Complete guide to staking in Apex Fusion - from setup to earning rewards.',
                'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ' // Replace with actual video
            ],
            'wallet_setup_video' => [
                'description' => 'Step-by-step guide to setting up your Apex Fusion wallet securely.',
                'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ' // Replace with actual video
            ],
            'defi_basics_video' => [
                'description' => 'Introduction to DeFi concepts and how to use them in Apex Fusion.',
                'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ' // Replace with actual video
            ]
        ];
        
        $videoData = $videos[$scriptName] ?? $videos['apex_fusion_intro_video'];
        
        return [
            [
                'layout' => 'watch_video',
                'key' => 'video_' . md5($scriptName),
                'attributes' => [
                    'description' => $videoData['description'],
                    'video_url' => $videoData['video_url']
                ]
            ]
        ];
    }

    /**
     * Generate image verification script params using OpenAI Vision API
     */
    private function generateImageVerificationScriptParams(string $scriptName): array
    {
        $imageVerifications = [
            'screenshot_verification' => [
                'description' => 'Please provide a screenshot to verify completion of this task.',
                'question' => 'Does this screenshot show the completed task?',
                'fields' => [
                    [
                        'key' => 'imageUrl',
                        'label' => 'Screenshot URL',
                        'type' => 'text',
                        'required' => true,
                        'description' => 'Paste the URL of your screenshot here'
                    ],
                    [
                        'key' => 'question',
                        'label' => 'Verification Question',
                        'type' => 'hidden',
                        'value' => 'Does this screenshot show the completed task?'
                    ]
                ]
            ],
            'wallet_screenshot_verification' => [
                'description' => 'Please provide a screenshot of your wallet showing the required action.',
                'question' => 'Does this screenshot show a wallet with the required balance or transaction?',
                'fields' => [
                    [
                        'key' => 'imageUrl',
                        'label' => 'Wallet Screenshot URL',
                        'type' => 'text',
                        'required' => true,
                        'description' => 'Paste the URL of your wallet screenshot here'
                    ],
                    [
                        'key' => 'question',
                        'label' => 'Verification Question',
                        'type' => 'hidden',
                        'value' => 'Does this screenshot show a wallet with the required balance or transaction?'
                    ]
                ]
            ],
            'staking_screenshot_verification' => [
                'description' => 'Please provide a screenshot showing your staking activity.',
                'question' => 'Does this screenshot show active staking or delegation?',
                'fields' => [
                    [
                        'key' => 'imageUrl',
                        'label' => 'Staking Screenshot URL',
                        'type' => 'text',
                        'required' => true,
                        'description' => 'Paste the URL of your staking screenshot here'
                    ],
                    [
                        'key' => 'question',
                        'label' => 'Verification Question',
                        'type' => 'hidden',
                        'value' => 'Does this screenshot show active staking or delegation?'
                    ]
                ]
            ],
            'transaction_screenshot_verification' => [
                'description' => 'Please provide a screenshot of your transaction confirmation.',
                'question' => 'Does this screenshot show a successful transaction?',
                'fields' => [
                    [
                        'key' => 'imageUrl',
                        'label' => 'Transaction Screenshot URL',
                        'type' => 'text',
                        'required' => true,
                        'description' => 'Paste the URL of your transaction screenshot here'
                    ],
                    [
                        'key' => 'question',
                        'label' => 'Verification Question',
                        'type' => 'hidden',
                        'value' => 'Does this screenshot show a successful transaction?'
                    ]
                ]
            ]
        ];
        
        $verificationData = $imageVerifications[$scriptName] ?? $imageVerifications['screenshot_verification'];
        
        return [
            [
                'layout' => 'input_fields',
                'key' => 'image_verification_' . md5($scriptName),
                'attributes' => [
                    'description' => $verificationData['description'],
                    'fields' => $verificationData['fields']
                ]
            ]
        ];
    }

    /**
     * Format quiz questions for script_params structure
     */
    private function formatQuizQuestions(array $questions): array
    {
        $formatted = [];
        
        foreach ($questions as $index => $question) {
            $questionKey = 'question_' . ($index + 1);
            $answers = [];
            
            foreach ($question['answers'] as $answerIndex => $answerText) {
                $answers[] = [
                    'key' => 'answer_' . ($answerIndex + 1),
                    'layout' => 'answer',
                    'attributes' => [
                        'answer_text' => $answerText,
                        'is_correct' => $answerIndex === $question['correct']
                    ]
                ];
            }
            
            $formatted[] = [
                'key' => $questionKey,
                'layout' => 'question',
                'attributes' => [
                    'question_text' => $question['question'],
                    'answers' => $answers
                ]
            ];
        }
        
        return $formatted;
    }
} 