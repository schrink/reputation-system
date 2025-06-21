# ⚙️ Template Engine

## Overview

The Template Engine is the core of the AI-powered quest generation system. It provides a structured framework for creating infinite quest variations while maintaining quality, consistency, and narrative coherence. The engine combines predefined templates with dynamic variables and AI intelligence to generate contextually appropriate quests.

## 🧩 Template Architecture

### Template Structure

```yaml
template_structure:
  metadata:
    id: "network_interaction_basic"
    name: "Basic Network Interaction"
    category: "network_interaction"
    difficulty_range: [1, 3]
    estimated_completion_time: "15-30 minutes"
    tags: ["blockchain", "transaction", "beginner"]
    
  generation_parameters:
    variables:
      - name: "network"
        type: "enum"
        options: ["prime", "vector", "nexus"]
        required: true
      - name: "action_type"
        type: "enum" 
        options: ["transaction", "delegation", "smart_contract"]
        required: true
      - name: "difficulty_modifier"
        type: "float"
        range: [0.5, 2.0]
        default: 1.0
        
    constraints:
      - max_steps: 5
      - min_points: 100
      - max_points: 1000
      - required_skills: ["wallet_connection"]
      
  content_template:
    name: "{action_type} on {network|capitalize} Network"
    description: "Complete a {action_type} on the {network} network to demonstrate your understanding of blockchain interactions."
    
    story_hooks:
      - theme: "exploration"
        intro: "The {network} network calls to you. Its digital pathways await your first steps..."
      - theme: "mastery"
        intro: "You have learned the basics. Now prove your skills on the {network} network..."
      - theme: "urgency"
        intro: "Time is of the essence. The {network} network needs your immediate action..."
        
    steps_template:
      - name: "Connect to {network|capitalize}"
        description: "Establish connection to the {network} network using your wallet"
        verification_type: "automatic"
        verification_method: "wallet_connection_check"
        
      - name: "Execute {action_type|capitalize}"
        description: "Perform the required {action_type} on the {network} network"
        verification_type: "blockchain"
        verification_method: "transaction_verification"
        
      - name: "Verify Success"
        description: "Confirm your {action_type} was successful and recorded on-chain"
        verification_type: "automatic"
        verification_method: "blockchain_confirmation"
        
  reward_template:
    points_formula: "base_points * difficulty_modifier * network_multiplier"
    base_points: 200
    network_multipliers:
      prime: 1.2
      vector: 1.0
      nexus: 1.1
      
    nft_conditions:
      - trigger: "first_time_on_network"
        nft_type: "commemorative"
        rarity: "common"
      - trigger: "perfect_completion"
        nft_type: "achievement"
        rarity: "rare"
        
  dependencies_template:
    auto_dependencies:
      - condition: "requires_wallet"
        dependency_quest: "digital_genesis"
      - condition: "network_specific"
        dependency_quest: "network_introduction_{network}"
        
  ai_enhancement:
    personalization_factors:
      - user_experience_level
      - preferred_difficulty
      - completion_history
      - social_engagement_preference
      
    story_adaptation:
      - previous_quest_context
      - user_chosen_narrative_path
      - ecosystem_current_events
      - seasonal_themes
```

### Template Categories

#### 1. Network Interaction Templates
```yaml
network_templates:
  basic_transaction:
    variables: [network, amount_range, verification_complexity]
    story_themes: [exploration, confidence, mastery]
    difficulty_scaling: linear
    
  cross_chain_bridge:
    variables: [source_network, target_network, asset_type]
    story_themes: [unity, connection, innovation]
    difficulty_scaling: exponential
    
  smart_contract_interaction:
    variables: [network, contract_type, interaction_complexity]
    story_themes: [intelligence, precision, power]
    difficulty_scaling: exponential
```

