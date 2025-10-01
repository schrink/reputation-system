<?php

namespace App\Console\Commands;

use App\Models\Quest;
use App\Models\QuestType;
use App\Models\QuestStep;
use App\Models\QuestActivity;
use App\Models\ReputationScoreCategory;
use App\Services\AI\AIContentEnhancer;
use App\Services\AI\AIImageGenerationService;
use App\Services\AI\AIBadgeCompositionService;
use App\Services\AI\QuestContextAnalyzer;
use App\Services\AI\ApexFusionKnowledgeBase;
use App\Services\QuestService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Http;

class GenerateDailyQuest extends Command
{
    protected $signature = 'reputation:quests-generate-daily 
                            {--template= : Use specific template type (wallet|staking|social|technical|general)}
                            {--difficulty= : Set difficulty level (1-5)}
                            {--points= : Set point reward value}
                            {--theme= : Custom theme or topic for the quest (optional)}
                            {--text : Generate AI enhanced text content}
                            {--badge : Generate AI smart badge compositions}
                            {--cover : Generate AI cover images}
                            {--all : Enable all generation modes (text, badge, cover)}
                            {--preview : Generate and preview without saving}
                            {--force : Generate even if today\'s quest already exists}
                            {--no-interactive : Skip interactive prompts and use defaults}';

    protected $description = 'Generate a new daily quest using AI with selective generation modes, dynamic verification scripts, custom themes, and intelligent quest dependencies';

    private AIContentEnhancer $contentEnhancer;
    private AIImageGenerationService $imageGenerator;
    private AIBadgeCompositionService $badgeComposer;
    private QuestService $questService;
    private QuestContextAnalyzer $contextAnalyzer;
    private ApexFusionKnowledgeBase $knowledgeBase;

    public function __construct(
        AIContentEnhancer $contentEnhancer,
        AIImageGenerationService $imageGenerator,
        AIBadgeCompositionService $badgeComposer,
        QuestService $questService,
        QuestContextAnalyzer $contextAnalyzer,
        ApexFusionKnowledgeBase $knowledgeBase
    ) {
        parent::__construct();
        $this->contentEnhancer = $contentEnhancer;
        $this->imageGenerator = $imageGenerator;
        $this->badgeComposer = $badgeComposer;
        $this->questService = $questService;
        $this->contextAnalyzer = $contextAnalyzer;
        $this->knowledgeBase = $knowledgeBase;
    }

    public function handle()
    {
        $this->info('🎯 Starting Dynamic Daily Quest Generation...');

        if (!config('services.openai.api_key')) {
            $this->error('❌ OpenAI API key not configured. Please set OPENAI_API_KEY in your environment.');
            return 1;
        }

        // Get quest generation context
        $this->info('📋 Analyzing available verification scripts and quest patterns...');
        $context = $this->contextAnalyzer->getQuestGenerationContext();
        
        $this->info('📊 Found ' . count($context['combined_verification_catalog']) . ' verification options');
        $this->info('   - API Scripts: ' . count($context['available_verification_scripts']));
        $this->info('   - Laravel Handlers: ' . count($context['laravel_verification_handlers']));

        // Determine generation modes (prompt interactively if nothing provided)
        $modes = $this->getGenerationModes();
        $allowInteractive = $this->input->isInteractive() && !$this->option('no-interactive');
        if (empty($modes) && $allowInteractive) {
            $this->line('');
            $this->info('🧩 Select what to generate (default: all)');
            $choices = ['text' => 'Text', 'badge' => 'Badge', 'cover' => 'Cover'];
            $selected = $this->choice(
                'Generation modes (comma-separated)',
                array_values($choices),
                null,
                null,
                true
            );
            // Map labels back to keys
            $labelToKey = array_flip($choices);
            $modes = array_map(fn($label) => $labelToKey[$label] ?? $label, $selected);
            if (empty($modes)) {
                $modes = ['text', 'badge', 'cover'];
            }
        }
        
        if (empty($modes)) {
            $this->error('❌ Please specify at least one generation mode: --text, --badge, --cover, or --all');
            return 1;
        }

        $this->info('📋 Generation modes: ' . implode(', ', $modes));

        // Check if today's quest already exists
        if (!$this->option('force') && $this->todaysQuestExists()) {
            $this->info('✅ Today\'s quest already exists. Use --force to generate anyway.');
            return 0;
        }

        try {
            // Generate quest data using context
            $questData = $this->generateQuestData($context);
            
            if ($this->option('preview')) {
                $this->showPreview($questData);
                return 0;
            }

            // Create the quest
            $quest = $this->createQuest($questData);
            
            // Generate AI content based on selected modes
            $this->generateQuestContent($quest, $modes);
            
            // Store generation metadata
            $this->storeGenerationMetadata($quest, $questData);

            $this->info("🎉 Successfully generated daily quest: {$quest->name} (ID: {$quest->id})");
            
            // Calculate total points from quest activities (quest_activity_quest.weight)
            $totalPoints = $quest->questActivities()->sum('quest_activity_quest.weight');
            $dependencyCount = $quest->dependencies()->count();
            $this->info("📊 Total Points: {$totalPoints} | Steps: {$quest->steps->count()} | Dependencies: {$dependencyCount}");
            
            // Display verification scripts used
            $this->displayUsedVerificationScripts($quest);
            
            // Show custom theme if used
            if ($questData['metadata']['custom_theme']) {
                $this->info("🎨 Custom theme: {$questData['metadata']['custom_theme']}");
            }
            
            // Show educational structure if used
            if ($questData['educational_structure']) {
                $this->info("🎓 Educational structure: Domain knowledge applied");
                $this->info("📚 Structured learning with introduction, quiz, and practical steps");
            }
            
            return 0;

        } catch (\Exception $e) {
            $this->error("❌ Failed to generate daily quest: " . $e->getMessage());
            Log::error('Daily quest generation failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            return 1;
        }
    }

    /**
     * Check if today's quest already exists
     */
    private function todaysQuestExists(): bool
    {
        $today = now()->format('Y-m-d');
        $todaysQuestId = Cache::get("daily_quest_{$today}");
        
        if ($todaysQuestId && Quest::find($todaysQuestId)) {
            return true;
        }

        return false;
    }

    /**
     * Generate quest data using context analysis
     */
    private function generateQuestData(array $context): array
    {
        $this->info('🤖 Generating quest data with AI and context analysis...');

        // Determine quest parameters
        $template = $this->option('template');
        $difficulty = $this->option('difficulty');
        $points = $this->option('points');
        $customTheme = $this->option('theme');

        // Interactive prompts with sensible defaults if options are missing
        $allowInteractive = $this->input->isInteractive() && !$this->option('no-interactive');
        if ($allowInteractive) {
            if (!$template) {
                $template = $this->choice('Template', ['wallet', 'staking', 'social', 'technical', 'general'], 4);
            }
            if (!$difficulty) {
                $difficulty = (int) $this->anticipate('Difficulty (1-5)', ['1','2','3','4','5'], (string) $this->calculateDifficulty());
                $difficulty = max(1, min(5, (int) $difficulty));
            }
            if (!$points) {
                $defaultPoints = $this->calculatePoints((int) $difficulty);
                $points = (int) $this->anticipate('Total points (optional, press Enter for default)', [], (string) $defaultPoints);
                if (!$points) {
                    $points = $defaultPoints;
                }
            }
            if ($customTheme === null) {
                $themeInput = $this->anticipate('Custom theme (optional)', [], '');
                $customTheme = $themeInput !== '' ? $themeInput : null;
            }
        }

        // Fallback defaults for non-interactive contexts
        $template = $template ?? $this->selectRandomTemplate();
        $difficulty = (int) ($difficulty ?? $this->calculateDifficulty());
        $points = (int) ($points ?? $this->calculatePoints($difficulty));

        // Get existing quests for uniqueness check
        $existingQuests = Quest::select('name', 'description')->limit(50)->get();
        
        // Check if custom theme matches domain knowledge
        $educationalStructure = null;
        if ($customTheme && $this->knowledgeBase->hasConceptInfo($customTheme)) {
            $educationalStructure = $this->knowledgeBase->generateEducationalStructure($customTheme);
            $this->info("🎓 Found domain knowledge for: {$customTheme}");
        }

        // Generate quest using AI with context
        $questContent = $this->generateAIQuestWithContext($template, $difficulty, $points, $existingQuests, $context, $customTheme, $educationalStructure);
        
        // Generate steps using verification scripts (or educational structure if available)
        $steps = $educationalStructure 
            ? $this->generateEducationalQuestSteps($educationalStructure, $template, $difficulty)
            : $this->generateQuestStepsFromContext($questContent, $template, $difficulty, $context);
        
        // Calculate dependencies based on difficulty
        $dependencies = $this->calculateQuestDependencies($template, $difficulty, $existingQuests);

        return [
            'template' => $template,
            'difficulty' => $difficulty,
            'points' => $points,
            'content' => $questContent,
            'steps' => $steps,
            'dependencies' => $dependencies,
            'verification_scripts_used' => $this->getUsedVerificationScripts($steps),
            'educational_structure' => $educationalStructure,
            'metadata' => [
                'generated_date' => now(),
                'ai_generated' => true,
                'template_used' => $template,
                'generation_version' => '2.0',
                'context_analysis_used' => true,
                'total_available_scripts' => count($context['combined_verification_catalog']),
                'custom_theme' => $customTheme,
                'uses_domain_knowledge' => $educationalStructure !== null
            ]
        ];
    }

    /**
     * Generate quest content using AI with context
     */
    private function generateAIQuestWithContext(string $template, int $difficulty, int $points, $existingQuests, array $context, ?string $customTheme = null, ?array $educationalStructure = null): array
    {
        $availableScripts = $this->getScriptsForTemplate($template, $context);
        $scriptNames = array_column($availableScripts, 'name');
        
        // Get uniqueness context to avoid repetitive quests
        $uniquenessContext = $this->contextAnalyzer->getQuestUniquenessContext();
        
        $prompt = $this->buildContextAwareQuestGenerationPrompt($template, $difficulty, $points, $existingQuests, $scriptNames, $uniquenessContext, $customTheme, $educationalStructure);
        
        $response = $this->callOpenAI([
            'model' => 'gpt-4',
            'messages' => [
                ['role' => 'system', 'content' => $this->getContextAwareQuestGenerationSystemPrompt($context)],
                ['role' => 'user', 'content' => $prompt]
            ],
            'max_tokens' => 800,
            'temperature' => 0.8
        ]);

        $content = $response['choices'][0]['message']['content'] ?? '';
        
        // Parse the AI response
        return $this->parseAIQuestResponse($content);
    }

    /**
     * Generate quest steps using verification scripts from context
     */
    private function generateQuestStepsFromContext(array $questContent, string $template, int $difficulty, array $context): array
    {
        $this->info('🔧 Generating quest steps with semantic verification sequences...');
        
        // Use diverse verification sequences to avoid repetitive quests
        $verificationSequence = $this->contextAnalyzer->createDiverseVerificationSequences($template, $difficulty);
        // Filter and rank steps to better match quest name/description
        $verificationSequence = $this->filterAndRankVerificationSequence($verificationSequence, $questContent, $template);
        $scriptParams = $this->contextAnalyzer->generateScriptParamsForSequence($verificationSequence);
        
        $this->info("📋 Using {$template} template with " . count($verificationSequence) . " verification steps");
        
        $steps = [];
        $orderCounter = 0;
        foreach ($verificationSequence as $index => $sequenceStep) {
            $scriptName = $sequenceStep['script'];
            $stepDescription = $sequenceStep['description'];
            
            $validationType = $this->getValidationType(['name' => $scriptName]);

            // Skip purely manual verifications to keep flows automated
            if ($validationType === 'manual') {
                continue;
            }

            $orderCounter++;
            $steps[] = [
                'name' => $this->generateSemanticStepName($scriptName, $stepDescription, $orderCounter),
                'description' => $this->generateSemanticStepDescription($scriptName, $stepDescription, $template),
                'script_path' => $scriptName,
                'validation_type' => $validationType,
                'script_params' => $scriptParams[$index] ?? $this->generateFallbackScriptParams($scriptName),
                'sort_order' => $orderCounter
            ];
        }
        
        return $steps;
    }

    /**
     * Filter and rank verification steps to align with quest content
     */
    private function filterAndRankVerificationSequence(array $sequence, array $questContent, string $template): array
    {
        $text = strtolower(($questContent['name'] ?? '') . ' ' . ($questContent['description'] ?? ''));

        // Keywords per template for stronger alignment
        $templateKeywords = [
            'wallet' => ['wallet', 'balance', 'address', 'transaction', 'delegate', 'stake', 'faucet'],
            'staking' => ['stake', 'delegation', 'pool', 'validator', 'metadata', 'blocks'],
            'social' => ['twitter', 'telegram', 'discord', 'youtube', 'follow', 'retweet', 'subscribe'],
            'technical' => ['developer', 'dapp', 'evm', 'utxo', 'smart contract', 'faucet', 'tutorial'],
            'general' => ['intro', 'learn', 'basics', 'quiz', 'video']
        ];

        $keywords = $templateKeywords[$template] ?? $templateKeywords['general'];

        // Scoring function by keyword and script match
        $scored = [];
        foreach ($sequence as $step) {
            $script = strtolower($step['script']);
            $score = 0;

            foreach ($keywords as $kw) {
                if (strpos($text, $kw) !== false) {
                    // Reward scripts that contain or relate to the keyword
                    if (strpos($script, str_replace(' ', '_', $kw)) !== false || strpos($script, str_replace(' ', '', $kw)) !== false) {
                        $score += 3;
                    } else {
                        $score += 1;
                    }
                }
            }

            // Direct script hints from content text
            $scriptHints = [
                'faucet' => 'faucet_verification',
                'telegram' => 'telegramgroupverification',
                'twitter' => 'twitter',
                'discord' => 'discord',
                'quiz' => 'quiz',
                'video' => 'video',
                'developer' => 'developer_portal_account',
                'evm' => 'evm_wallet_verification',
                'utxo' => 'utxo_wallet_verification',
                'stake' => 'delegation'
            ];
            foreach ($scriptHints as $hint => $needle) {
                if (strpos($text, $hint) !== false && strpos($script, $needle) !== false) {
                    $score += 4;
                }
            }

            $scored[] = ['step' => $step, 'score' => $score];
        }

        // Sort by score desc, keep original order for ties
        usort($scored, function ($a, $b) {
            if ($a['score'] === $b['score']) return 0;
            return $a['score'] > $b['score'] ? -1 : 1;
        });

        // Trim to a reasonable number of steps (3-5 depending on template)
        $maxSteps = in_array($template, ['technical', 'staking']) ? 5 : 4;
        $filtered = array_slice(array_map(function ($item) { return $item['step']; }, $scored), 0, $maxSteps);

        return $filtered;
    }

    /**
     * Generate educational quest steps based on domain knowledge
     */
    private function generateEducationalQuestSteps(array $educationalStructure, string $template, int $difficulty): array
    {
        $this->info('🎓 Generating educational quest steps from domain knowledge...');
        
        $steps = [];
        $stepOrder = 1;
        
        // Step 1: Introduction (display text)
        $conceptInfo = $this->knowledgeBase->getConceptInfo($this->option('theme') ?? $template);
        $conceptName = $conceptInfo['name'] ?? ucfirst($template);
        
        $steps[] = [
            'name' => 'Introduction to ' . $conceptName,
            'description' => $educationalStructure['introduction'],
            'script_path' => 'educational_introduction',
            'validation_type' => 'script',
            'script_params' => [
                [
                    'layout' => 'display_text',
                    'key' => 'introduction_text',
                    'attributes' => [
                        'title' => 'Learn the Basics',
                        'content' => $educationalStructure['introduction'],
                        'key_points' => $educationalStructure['key_points']
                    ]
                ]
            ],
            'sort_order' => $stepOrder++
        ];
        
        // Step 2: Knowledge Quiz
        if (!empty($educationalStructure['quiz_questions'])) {
            $steps[] = [
                'name' => 'Test Your Knowledge',
                'description' => 'Take this quiz to test your understanding of the concepts you just learned.',
                'script_path' => 'educational_quiz',
                'validation_type' => 'quiz',
                'script_params' => [
                    [
                        'layout' => 'quiz',
                        'key' => 'knowledge_quiz',
                        'attributes' => [
                            'description' => 'Test your understanding of the key concepts.',
                            'questions' => $this->formatQuizQuestions($educationalStructure['quiz_questions'])
                        ]
                    ]
                ],
                'sort_order' => $stepOrder++
            ];
        }
        
        // Step 3+: Practical Steps
        foreach ($educationalStructure['practical_steps'] as $index => $practicalStep) {
            $steps[] = [
                'name' => $practicalStep['name'],
                'description' => $practicalStep['description'],
                'script_path' => $practicalStep['verification_script'],
                'validation_type' => $practicalStep['verification_type'],
                'script_params' => $this->generatePracticalStepParams($practicalStep),
                'sort_order' => $stepOrder++
            ];
        }
        
        $this->info("🎓 Generated {$stepOrder} educational steps");
        return $steps;
    }

    /**
     * Format quiz questions for quest step params
     */
    private function formatQuizQuestions(array $quizQuestions): array
    {
        $formattedQuestions = [];
        
        foreach ($quizQuestions as $index => $question) {
            $formattedAnswers = [];
            foreach ($question['answers'] as $answerIndex => $answer) {
                $formattedAnswers[] = [
                    'key' => 'answer_' . ($answerIndex + 1),
                    'layout' => 'answer',
                    'attributes' => [
                        'answer_text' => $answer['text'],
                        'is_correct' => $answer['correct']
                    ]
                ];
            }
            
            $formattedQuestions[] = [
                'key' => 'question_' . ($index + 1),
                'layout' => 'question',
                'attributes' => [
                    'question_text' => $question['question'],
                    'answers' => $formattedAnswers
                ]
            ];
        }
        
        return $formattedQuestions;
    }

    /**
     * Generate script params for practical steps
     */
    private function generatePracticalStepParams(array $practicalStep): array
    {
        if (empty($practicalStep['required_fields'])) {
            return [
                [
                    'layout' => 'execute_action',
                    'key' => 'practical_action',
                    'attributes' => [
                        'action_name' => $practicalStep['name'],
                        'description' => $practicalStep['description'],
                        'parameters' => []
                    ]
                ]
            ];
        }
        
        // Generate form fields for required data
        $fields = [];
        foreach ($practicalStep['required_fields'] as $field) {
            $fields[] = [
                'key' => 'field_' . $field,
                'layout' => 'field',
                'attributes' => [
                    'key' => $field,
                    'label' => $this->formatFieldLabel($field),
                    'type' => $this->determineFieldType($field),
                    'required' => true,
                    'description' => $this->getFieldDescription($field)
                ]
            ];
        }
        
        return [
                [
                    'layout' => 'input_fields',
                'key' => 'practical_verification',
                    'attributes' => [
                    'description' => $practicalStep['description'],
                    'fields' => $fields
                ]
            ]
        ];
    }

    /**
     * Format field label for display
     */
    private function formatFieldLabel(string $field): string
    {
        return ucwords(str_replace('_', ' ', $field));
    }

    /**
     * Determine appropriate field type
     */
    private function determineFieldType(string $field): string
    {
        if (stripos($field, 'address') !== false) {
            return 'text';
        }
        if (stripos($field, 'transaction') !== false || stripos($field, 'id') !== false) {
            return 'text';
        }
        if (stripos($field, 'amount') !== false) {
            return 'number';
        }
        if (stripos($field, 'type') !== false) {
            return 'select';
        }
        
        return 'text';
    }

    /**
     * Get field description
     */
    private function getFieldDescription(string $field): string
    {
        $descriptions = [
            'wallet_address' => 'Enter your wallet address',
            'transaction_id' => 'Enter the transaction ID',
            'sender_address' => 'Enter the sender address',
            'capx_amount' => 'Enter the amount of cAP3X tokens',
            'bridge_transaction_id' => 'Enter the bridge transaction ID',
            'source_address' => 'Enter the source address',
            'destination_address' => 'Enter the destination address',
            'wallet_type' => 'Select your wallet type'
        ];
        
        return $descriptions[$field] ?? 'Enter the required information';
    }

    /**
     * Generate semantic step name based on script and description
     */
    private function generateSemanticStepName(string $scriptName, string $description, int $stepNumber): string
    {
        // Map known scripts to concise action-oriented names
        $nameMap = [
            'nexus_tutorial_video' => 'Watch Nexus Tutorial',
            'nexus_evm_quiz' => 'Pass EVM Quiz',
            'developer_portal_account' => 'Create Developer Account',
            'faucet_verification' => 'Claim Test Tokens',
            'WalletVerification' => 'Connect Wallet',
            'PrimeBalanceCheck' => 'Maintain Minimum Balance',
            'PrimeDelegationCheck' => 'Delegate Stake',
            'TxNumNexusVerification' => 'Make Required Transactions',
            'PoolRegistrationVerification' => 'Register Stake Pool',
            'PoolMetadataVerification' => 'Set Pool Metadata',
            'PoolPerformanceVerification' => 'Show Pool Performance',
            'PoolTotalBlocksVerification' => 'Reach Block Milestone',
            'TelegramGroupVerification' => 'Join Telegram Group',
            'TwitterFollowVerification' => 'Follow on Twitter',
            'TwitterLikeRetweetVerification' => 'Engage on Twitter',
            'DiscordJoinVerification' => 'Join Discord Server',
            'YoutubeSubscriptionVerification' => 'Subscribe on YouTube',
            'evm_wallet_verification' => 'Connect EVM Wallet',
            'utxo_wallet_verification' => 'Connect UTXO Wallet',
            'streak_verification' => 'Maintain Daily Streak',
            'referral_verification' => 'Invite Friends',
            'apex_fusion_introduction' => 'Apex Fusion Intro',
            'apex_fusion_basics_quiz' => 'Basics Quiz',
            'apex_fusion_intro_video' => 'Watch Intro Video',
            'apex_wallet_security_quiz' => 'Wallet Security Quiz',
            'prime_features' => 'Explore Prime Features',
            'apex_defi_quiz' => 'DeFi Quiz',
            'wallet_security_quiz' => 'Wallet Security Quiz',
            'blockchain_knowledge_quiz' => 'Blockchain Basics Quiz',
            'defi_fundamentals_quiz' => 'DeFi Fundamentals Quiz',
            'smart_contract_quiz' => 'Smart Contracts Quiz',
            'vector_capabilities' => 'Explore Vector',
            'vector_blockchain_quiz' => 'Vector Quiz',
            'transaction_screenshot_verification' => 'Submit Transaction Screenshot',
        ];

        if (isset($nameMap[$scriptName])) {
            return $nameMap[$scriptName];
        }

        // Fallback: humanize script name
        $readable = preg_replace('/[_-]+/', ' ', $scriptName);
        $readable = preg_replace('/([a-z])([A-Z])/', '$1 $2', $readable);
        $readable = ucwords(trim($readable));
        return $readable;
    }

    /**
     * Generate semantic step description with context
     */
    private function generateSemanticStepDescription(string $scriptName, string $description, string $template): string
    {
        // Concise, task-focused descriptions (max ~1 sentence)
        $descMap = [
            'nexus_tutorial_video' => 'Watch the official Nexus tutorial from start to finish.',
            'nexus_evm_quiz' => 'Complete the EVM quiz and achieve a passing score.',
            'developer_portal_account' => 'Create your developer portal account and save your credentials.',
            'faucet_verification' => 'Use the testnet faucet to claim tokens to your wallet.',
            'WalletVerification' => 'Connect your wallet to verify ownership.',
            'PrimeBalanceCheck' => 'Ensure your wallet holds at least the required minimum balance.',
            'PrimeDelegationCheck' => 'Delegate stake to a pool and confirm the delegation.',
            'TxNumNexusVerification' => 'Perform the required number of transactions on the network.',
            'PoolRegistrationVerification' => 'Register a stake pool with valid ticker and metadata.',
            'PoolMetadataVerification' => 'Publish valid pool metadata at the configured URL.',
            'PoolPerformanceVerification' => 'Meet the performance threshold for produced blocks.',
            'PoolTotalBlocksVerification' => 'Reach the specified total blocks produced milestone.',
            'TelegramGroupVerification' => 'Join the Telegram group with your linked account.',
            'TwitterFollowVerification' => 'Follow the official account with your linked profile.',
            'TwitterLikeRetweetVerification' => 'Like and retweet the specified post.',
            'DiscordJoinVerification' => 'Join the Discord server with your linked account.',
            'YoutubeSubscriptionVerification' => 'Subscribe to the YouTube channel with your linked account.',
            'evm_wallet_verification' => 'Connect and sign to verify your EVM-compatible wallet.',
            'utxo_wallet_verification' => 'Connect and sign to verify your UTXO wallet.',
            'streak_verification' => 'Maintain the required daily streak and verify today\'s check-in.',
            'referral_verification' => 'Invite the required number of users and verify referrals.',
            'apex_fusion_introduction' => 'Read the introduction to learn how Apex Fusion works.',
            'apex_fusion_basics_quiz' => 'Pass the basics quiz to confirm understanding.',
            'apex_fusion_intro_video' => 'Watch the introduction video completely.',
            'apex_wallet_security_quiz' => 'Pass the wallet security quiz.',
            'prime_features' => 'Review Prime features and note key capabilities.',
            'apex_defi_quiz' => 'Pass the DeFi fundamentals quiz.',
            'wallet_security_quiz' => 'Pass the wallet security quiz.',
            'blockchain_knowledge_quiz' => 'Pass the blockchain knowledge quiz.',
            'defi_fundamentals_quiz' => 'Pass the DeFi fundamentals quiz.',
            'smart_contract_quiz' => 'Pass the smart contracts quiz.',
            'vector_capabilities' => 'Review Vector blockchain capabilities.',
            'vector_blockchain_quiz' => 'Pass the Vector blockchain quiz.',
            'transaction_screenshot_verification' => 'Upload a screenshot that clearly shows the required transaction.',
        ];

        if (isset($descMap[$scriptName])) {
            return $descMap[$scriptName];
        }

        // Fallback: concise instruction based on script name
        $readable = preg_replace('/[_-]+/', ' ', $scriptName);
        $readable = preg_replace('/([a-z])([A-Z])/', '$1 $2', $readable);
        $readable = strtolower(trim($readable));
        return 'Complete: ' . ucfirst($readable) . '.';
    }

    /**
     * Generate fallback script params for scripts without defined parameters
     */
    private function generateFallbackScriptParams(string $scriptName): array
    {
        // Check if it's a quiz script
        if (stripos($scriptName, 'quiz') !== false) {
            return [
                [
                    'layout' => 'quiz',
                    'key' => 'quiz_' . md5($scriptName),
                    'attributes' => [
                        'description' => 'Test your Apex Fusion knowledge with this quiz.',
                        'questions' => [
                            [
                                'key' => 'question_1',
                                'layout' => 'question',
                                'attributes' => [
                                    'question_text' => 'What is Apex Fusion?',
                                    'answers' => [
                                        [
                                            'key' => 'answer_1',
                                            'layout' => 'answer',
                                            'attributes' => [
                                                'answer_text' => 'A blockchain platform',
                                                'is_correct' => true
                                            ]
                                        ],
                                        [
                                            'key' => 'answer_2',
                                            'layout' => 'answer',
                                            'attributes' => [
                                                'answer_text' => 'A cryptocurrency exchange',
                                                'is_correct' => false
                                            ]
                                        ],
                                        [
                                            'key' => 'answer_3',
                                            'layout' => 'answer',
                                            'attributes' => [
                                                'answer_text' => 'A mining algorithm',
                                                'is_correct' => false
                                            ]
                                        ],
                                        [
                                            'key' => 'answer_4',
                                            'layout' => 'answer',
                                            'attributes' => [
                                                'answer_text' => 'A wallet application',
                                                'is_correct' => false
                                            ]
                                        ]
                                    ]
                                ]
                            ]
                        ]
                    ]
                ]
            ];
        }

        // Check if it's a display text script
        if (stripos($scriptName, 'introduction') !== false || 
            stripos($scriptName, 'explanation') !== false ||
            stripos($scriptName, 'overview') !== false ||
            stripos($scriptName, 'features') !== false ||
            stripos($scriptName, 'tips') !== false) {
            return [
                [
                    'layout' => 'display_text',
                    'key' => 'display_' . md5($scriptName),
                    'attributes' => [
                        'description' => 'Learn about Apex Fusion and its innovative blockchain ecosystem.',
                        'info' => 'This information will help you understand the fundamentals of our platform.'
                    ]
                ]
            ];
        }

        // Check if it's a video script
        if (stripos($scriptName, 'video') !== false) {
            return [
                [
                    'layout' => 'watch_video',
                    'key' => 'video_' . md5($scriptName),
                    'attributes' => [
                        'description' => 'Watch this educational video to learn more about Apex Fusion.',
                        'video_url' => 'https://www.youtube.com/watch?v=dQw4w9WgXcQ'
                    ]
                ]
            ];
        }

        // Check if it's an image verification script
        if (stripos($scriptName, 'screenshot') !== false || stripos($scriptName, 'image') !== false) {
            return [
                [
                    'layout' => 'input_fields',
                    'key' => 'image_verification_' . md5($scriptName),
                    'attributes' => [
                        'description' => 'Please provide a screenshot to verify completion of this task.',
                        'fields' => [
                            [
                                'key' => 'field_' . md5($scriptName),
                                'layout' => 'field',
                                'attributes' => [
                                    'key' => 'imageUrl',
                                    'label' => 'Screenshot URL',
                                    'type' => 'text',
                                    'required' => true,
                                    'description' => 'Paste the URL of your screenshot here'
                                ]
                            ],
                            [
                                'key' => 'field_question_' . md5($scriptName),
                                'layout' => 'field',
                                'attributes' => [
                                    'key' => 'question',
                                    'label' => 'Verification Question',
                                    'type' => 'hidden',
                                    'value' => 'Does this screenshot show the completed task?'
                                ]
                            ]
                        ]
                    ]
                ]
            ];
        }
        
        // Check if it's a form-based script
        $formBasedScripts = [
            'developer_portal_account', 'PoolRegistrationVerification', 'tweet_verification',
            'faucet_verification', 'evm_wallet_verification', 'utxo_wallet_verification',
            'event_code_verifier'
        ];

        if (in_array($scriptName, $formBasedScripts)) {
            return [
                [
                    'layout' => 'input_fields',
                    'key' => 'form_' . md5($scriptName),
                    'attributes' => [
                        'description' => 'Please provide the required information to complete this step.',
                        'fields' => [
                            [
                                'key' => 'field_' . md5($scriptName),
                                'layout' => 'field',
                                'attributes' => [
                                    'key' => 'verification_input',
                                    'label' => 'Verification Input',
                                    'type' => 'text',
                                    'required' => true,
                                    'description' => 'Enter the required verification information'
                                ]
                            ]
                        ]
                    ]
                ]
            ];
        }

        // Default to action-based script
        return [
            [
                'layout' => 'execute_action',
                'key' => 'action_' . md5($scriptName),
                'attributes' => [
                    'action_name' => $this->generateActionName($scriptName),
                    'description' => 'Click to verify this step completion.',
                    'parameters' => []
                ]
            ]
        ];
    }

    /**
     * Get scripts appropriate for template
     */
    private function getScriptsForTemplate(string $template, array $context): array
    {
        $allScripts = $context['combined_verification_catalog'];
        $appropriateScripts = [];
        
        foreach ($allScripts as $script) {
            if (in_array($template, $script['quest_types']) || in_array('general', $script['quest_types'])) {
                $appropriateScripts[] = $script;
            }
        }
        
        return $appropriateScripts ?: $allScripts; // Fallback to all scripts if none match
    }

    /**
     * Get validation type based on script
     */
    private function getValidationType(array $script): string
    {
        if (isset($script['type']) && $script['type'] === 'form') {
            // Treat form-handled scripts as automatic (handled by our backend), not manual
            return 'script';
        }
        
        $scriptName = $script['name'] ?? $script;
        
        // Check if it's a quiz script
        if (stripos($scriptName, 'quiz') !== false) {
            return 'quiz';
        }
        
        // Check if it's a display text or video script (no validation needed, auto-complete)
        if (stripos($scriptName, 'introduction') !== false || 
            stripos($scriptName, 'explanation') !== false ||
            stripos($scriptName, 'overview') !== false ||
            stripos($scriptName, 'features') !== false ||
            stripos($scriptName, 'tips') !== false ||
            stripos($scriptName, 'video') !== false) {
            return 'script'; // Auto-complete when viewed
        }
        
        // Check if it's an image verification script
        if (stripos($scriptName, 'screenshot') !== false || stripos($scriptName, 'image') !== false) {
            return 'manual'; // Requires manual verification of image
        }
        
        // Check if it's a form-based script by name
        $formBasedScripts = [
            'developer_portal_account', 'PoolRegistrationVerification', 'tweet_verification',
            'faucet_verification', 'evm_wallet_verification', 'utxo_wallet_verification',
            'event_code_verifier'
        ];
        
        if (in_array($scriptName, $formBasedScripts)) {
            // These are handled programmatically in our controllers; mark as automatic
            return 'script';
        }
        
        return 'script';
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
     * Get used verification scripts from steps
     */
    private function getUsedVerificationScripts(array $steps): array
    {
        $used = [];
        
        foreach ($steps as $step) {
            if (isset($step['script_path'])) {
                $used[] = $step['script_path'];
            }
        }
        
        return array_unique($used);
    }

    /**
     * Display used verification scripts
     */
    private function displayUsedVerificationScripts(Quest $quest): void
    {
        $this->info('🔧 Verification scripts used:');
        
        foreach ($quest->steps as $step) {
            if ($step->script_path) {
                $this->info("   - {$step->name}: {$step->script_path}");
            } else {
                $this->info("   - {$step->name}: manual verification");
            }
        }
    }

    /**
     * Build context-aware quest generation prompt
     */
    private function buildContextAwareQuestGenerationPrompt(string $template, int $difficulty, int $points, $existingQuests, array $availableScripts, array $uniquenessContext, ?string $customTheme = null, ?array $educationalStructure = null): string
    {
        $existingNames = $existingQuests->pluck('name')->implode(', ');
        $scriptList = implode(', ', $availableScripts);
        
        // Build uniqueness constraints
        $recentNames = implode(', ', array_slice($uniquenessContext['used_names'], 0, 20));
        $recentBadges = implode(', ', array_slice($uniquenessContext['used_badge_names'], 0, 15));
        $overusedThemes = array_filter($uniquenessContext['recent_themes'], function($count) {
            return $count >= 3;
        });
        $overusedThemesList = implode(', ', array_keys($overusedThemes));
        
        $themeInstruction = $customTheme 
            ? "SPECIFIC THEME REQUIRED: Create a quest based on this theme: \"{$customTheme}\""
            : "Create a fresh, unique theme that stands out from recent quests";
        
        $educationalContent = '';
        if ($educationalStructure) {
            $educationalContent = "

EDUCATIONAL CONTENT AVAILABLE:
Introduction: {$educationalStructure['introduction']}

Key Learning Points:
" . implode("\n", array_map(function($point) { return "- {$point}"; }, $educationalStructure['key_points'])) . "

Use this information to create educational, structured quest content that teaches users about this concept.";
        }
        
        return "Generate a {$template} quest with difficulty level {$difficulty} worth {$points} points.

{$themeInstruction}
{$educationalContent}

AVAILABLE VERIFICATION SCRIPTS: {$scriptList}

UNIQUENESS CONSTRAINTS:
- AVOID these recent quest names: {$recentNames}
- AVOID these recent badge names: {$recentBadges}
- AVOID overused themes: {$overusedThemesList}
- Create fresh, unique content that stands out from recent quests

ALSO AVOID these existing quest names: {$existingNames}

Requirements:
- Create a unique, engaging quest that fits the {$template} category
- Difficulty should be appropriate for level {$difficulty}
- Quest should be completable in 15-45 minutes
- Use verification scripts that match the quest theme
- Include clear learning objectives
- Make it feel rewarding and meaningful
- Follow the theme requirement specified above

Output format:
Name: [Quest name - max 60 characters, must be unique]
Description: [1 short paragraph, max 2 sentences (40-80 words), clearly stating the goal]
Badge Name: [Achievement badge name - must be unique]
Badge Description: [Max 1 sentence]
Learning Objectives: [What users will learn/achieve]";
    }

    /**
     * Calculate quest dependencies based on difficulty and template
     */
    private function calculateQuestDependencies(string $template, int $difficulty, $existingQuests): array
    {
        $dependencies = [];
        
        // Only create dependencies for difficulty 2+ (avoids dependency hell)
        if ($difficulty < 2) {
            return $dependencies;
        }
        
        // Find easier quests from same template as potential dependencies
        $potentialDependencies = Quest::whereHas('questActivities', function($query) {
            // Look for quests with lower point values (easier quests) using proper pivot table reference
            $query->where('quest_activity_quest.weight', '<', 500);
        })
        ->whereHas('questType', function($query) use ($template) {
            $query->where('name', 'LIKE', '%' . ucfirst($template) . '%')
                  ->orWhere('name', 'LIKE', '%General%');
        })
        ->where('status', 'published')
        ->limit(10)
        ->get();
        
        // Smart dependency selection based on difficulty
        $maxDependencies = min($difficulty - 1, 2); // Max 2 dependencies to avoid complexity
        
        foreach ($potentialDependencies->take($maxDependencies) as $dependency) {
            $dependencies[] = $dependency->id;
        }
        
        // If no template-specific dependencies found, look for general foundation quests
        if (empty($dependencies) && $difficulty >= 3) {
            $foundationQuests = Quest::whereHas('questActivities', function($query) {
                $query->where('quest_activity_quest.weight', '<=', 200); // Very easy quests
            })
            ->where('status', 'published')
            ->where(function($query) {
                $query->where('name', 'LIKE', '%wallet%')
                      ->orWhere('name', 'LIKE', '%connect%')
                      ->orWhere('name', 'LIKE', '%genesis%');
            })
            ->limit(1)
            ->get();
            
            foreach ($foundationQuests as $foundation) {
                $dependencies[] = $foundation->id;
            }
        }
        
        return $dependencies;
    }

    /**
     * System prompt for context-aware quest generation
     */
    private function getContextAwareQuestGenerationSystemPrompt(array $context): string
    {
        $scriptCount = count($context['combined_verification_catalog']);
        $apiScriptCount = count($context['available_verification_scripts']);
        $laravelHandlerCount = count($context['laravel_verification_handlers']);
        
        return "You are an advanced quest designer for the Apex Fusion blockchain reputation system. 

You have access to {$scriptCount} verification methods:
- {$apiScriptCount} API-based verification scripts
- {$laravelHandlerCount} Laravel verification handlers

Create engaging, educational quests that help users learn blockchain concepts while contributing to their reputation score. Focus on practical skills, community building, and personal growth. Each quest should feel like a meaningful step in their blockchain journey.

Use the available verification scripts to create steps that are actually verifiable and provide real value to users. Consider the difficulty level and choose appropriate verification methods that match the quest theme.";
    }

    /**
     * Select random template based on weighted distribution
     */
    private function selectRandomTemplate(): string
    {
        $templates = [
            'wallet' => 25,      // 25% - Basic wallet operations
            'staking' => 20,     // 20% - Staking and delegation
            'social' => 30,      // 30% - Social media engagement
            'technical' => 15,   // 15% - Technical challenges
            'general' => 10      // 10% - General blockchain education
        ];

        $random = rand(1, 100);
        $cumulative = 0;

        foreach ($templates as $template => $weight) {
            $cumulative += $weight;
            if ($random <= $cumulative) {
                return $template;
            }
        }

        return 'general';
    }

    /**
     * Calculate appropriate difficulty level
     */
    private function calculateDifficulty(): int
    {
        // Weighted towards easier quests for daily engagement
        $difficulties = [1 => 40, 2 => 30, 3 => 20, 4 => 8, 5 => 2];
        $random = rand(1, 100);
        $cumulative = 0;

        foreach ($difficulties as $difficulty => $weight) {
            $cumulative += $weight;
            if ($random <= $cumulative) {
                return $difficulty;
            }
        }

        return 2; // Default to medium-easy
    }

    /**
     * Calculate points based on difficulty with rounded values
     */
    private function calculatePoints(int $difficulty): int
    {
        // Base rounded point values for each difficulty
        $basePoints = [
            1 => [50, 100, 150, 200],           // Easy: 50-200
            2 => [250, 300, 350, 400, 450],     // Medium-Easy: 250-450
            3 => [500, 600, 700, 800, 900],     // Medium: 500-900
            4 => [1000, 1200, 1500, 1800],      // Hard: 1000-1800
            5 => [2000, 2500, 3000, 3500]       // Expert: 2000-3500
        ];

        $possiblePoints = $basePoints[$difficulty] ?? $basePoints[3];
        
        // Select random rounded value from the difficulty range
        return $possiblePoints[array_rand($possiblePoints)];
    }

    /**
     * Create the quest in database
     */
    private function createQuest(array $questData): Quest
    {
        $this->info('💾 Creating quest in database...');

        DB::beginTransaction();

        try {
            // Get or create quest type
            $questType = QuestType::firstOrCreate(
                ['name' => ucfirst($questData['template'])],
                ['description' => "AI-generated {$questData['template']} quests"]
            );

            // Create quest
            $quest = $this->questService->createQuest([
                'name' => $questData['content']['name'],
                'description' => $questData['content']['description'],
                'score' => 0, // Quest.score should be 0 - points are in quest_activity_quest.weight
                'quest_type_id' => $questType->id,
                'badge_name' => $questData['content']['badge_name'] ?? null,
                'badge_description' => $questData['content']['badge_description'] ?? null,
                'badge_benefits' => $questData['content']['badge_benefits'] ?? [],
                'is_team_quest' => false,
                'legacy_quest' => false,
                'status' => 'published',
                'steps' => $questData['steps']
            ]);

            // Create quest activity association with proper points
            $this->createQuestActivityAssociation($quest, $questData);

            // Create quest dependencies if any
            $this->createQuestDependencies($quest, $questData);

            DB::commit();
            return $quest;

        } catch (\Exception $e) {
            DB::rollBack();
            throw $e;
        }
    }

    /**
     * Create quest activity association with proper points
     */
    private function createQuestActivityAssociation(Quest $quest, array $questData): void
    {
        // Use existing quest activity instead of creating new ones
        $questActivity = $this->getExistingQuestActivity($questData['template']);

        // Create the association with proper points in the pivot table
        $quest->questActivities()->attach($questActivity->id, [
            'weight' => $questData['points']
        ]);
    }

    /**
     * Get or create default quest activity based on template
     */
    private function getExistingQuestActivity(string $template): QuestActivity
    {
        // Map templates to existing quest activities
        $activityMapping = [
            'wallet' => 'Network Activity',      // wallet operations -> Network Activity
            'staking' => 'Stake pool operator',  // staking related -> Stake pool operator
            'social' => 'Social Media',          // social media -> Social Media
            'technical' => 'DApp Development',   // technical/development -> DApp Development
            'general' => 'Network Activity'      // general -> Network Activity
        ];

        $activityName = $activityMapping[$template] ?? 'Network Activity';
        
        // Get the quest activity by name
        $questActivity = QuestActivity::where('name', $activityName)->first();
        
        if (!$questActivity) {
            // Fallback to first available activity
            $questActivity = QuestActivity::first();
            
            // Log a message that we might want to create a new activity for better mapping
            $this->warn("⚠️ No suitable existing activity found for template '{$template}'. Used '{$questActivity->name}' instead.");
            $this->warn("💡 Consider creating a new QuestActivity for '{$template}' template for better categorization.");
        }

        $this->info("📋 Using existing activity: {$questActivity->name} (Category: {$questActivity->reputationScoreCategory->name})");

        return $questActivity;
    }

    /**
     * Create quest dependencies in database
     */
    private function createQuestDependencies(Quest $quest, array $questData): void
    {
        if (empty($questData['dependencies'])) {
            return;
        }

        $dependencyIds = $questData['dependencies'];
        $quest->dependencies()->sync($dependencyIds);

        $this->info("🔗 Created " . count($dependencyIds) . " dependencies for quest (difficulty {$questData['difficulty']})");
        
        // Show which quests are dependencies
        foreach ($dependencyIds as $dependencyId) {
            $dependency = Quest::find($dependencyId);
            if ($dependency) {
                $this->info("   → Depends on: {$dependency->name} (ID: {$dependency->id})");
            }
        }
    }

    /**
     * Store generation metadata
     */
    private function storeGenerationMetadata(Quest $quest, array $questData): void
    {
        $metadata = [
            'generation_info' => $questData['metadata'],
            'verification_scripts_used' => $questData['verification_scripts_used'],
            'generated_at' => now()->toISOString(),
            'template' => $questData['template'],
            'difficulty' => $questData['difficulty'],
            'points' => $questData['points']
        ];

        // Store in cache for potential later use
        $today = now()->format('Y-m-d');
        Cache::put("daily_quest_{$today}", $quest->id, now()->addDays(1));
        Cache::put("daily_quest_metadata_{$today}", $metadata, now()->addDays(1));
    }

    /**
     * Show preview of generated quest
     */
    private function showPreview(array $questData): void
    {
        $this->info('🔍 Quest Preview:');
        $this->info("Template: {$questData['template']}");
        $this->info("Difficulty: {$questData['difficulty']}");
        $this->info("Points: {$questData['points']}");
        $this->info("Name: {$questData['content']['name']}");
        $this->info("Description: " . substr($questData['content']['description'], 0, 200) . '...');
        $this->info("Badge: {$questData['content']['badge_name']}");
        $this->info("Steps: " . count($questData['steps']));
        $this->info("Dependencies: " . count($questData['dependencies']));
        
        if (!empty($questData['dependencies'])) {
            foreach ($questData['dependencies'] as $depId) {
                $dependency = Quest::find($depId);
                if ($dependency) {
                    $this->info("  → Depends on: {$dependency->name} (ID: {$dependency->id})");
                }
            }
        }
        
        foreach ($questData['steps'] as $index => $step) {
            $layoutInfo = $this->getLayoutInfo($step['script_params']);
            $this->info("  Step " . ($index + 1) . ": {$step['name']} ({$step['script_path']}) - {$layoutInfo}");
        }
        
        $this->info("Scripts used: " . implode(', ', $questData['verification_scripts_used']));
        
        if ($questData['metadata']['custom_theme']) {
            $this->info("🎨 Custom theme: {$questData['metadata']['custom_theme']}");
        }
        
        if ($questData['educational_structure']) {
            $this->info("🎓 Educational structure: Domain knowledge used");
            $this->info("📚 Introduction: " . substr($questData['educational_structure']['introduction'], 0, 200) . '...');
            $this->info("📝 Quiz questions: " . count($questData['educational_structure']['quiz_questions']));
            $this->info("🔧 Practical steps: " . count($questData['educational_structure']['practical_steps']));
        }
    }

    /**
     * Get layout information from script params
     */
    private function getLayoutInfo(array $scriptParams): string
    {
        if (empty($scriptParams)) {
            return 'No layout';
        }
        
        $firstParam = $scriptParams[0];
        $layout = $firstParam['layout'] ?? 'unknown';
        
        switch ($layout) {
            case 'execute_action':
                return 'Button Click (hardcoded values)';
            case 'input_fields':
                return 'User Input (form fields)';
            case 'quiz':
                return 'Quiz (knowledge test)';
            case 'display_text':
                return 'Display Text (educational content)';
            case 'watch_video':
                return 'Watch Video (tutorial)';
            default:
                return ucfirst($layout);
        }
    }

    /**
     * Build AI quest generation prompt
     */
    private function buildQuestGenerationPrompt(string $template, int $difficulty, int $points, $existingQuests): string
    {
        $existingNames = $existingQuests->pluck('name')->take(20)->implode(', ');
        
        return "Generate a daily quest for the Apex Fusion reputation system.

Template: {$template}
Difficulty: {$difficulty}/5
Point Reward: {$points}

AVOID these existing quest names: {$existingNames}

Requirements:
- Create a unique, engaging quest that fits the {$template} category
- Difficulty should be appropriate for level {$difficulty}
- Quest should be completable in 15-45 minutes
- Include clear learning objectives
- Make it feel rewarding and meaningful

Output format:
Name: [Quest name - max 60 characters]
Description: [2-3 paragraph description that tells a story and explains value]
Badge Name: [Achievement badge name]
Badge Description: [What this badge represents]
Learning Objectives: [What users will learn/achieve]";
    }

    /**
     * System prompt for quest generation
     */
    private function getQuestGenerationSystemPrompt(): string
    {
        return "You are a quest designer for the Apex Fusion blockchain reputation system. Create engaging, educational quests that help users learn blockchain concepts while contributing to their reputation score. Focus on practical skills, community building, and personal growth. Make each quest feel like a meaningful step in their blockchain journey.";
    }

    /**
     * Parse AI response into structured data
     */
    private function parseAIQuestResponse(string $content): array
    {
        $parsed = [
            'name' => '',
            'description' => '',
            'badge_name' => '',
            'badge_description' => '',
            'learning_objectives' => ''
        ];

        // Extract name
        if (preg_match('/Name:\s*(.+?)(?:\n|$)/i', $content, $matches)) {
                $parsed['name'] = trim($matches[1]);
        }

        // Extract description
        if (preg_match('/Description:\s*(.+?)(?=\n[A-Z][a-z]+:|$)/is', $content, $matches)) {
                $parsed['description'] = trim($matches[1]);
        }

        // Extract badge name
        if (preg_match('/Badge Name:\s*(.+?)(?:\n|$)/i', $content, $matches)) {
                $parsed['badge_name'] = trim($matches[1]);
        }

        // Extract badge description
        if (preg_match('/Badge Description:\s*(.+?)(?=\n[A-Z][a-z]+:|$)/is', $content, $matches)) {
                $parsed['badge_description'] = trim($matches[1]);
        }

        // Extract learning objectives
        if (preg_match('/Learning Objectives:\s*(.+?)(?=\n[A-Z][a-z]+:|$)/is', $content, $matches)) {
            $parsed['learning_objectives'] = trim($matches[1]);
        }

        return $parsed;
    }

    /**
     * Call OpenAI API
     */
    private function callOpenAI(array $params): array
    {
        $response = Http::withHeaders([
            'Authorization' => 'Bearer ' . config('services.openai.api_key'),
            'Content-Type' => 'application/json',
        ])->withoutVerifying()->post('https://api.openai.com/v1/chat/completions', $params);

        if (!$response->successful()) {
            throw new \Exception('OpenAI API call failed: ' . $response->body());
        }

        return $response->json();
    }

    /**
     * Get generation modes
     */
    private function getGenerationModes(): array
    {
        $modes = [];
        
        if ($this->option('all')) {
            return ['text', 'badge', 'cover'];
        }
        
        if ($this->option('text')) {
            $modes[] = 'text';
        }
        
        if ($this->option('badge')) {
            $modes[] = 'badge';
        }
        
        if ($this->option('cover')) {
            $modes[] = 'cover';
        }
        
        // Default to all modes when none specified (non-interactive default)
        return empty($modes) ? ['text', 'badge', 'cover'] : $modes;
    }

    /**
     * Generate quest content based on selected modes
     */
    private function generateQuestContent(Quest $quest, array $modes): void
    {
        $this->info('🎨 Generating AI content...');

        try {
            // Text enhancement
            if (in_array('text', $modes)) {
                $this->info('  📝 Enhancing text content...');
                $enhancements = $this->contentEnhancer->enhanceQuestContent($quest, [
                    'ecosystem_context' => 'Apex Fusion reputation ecosystem',
                    'target_audience' => 'blockchain enthusiasts and developers',
                    'narrative_theme' => 'achievement and growth'
                ]);
                
                $this->storeEnhancements($quest, $enhancements);
                $this->info("✅ Enhanced text content");
            }

            // Badge composition
            if (in_array('badge', $modes)) {
                $this->info('  🏆 Composing smart badge...');
                $badgeComposition = $this->badgeComposer->composeBadgeForQuest($quest);
                if ($badgeComposition) {
                    $applied = $this->badgeComposer->applyBadgeComposition($quest, $badgeComposition);
                    if ($applied) {
                        $this->info("✅ Composed smart badge: {$badgeComposition['reasoning']}");
                    }
                }
            }

            // Cover image generation
            if (in_array('cover', $modes)) {
                $this->info('  🖼️ Generating cover image...');
                $coverPath = $this->imageGenerator->generateQuestCover($quest);
                if ($coverPath) {
                    // Attach to dedicated 'cover' media collection so UI uses it as header
                    try {
                        $quest->addMedia($coverPath)->toMediaCollection('cover');
                    } catch (\Exception $e) {
                        $this->warn('⚠️ Failed to attach cover to media collection: ' . $e->getMessage());
                    }
                    $this->info("✅ Generated cover image: {$coverPath}");
                }
            }

        } catch (\Exception $e) {
            $this->error("❌ Error generating AI content: " . $e->getMessage());
            Log::error('AI content generation failed', [
                'quest_id' => $quest->id,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Store enhanced content and backup original content
     */
    private function storeEnhancements(Quest $quest, array $enhancements): void
    {
        // First backup the original content
        $this->backupOriginalContent($quest);
        
        // Apply AI enhancements to the actual quest
        $quest->update([
            'name' => $enhancements['enhanced_title'] ?? $quest->name,
            'description' => $enhancements['narrative_description'] ?? $quest->description,
        ]);

        // Update quest steps
        if (isset($enhancements['step_narratives'])) {
            foreach ($quest->steps as $step) {
                if (isset($enhancements['step_narratives'][$step->id])) {
                    $stepEnhancement = $enhancements['step_narratives'][$step->id];
                    $step->update([
                        'name' => $stepEnhancement['enhanced_name'] ?? $step->name,
                        'description' => $stepEnhancement['enhanced_description'] ?? $step->description,
                    ]);
                }
            }
        }

        // Store full enhancement data in cache
        Cache::put("quest_enhancements_{$quest->id}", $enhancements, now()->addMonths(3));
    }

    /**
     * Backup original quest content before enhancement
     */
    private function backupOriginalContent(Quest $quest): void
    {
        $originalContent = [
            'quest_id' => $quest->id,
            'original_name' => $quest->name,
            'original_description' => $quest->description,
            'original_steps' => $quest->steps->map(function ($step) {
                return [
                    'id' => $step->id,
                    'name' => $step->name,
                    'description' => $step->description,
                ];
            })->toArray(),
            'backed_up_at' => now(),
        ];

        Cache::put("quest_original_content_{$quest->id}", $originalContent, now()->addYear());
    }
} 