#### 2. Social Engagement Templates
```yaml
social_templates:
  content_creation:
    variables: [platform, content_type, engagement_target, topic_theme]
    story_themes: [voice, influence, community]
    personalization: high
    
  community_building:
    variables: [target_count, timeframe, engagement_type]
    story_themes: [leadership, growth, connection]
    scalability: infinite
    
  educational_sharing:
    variables: [topic, format, audience_level, platform]
    story_themes: [wisdom, teaching, legacy]
    ai_content_generation: true
```

#### 3. Real-world Integration Templates
```yaml
real_world_templates:
  fitness_challenge:
    variables: [activity_type, distance_target, verification_method]
    api_integration: ["strava", "fitbit", "garmin"]
    story_themes: [strength, dedication, balance]
    
  travel_verification:
    variables: [destination_type, verification_method, social_component]
    api_integration: ["uber", "google_maps", "foursquare"]
    story_themes: [journey, adventure, presence]
    
  learning_verification:
    variables: [content_type, platform, completion_metric]
    api_integration: ["spotify", "youtube", "coursera"]
    story_themes: [growth, knowledge, wisdom]
```

#### 4. Skill Development Templates
```yaml
skill_templates:
  coding_challenge:
    variables: [language, complexity, project_type, integration_requirement]
    story_themes: [creation, logic, innovation]
    github_integration: true
    
  blockchain_analysis:
    variables: [network, analysis_depth, tools_required, presentation_format]
    story_themes: [understanding, investigation, mastery]
    data_sources: ["blockchain_explorers", "analytics_platforms"]
    
  protocol_research:
    variables: [protocol_name, research_depth, output_format, peer_review]
    story_themes: [discovery, depth, contribution]
    knowledge_verification: ai_powered
```

## 🤖 AI Generation Engine

### Generation Process

```php
<?php
// app/Services/QuestGeneration/AIQuestGenerator.php

class AIQuestGenerator
{
    /**
     * Generate quest series from template
     */
    public function generateFromTemplate(
        string $templateId, 
        array $parameters, 
        int $count = 1
    ): array {
        
        $template = $this->loadTemplate($templateId);
        $generatedQuests = [];
        
        for ($i = 0; $i < $count; $i++) {
            // 1. Variable Resolution
            $variables = $this->resolveVariables($template, $parameters);
            
            // 2. AI Enhancement
            $enhancedContent = $this->enhanceWithAI($template, $variables, $parameters);
            
            // 3. Content Generation
            $questContent = $this->generateQuestContent($template, $variables, $enhancedContent);
            
            // 4. Validation
            $validatedQuest = $this->validateQuestContent($questContent);
            
            // 5. Dependency Calculation
            $dependencies = $this->calculateDependencies($validatedQuest, $parameters);
            
            // 6. Uniqueness Check
            if ($this->isUnique($validatedQuest)) {
                $generatedQuests[] = [
                    'quest_data' => $validatedQuest,
                    'dependencies' => $dependencies,
                    'metadata' => $this->buildMetadata($template, $variables, $parameters)
                ];
            }
        }
        
        return $generatedQuests;
    }
    
    /**
     * AI-powered content enhancement
     */
    private function enhanceWithAI(array $template, array $variables, array $parameters): array
    {
        $context = $this->buildAIContext($parameters);
        
        $prompt = $this->buildEnhancementPrompt([
            'template' => $template,
            'variables' => $variables,
            'context' => $context,
            'user_profile' => $parameters['user_profile'] ?? null,
            'ecosystem_state' => $parameters['ecosystem_state'] ?? null
        ]);
        
        $aiResponse = $this->openAIService->enhance($prompt);
        
        return [
            'enhanced_story' => $aiResponse['story_elements'],
            'personalized_content' => $aiResponse['personalization'],
            'difficulty_adjustments' => $aiResponse['difficulty_mods'],
            'additional_context' => $aiResponse['context_enrichment']
        ];
    }
}
```

### AI Prompt System

```yaml
# config/ai_prompts.yml
quest_generation_prompts:
  
  base_generation:
    prompt: |
      Generate a quest for the Apex Fusion ecosystem using this template:
      
      Template: {template_name}
      Variables: {resolved_variables}
      Target User: {user_profile}
      Context: {ecosystem_context}
      
      Requirements:
      - Create engaging, story-driven content
      - Ensure appropriate difficulty for user level
      - Include clear verification methods
      - Maintain consistency with Apex Fusion brand
      - Avoid duplication with existing quests: {existing_quests}
      
      Output JSON structure:
      {
        "name": "Quest title",
        "description": "Compelling description with story elements",
        "steps": [
          {
            "name": "Step name",
            "description": "Step description with narrative context", 
            "verification_type": "automatic|manual|blockchain",
            "verification_details": {...}
          }
        ],
        "story_elements": {
          "introduction": "Quest opening narrative",
          "motivation": "Why this quest matters",
          "completion_reward_narrative": "Story upon completion"
        },
        "difficulty_assessment": {
          "technical_complexity": 1-10,
          "time_requirement": "estimated duration",
          "skill_prerequisites": []
        }
      }
  
  personalization_enhancement:
    prompt: |
      Personalize this quest for the specific user:
      
      Base Quest: {base_quest}
      User Profile:
      - Experience Level: {user_level}
      - Completed Quests: {completed_quests}
      - Preferred Categories: {preferred_categories}
      - Engagement Style: {engagement_style}
      - Current Progress: {current_progress}
      
      Personalization Instructions:
      - Adjust language complexity for user level
      - Reference previous achievements where appropriate
      - Adapt difficulty to match user preferences
      - Include motivational elements based on user history
      - Suggest related quests that align with user interests
      
      Return enhanced quest with personalization elements highlighted.
      
  story_enrichment:
    prompt: |
      Enhance the narrative elements of this quest:
      
      Quest: {quest_content}
      Story Arc: {story_arc}
      Previous Quest Context: {previous_context}
      Ecosystem Events: {current_events}
      
      Enhancement Goals:
      - Create compelling narrative progression
      - Connect to broader Apex Fusion storyline
      - Add emotional engagement elements
      - Include references to ecosystem developments
      - Build anticipation for future quests
      
      Focus on storytelling without changing technical requirements.
      
  difficulty_calibration:
    prompt: |
      Calibrate the difficulty of this quest:
      
      Quest: {quest_content}
      Target Difficulty: {target_difficulty}
      User Analytics: {user_performance_data}
      Similar Quest Performance: {benchmark_data}
      
      Calibration Factors:
      - Step complexity and number
      - Technical skill requirements
      - Time investment needed
      - Verification difficulty
      - External dependencies
      
      Suggest modifications to achieve target difficulty while maintaining engagement.
```

### Variable Resolution System

```php
<?php
// app/Services/QuestGeneration/VariableResolver.php

class VariableResolver
{
    /**
     * Resolve all variables in template
     */
    public function resolveVariables(array $template, array $context): array
    {
        $resolved = [];
        
        foreach ($template['generation_parameters']['variables'] as $variable) {
            $resolved[$variable['name']] = $this->resolveVariable($variable, $context);
        }
        
        return $resolved;
    }
    
    /**
     * Resolve single variable based on type and context
     */
    private function resolveVariable(array $variableConfig, array $context): mixed
    {
        switch ($variableConfig['type']) {
            case 'enum':
                return $this->resolveEnumVariable($variableConfig, $context);
                
            case 'range':
                return $this->resolveRangeVariable($variableConfig, $context);
                
            case 'dynamic':
                return $this->resolveDynamicVariable($variableConfig, $context);
                
            case 'contextual':
                return $this->resolveContextualVariable($variableConfig, $context);
                
            default:
                return $variableConfig['default'] ?? null;
        }
    }
    
    /**
     * Smart enum selection based on context
     */
    private function resolveEnumVariable(array $config, array $context): string
    {
        $options = $config['options'];
        
        // Apply context-based filtering
        if (isset($context['user_preferences'])) {
            $options = $this->filterByUserPreferences($options, $context['user_preferences']);
        }
        
        if (isset($context['ecosystem_state'])) {
            $options = $this->filterByEcosystemState($options, $context['ecosystem_state']);
        }
        
        // Weighted random selection based on various factors
        return $this->weightedRandomSelection($options, $context);
    }
    
    /**
     * Context-aware range resolution
     */
    private function resolveRangeVariable(array $config, array $context): float
    {
        $min = $config['range'][0];
        $max = $config['range'][1];
        
        // Adjust range based on user level
        if (isset($context['user_level'])) {
            $levelMultiplier = $this->calculateLevelMultiplier($context['user_level']);
            $min *= $levelMultiplier;
            $max *= $levelMultiplier;
        }
        
        // Apply ecosystem state modifiers
        if (isset($context['ecosystem_state']['activity_level'])) {
            $activityModifier = $this->calculateActivityModifier($context['ecosystem_state']);
            $min *= $activityModifier;
            $max *= $activityModifier;
        }
        
        return $this->generateRandomInRange($min, $max);
    }
}
```

## 🎯 Content Generation Templates

### AI Image Generation Integration

```php
<?php
// app/Services/AIImageGeneration/ImageGenerationService.php

class ImageGenerationService
{
    /**
     * Generate quest cover image
     */
    public function generateQuestCover(array $questData): string
    {
        $prompt = $this->buildQuestCoverPrompt($questData);
        $imageResponse = $this->dalleService->generateImage($prompt, [
            'size' => '1024x1024',
            'quality' => 'hd',
            'style' => 'vivid'
        ]);
        
        return $this->uploadToIPFS($imageResponse['url']);
    }
    
    /**
     * Generate achievement badge
     */
    public function generateBadge(array $achievementData): string
    {
        $prompt = $this->buildBadgePrompt($achievementData);
        $imageResponse = $this->dalleService->generateImage($prompt, [
            'size' => '512x512',
            'style' => 'natural'
        ]);
        
        return $this->storeLocally($imageResponse['url'], 'badges');
    }
    
    /**
     * Generate NFT artwork
     */
    public function generateNFTArtwork(array $nftData): array
    {
        $prompt = $this->buildNFTPrompt($nftData);
        $imageResponse = $this->dalleService->generateImage($prompt, [
            'size' => '1024x1024',
            'quality' => 'hd'
        ]);
        
        $ipfsUrl = $this->uploadToIPFS($imageResponse['url']);
        
        return [
            'image_url' => $ipfsUrl,
            'animation_url' => null, // Future: generate animations
            'prompt_used' => $prompt,
            'generation_metadata' => $imageResponse['metadata']
        ];
    }
}
```

### Step Generation Templates

```yaml
step_templates:
  
  wallet_connection:
    template: "Connect {wallet_type} to {network}"
    description_template: "Establish a secure connection between your {wallet_type} and the {network} network"
    verification: "wallet_connection_check"
    difficulty: 1
    
  transaction_execution:
    template: "Execute {transaction_type} on {network}"
    description_template: "Perform a {transaction_type} transaction on the {network} network with {parameters}"
    verification: "blockchain_transaction_check"
    difficulty: 2-4
    
  social_sharing:
    template: "Share {content_type} on {platform}"
    description_template: "Create and share {content_type} about {topic} on {platform} with {engagement_target}"
    verification: "social_media_verification"
    difficulty: 2-3
    
  api_integration:
    template: "Verify {activity_type} via {api_service}"
    description_template: "Complete {activity_type} and verify through {api_service} integration"
    verification: "api_verification"
    difficulty: 3-5
    
  content_creation:
    template: "Create {content_format} about {topic}"
    description_template: "Develop compelling {content_format} that explains {topic} for {audience_level} audience"
    verification: "ai_content_analysis"
    difficulty: 4-6
```

### Verification Method Templates

```yaml
verification_templates:
  
  automatic_verification:
    wallet_connection:
      method: "check_wallet_connection"
      parameters: ["network", "wallet_address"]
      success_criteria: "connection_established"
      
    blockchain_transaction:
      method: "verify_blockchain_transaction"
      parameters: ["network", "transaction_hash", "expected_amount"]
      success_criteria: "transaction_confirmed"
      
    api_response:
      method: "verify_api_response"
      parameters: ["api_endpoint", "expected_data", "user_identifier"]
      success_criteria: "data_matches"
      
  ai_verification:
    content_quality:
      method: "ai_content_analysis"
      parameters: ["content", "quality_criteria", "target_audience"]
      ai_model: "gpt-4"
      success_criteria: "quality_threshold_met"
      
    image_analysis:
      method: "ai_image_verification"
      parameters: ["image_url", "verification_criteria"]
      ai_model: "gpt-4-vision-preview"
      success_criteria: "criteria_satisfied"
      
  manual_verification:
    complex_submission:
      method: "admin_review"
      parameters: ["submission_data", "review_criteria"]
      review_process: "community_moderation"
      success_criteria: "admin_approval"
```

## 🔍 Quality Assurance System

### Template Validation

```php
<?php
// app/Services/QuestGeneration/QuestValidator.php

class QuestValidator
{
    /**
     * Comprehensive quest validation
     */
    public function validateQuestContent(array $questData): ValidationResult
    {
        $validations = [
            'structure' => $this->validateStructure($questData),
            'content_quality' => $this->validateContentQuality($questData),
            'feasibility' => $this->validateFeasibility($questData),
            'brand_alignment' => $this->validateBrandAlignment($questData),
            'technical_validity' => $this->validateTechnicalAspects($questData),
            'accessibility' => $this->validateAccessibility($questData)
        ];
        
        $overallScore = $this->calculateOverallScore($validations);
        $issues = $this->extractIssues($validations);
        $suggestions = $this->generateImprovementSuggestions($validations);
        
        return new ValidationResult([
            'is_valid' => $overallScore >= 0.8,
            'score' => $overallScore,
            'validations' => $validations,
            'issues' => $issues,
            'suggestions' => $suggestions
        ]);
    }
    
    /**
     * AI-powered content quality assessment
     */
    private function validateContentQuality(array $questData): array
    {
        $prompt = $this->buildQualityAssessmentPrompt($questData);
        $aiAssessment = $this->openAIService->assessQuality($prompt);
        
        return [
            'clarity_score' => $aiAssessment['clarity'],
            'engagement_score' => $aiAssessment['engagement'],
            'coherence_score' => $aiAssessment['coherence'],
            'difficulty_appropriate' => $aiAssessment['difficulty_appropriate'],
            'narrative_quality' => $aiAssessment['narrative_quality'],
            'technical_accuracy' => $aiAssessment['technical_accuracy']
        ];
    }
    
    /**
     * Validate technical feasibility
     */
    private function validateTechnicalAspects(array $questData): array
    {
        $issues = [];
        
        // Check API availability
        foreach ($questData['steps'] as $step) {
            if ($step['verification_type'] === 'api') {
                if (!$this->isAPIAvailable($step['api_service'])) {
                    $issues[] = "API service {$step['api_service']} not available";
                }
            }
        }
        
        // Validate blockchain networks
        foreach ($questData['steps'] as $step) {
            if ($step['verification_type'] === 'blockchain') {
                if (!$this->isNetworkSupported($step['network'])) {
                    $issues[] = "Network {$step['network']} not supported";
                }
            }
        }
        
        // Check verification method implementations
        foreach ($questData['steps'] as $step) {
            if (!$this->isVerificationMethodImplemented($step['verification_method'])) {
                $issues[] = "Verification method {$step['verification_method']} not implemented";
            }
        }
        
        return [
            'has_issues' => !empty($issues),
            'issues' => $issues,
            'feasibility_score' => empty($issues) ? 1.0 : max(0, 1.0 - (count($issues) * 0.2))
        ];
    }
}
```

### Uniqueness Verification

```php
<?php
// app/Services/QuestGeneration/UniquenessChecker.php

class UniquenessChecker
{
    /**
     * Check if generated quest is sufficiently unique
     */
    public function isUnique(array $questData, float $threshold = 0.8): bool
    {
        $existingQuests = $this->getExistingQuests();
        
        foreach ($existingQuests as $existingQuest) {
            $similarity = $this->calculateSimilarity($questData, $existingQuest);
            
            if ($similarity > $threshold) {
                return false;
            }
        }
        
        return true;
    }
    
    /**
     * Calculate similarity between quests using multiple factors
     */
    private function calculateSimilarity(array $quest1, array $quest2): float
    {
        $factors = [
            'name_similarity' => $this->calculateNameSimilarity($quest1['name'], $quest2['name']),
            'description_similarity' => $this->calculateDescriptionSimilarity($quest1, $quest2),
            'steps_similarity' => $this->calculateStepsSimilarity($quest1['steps'], $quest2['steps']),
            'requirements_similarity' => $this->calculateRequirementsSimilarity($quest1, $quest2),
            'reward_similarity' => $this->calculateRewardSimilarity($quest1, $quest2)
        ];
        
        // Weighted average
        $weights = [
            'name_similarity' => 0.3,
            'description_similarity' => 0.25,
            'steps_similarity' => 0.25,
            'requirements_similarity' => 0.1,
            'reward_similarity' => 0.1
        ];
        
        $weightedSum = 0;
        foreach ($factors as $factor => $value) {
            $weightedSum += $value * $weights[$factor];
        }
        
        return $weightedSum;
    }
    
    /**
     * AI-powered semantic similarity analysis
     */
    private function calculateDescriptionSimilarity(array $quest1, array $quest2): float
    {
        $prompt = "
        Compare the semantic similarity of these two quest descriptions:
        
        Quest 1: {$quest1['description']}
        Quest 2: {$quest2['description']}
        
        Rate similarity from 0.0 (completely different) to 1.0 (essentially identical).
        Consider meaning, objectives, and user experience, not just word overlap.
        
        Return only the numerical score.
        ";
        
        $response = $this->openAIService->compareContent($prompt);
        return floatval($response);
    }
}
```

## 📊 Template Performance Analytics

### Template Effectiveness Tracking

```sql
-- Template performance analytics
CREATE TABLE template_performance (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    template_id VARCHAR(255) NOT NULL,
    generation_date DATE NOT NULL,
    quests_generated INT DEFAULT 0,
    quests_published INT DEFAULT 0,
    quests_completed INT DEFAULT 0,
    average_completion_rate DECIMAL(5,2) DEFAULT 0,
    average_user_rating DECIMAL(3,2) DEFAULT 0,
    total_user_engagement_score DECIMAL(10,2) DEFAULT 0,
    ai_enhancement_score DECIMAL(3,2) DEFAULT 0,
    uniqueness_violations INT DEFAULT 0,
    technical_issues_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_template_date (template_id, generation_date),
    INDEX idx_generation_date (generation_date)
);

-- Template optimization suggestions
CREATE TABLE template_optimization_suggestions (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    template_id VARCHAR(255) NOT NULL,
    suggestion_type ENUM('variable_adjustment', 'story_enhancement', 'difficulty_calibration', 'verification_improvement'),
    suggestion_text TEXT NOT NULL,
    confidence_score DECIMAL(3,2) NOT NULL,
    implementation_priority ENUM('low', 'medium', 'high', 'critical') DEFAULT 'medium',
    status ENUM('pending', 'implemented', 'rejected', 'testing') DEFAULT 'pending',
    generated_by ENUM('ai_analysis', 'user_feedback', 'performance_data', 'manual_review') DEFAULT 'ai_analysis',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    INDEX idx_template_priority (template_id, implementation_priority),
    INDEX idx_status (status)
);
```

### Continuous Template Improvement

```php
<?php
// app/Services/QuestGeneration/TemplateOptimizer.php

class TemplateOptimizer
{
    /**
     * Analyze template performance and suggest improvements
     */
    public function optimizeTemplate(string $templateId): array
    {
        $performance = $this->getTemplatePerformance($templateId);
        $userFeedback = $this->getTemplateFeedback($templateId);
        $generatedQuests = $this->getTemplateQuests($templateId);
        
        $analysis = $this->analyzeTemplateData([
            'performance' => $performance,
            'feedback' => $userFeedback,
            'generated_quests' => $generatedQuests
        ]);
        
        $suggestions = $this->generateOptimizationSuggestions($analysis);
        
        return [
            'current_performance' => $performance,
            'analysis' => $analysis,
            'suggestions' => $suggestions,
            'priority_improvements' => $this->prioritizeSuggestions($suggestions)
        ];
    }
    
    /**
     * AI-powered template enhancement
     */
    private function generateOptimizationSuggestions(array $analysis): array
    {
        $prompt = "
        Analyze this quest template performance data and suggest improvements:
        
        Template Performance:
        - Completion Rate: {$analysis['completion_rate']}%
        - User Rating: {$analysis['user_rating']}/5
        - Common Issues: " . json_encode($analysis['common_issues']) . "
        - User Feedback Themes: " . json_encode($analysis['feedback_themes']) . "
        
        Generated Quest Examples:
        " . $this->formatQuestExamples($analysis['quest_examples']) . "
        
        Provide specific suggestions for:
        1. Variable optimization
        2. Story enhancement
        3. Difficulty calibration
        4. Verification improvements
        5. User engagement improvements
        
        Format as actionable recommendations with confidence scores.
        ";
        
        return $this->openAIService->generateOptimizations($prompt);
    }
}
```

## 🔧 Template Management Tools

### Template Editor Interface

```php
<?php
// app/Http/Controllers/Admin/TemplateManagementController.php

class TemplateManagementController extends Controller
{
    /**
     * Template management dashboard
     */
    public function dashboard()
    {
        $templates = $this->templateService->getAllTemplatesWithMetrics();
        $performanceOverview = $this->analyticsService->getTemplatePerformanceOverview();
        
        return Inertia::render('Admin/Templates/Dashboard', [
            'templates' => $templates,
            'performance' => $performanceOverview,
            'optimization_suggestions' => $this->getOptimizationSuggestions()
        ]);
    }
    
    /**
     * Create new template
     */
    public function store(Request $request)
    {
        $validated = $request->validate([
            'name' => 'required|string|max:255',
            'category' => 'required|string',
            'template_data' => 'required|array',
            'variables' => 'required|array',
            'constraints' => 'required|array'
        ]);
        
        $template = $this->templateService->createTemplate($validated);
        
        // Validate template structure
        $validation = $this->templateValidator->validateTemplate($template);
        if (!$validation['is_valid']) {
            return back()->withErrors($validation['errors']);
        }
        
        return redirect()->route('admin.templates.show', $template);
    }
    
    /**
     * Test template generation
     */
    public function testGeneration(Request $request, Template $template)
    {
        $testParameters = $request->get('test_parameters', []);
        
        try {
            $generatedQuests = $this->questGenerator->generateFromTemplate(
                $template->id,
                $testParameters,
                3 // Generate 3 test quests
            );
            
            return response()->json([
                'success' => true,
                'generated_quests' => $generatedQuests,
                'generation_time' => $this->getGenerationTime(),
                'validation_results' => $this->validateGeneratedQuests($generatedQuests)
            ]);
            
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'error' => $e->getMessage(),
                'suggestions' => $this->getSuggestions($e)
            ]);
        }
    }
}
```

---

This Template Engine provides a robust, AI-powered foundation for generating infinite quest variations while maintaining quality, coherence, and user engagement. The system learns and improves over time through performance analytics and user feedback. 