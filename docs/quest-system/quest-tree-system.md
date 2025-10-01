# 🌳 Quest Tree System

## Overview

The Quest Tree System organizes quests into meaningful progression paths using a sophisticated dependency management system. It creates branching narratives that guide users from novice to expert while maintaining engagement through interconnected storylines.

## 🎯 Core Concepts

### Quest Hierarchy Levels

#### 1. Foundation Layer (Entry Points)
- **No Dependencies** - Starting points for new users
- **Core Onboarding** - Essential platform familiarization
- **Identity Establishment** - Wallet connection, AFNS registration
- **Community Introduction** - Discord/Telegram engagement

#### 2. Specialization Paths (Branching)
- **Citizen Path** - General users: transactions, delegating, social media engagement
- **Mason Path** - Developers: tools, code, platforms, and services
- **Sentinel Path** - Stake Pool Operators and infrastructure maintainers
- **Senator Path** - Governance and leadership (NOT YET IMPLEMENTED - reserved for future)

#### 3. Cross-Path Integration (Advanced)
- **Multi-disciplinary Quests** - Require skills from multiple paths
- **Collaboration Quests** - Team-based challenges
- **Mastery Demonstrations** - Showcase expertise across domains

#### 4. Event & Seasonal Layer (Dynamic)
- **Real-world Events** - Conference attendance, meetups
- **Seasonal Campaigns** - Time-limited themed content
- **Ecosystem Milestones** - Celebrate platform achievements

#### 5. Master Tier (Ultimate)
- **Convergence Quests** - Highest level achievements
- **Legacy Creation** - Permanent ecosystem contributions
- **Community Leadership** - Mentorship and guidance roles

## 🔗 Dependency Management

### Dependency Types

#### 1. Linear Dependencies (MVP Standard - 90% of quests)
```sql
-- Example: Simple, predictable sequence progression
Guardian's Oath (ID: 2) 
  ↓ REQUIRES
Metadata Mastery (ID: 3)
  ↓ REQUIRES  
First Light (ID: 4)

-- Clear, manageable progression that users can easily understand
-- No complex logic, no circular dependencies, easy to debug
```

#### 2. Simple Unlocking (Path Selection - 10% of quests)
```sql
-- Example: Completion unlocks multiple options (no complex branching logic)
Network Touch (ID: 31) [COMPLETED]
  ↓ UNLOCKS (recorded in quest_unlocks table)
├── Mason Path → Builder's Registry (ID: 1)
├── Sentinel Path → Guardian's Oath (ID: 2)
└── Senator Path → Community Builder (ID: 32)

-- User sees all available options, chooses one path to follow
-- Simple unlocking, no AND/OR/XOR dependency calculations
```

### Simplified Dependency Philosophy

```yaml
dependency_design_principles:
  linear_first: "Default to simple A→B→C progressions"
  max_prerequisites: "Maximum 2 prerequisites per quest to avoid complexity"
  clear_unlocking: "Completion unlocks specific quests, user chooses path"
  no_complex_logic: "Avoid AND/OR/XOR combinations that create confusion"
  admin_control: "Admin can easily see and modify dependency chains"
  user_clarity: "Users always understand what's required and what's next"
```

### Database Schema

```sql
-- Simplified dependency management
CREATE TABLE quest_dependencies (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    quest_id BIGINT NOT NULL,                    -- Quest that has requirements
    dependency_quest_id BIGINT NOT NULL,         -- Required quest
    dependency_type ENUM('linear', 'multiple') DEFAULT 'linear', -- Simplified types
    is_required BOOLEAN DEFAULT TRUE,            -- All dependencies required by default
    minimum_completion_score INT DEFAULT NULL,   -- Optional minimum score
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (quest_id) REFERENCES quests(id) ON DELETE CASCADE,
    FOREIGN KEY (dependency_quest_id) REFERENCES quests(id) ON DELETE CASCADE,
    UNIQUE KEY unique_dependency (quest_id, dependency_quest_id),
    INDEX idx_quest_dependencies (quest_id)
);

-- Simple unlocking system (replaces complex branching)
CREATE TABLE quest_unlocks (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    completed_quest_id BIGINT NOT NULL,          -- Quest that unlocks others
    unlocked_quest_id BIGINT NOT NULL,           -- Quest that becomes available
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    FOREIGN KEY (completed_quest_id) REFERENCES quests(id) ON DELETE CASCADE,
    FOREIGN KEY (unlocked_quest_id) REFERENCES quests(id) ON DELETE CASCADE,
    UNIQUE KEY unique_unlock (completed_quest_id, unlocked_quest_id)
);
```

## 🏗️ Quest Tree Structure

### Foundation Layer Implementation

#### Digital Genesis Tree
```yaml
foundation_tree:
  digital_genesis:
    id: 11
    name: "Digital Genesis"
    dependencies: []
    unlocks: [31, 66]
    story_arc: "awakening"
    
  network_touch:
    id: 31
    name: "Network Touch"
    dependencies: [11]
    unlocks: [2, 1, 32]  # Unlocks specialization paths
    story_arc: "awakening"
    
  community_voice:
    id: 66
    name: "Community Voice"
    dependencies: [11]
    unlocks: [32, 56]    # Social progression
    story_arc: "awakening"
```

### Specialization Path Trees

#### Sentinel Path (Infrastructure)
```yaml
sentinel_path:
  guardians_oath:
    id: 2
    name: "Guardian's Oath"
    dependencies: [31]
    unlocks: [3]
    story_arc: "guardian_rise"
    points: 1200
    
  metadata_mastery:
    id: 3
    name: "Metadata Mastery"
    dependencies: [2]
    unlocks: [4]
    story_arc: "guardian_rise"
    points: 600
    
  first_light:
    id: 4
    name: "First Light"
    dependencies: [3]
    unlocks: [5]
    story_arc: "guardian_ascension"
    points: 2500
    nft_reward: "First Light Badge"
    
  production_master:
    id: 5
    name: "Production Master"
    dependencies: [4]
    unlocks: [6]
    story_arc: "guardian_ascension"
    points: 3000
    
  block_machine:
    id: 6
    name: "Block Machine"
    dependencies: [5]
    unlocks: [7]
    story_arc: "guardian_mastery"
    points: 5000
    nft_reward: "Precision Master"
    
  valhallidator:
    id: 7
    name: "Valhallidator"
    dependencies: [6]
    unlocks: [CROSS_PATH_CONTENT]
    story_arc: "guardian_legend"
    points: 7500
    soulbound_reward: "Eternal Sentinel"
```

#### Mason Path (Development)
```yaml
mason_path:
  builders_registry:
    id: 1
    name: "Builder's Registry"
    dependencies: [31]
    unlocks: [16]
    story_arc: "architect_awakening"
    points: 800
    
  testnet_mastery:
    id: 16
    name: "Testnet Mastery"
    dependencies: [1]
    unlocks: [17]
    story_arc: "architect_learning"
    points: 1200
    
  mainnet_ascension:
    id: 17
    name: "Mainnet Ascension"
    dependencies: [16]
    unlocks: [19]
    story_arc: "architect_mastery"
    points: 2500
    nft_reward: "Mainnet Master"
    
  nft_sorcery:
    id: 19
    name: "NFT Sorcery"
    dependencies: [17]
    unlocks: [CROSS_PATH_CONTENT]
    story_arc: "architect_legend"
    points: 2000
```

#### Senator Path (Governance)
```yaml
senator_path:
  community_builder:
    id: 32
    name: "Community Builder"
    dependencies: [66]
    unlocks: [33]
    story_arc: "leader_emergence"
    points: 1000
    
  influence_expander:
    id: 33
    name: "Influence Expander"
    dependencies: [32]
    unlocks: [34]
    story_arc: "leader_growth"
    points: 2000
    
  network_ambassador:
    id: 34
    name: "Network Ambassador"
    dependencies: [33]
    unlocks: [CROSS_PATH_CONTENT]
    story_arc: "leader_mastery"
    points: 4000
    nft_reward: "Grand Ambassador"
```

### Cross-Path Integration

#### Content Creator Path
```yaml
cross_path_content:
  content_creator:
    id: 56
    name: "Content Creator"
    dependencies:
      type: "branching"
      group: "specialization_complete"
      logic: "OR"
      options: [2, 1, 32]  # Any specialization starter
    unlocks: [57, 58]
    story_arc: "voice_emergence"
    points: 1500
    
  cross_platform_master:
    id: 58
    name: "Cross-Platform Master"
    dependencies: [56]
    unlocks: [68]
    story_arc: "voice_amplification"
    points: 2000
    
  ecosystem_evangelist:
    id: 68
    name: "Ecosystem Evangelist"
    dependencies: [58]
    unlocks: [MASTER_TIER]
    story_arc: "voice_mastery"
    points: 3000
    nft_reward: "Knowledge Master"
```

### Event & Seasonal Layer

#### Major Event Quests
```yaml
event_quests:
  rare_evo_pilgrim:
    id: 82
    name: "Rare Evo Pilgrim"
    dependencies:
      type: "parallel"
      requirements:
        - complete_any_specialization: true
        - minimum_reputation_score: 5.0
    story_arc: "convergence_gathering"
    points: 5000
    soulbound_reward: "Rare Evo Pioneer"
    expiry_date: "2025-08-31"
    
  token2049_ambassador:
    id: 83
    name: "Token2049 Ambassador"
    dependencies: [SIMILAR_TO_RARE_EVO]
    story_arc: "convergence_gathering"
    points: 5000
    expiry_date: "2025-05-31"
```

### Master Tier

#### Ultimate Convergence
```yaml
master_tier:
  convergence_avatar:
    id: MASTER
    name: "Convergence Avatar"
    dependencies:
      type: "parallel"
      requirements:
        - complete_paths: 3  # Any 3 specialization paths
        - attend_major_event: true
        - community_leadership_demonstration: true
        - ecosystem_contribution: true
    story_arc: "convergence_complete"
    points: 10000
    soulbound_reward: "Convergence Avatar"
    max_recipients: 50
```

## 🧠 Intelligent Dependency Resolution

### Automatic Dependency Calculation

```php
<?php
// app/Services/QuestGeneration/DependencyCalculator.php

class DependencyCalculator
{
    /**
     * Calculate optimal dependencies for new quest
     */
    public function calculateDependencies(array $questData, Collection $existingQuests): array
    {
        $dependencies = [];
        
        // Skill-based dependencies
        $requiredSkills = $this->extractRequiredSkills($questData);
        foreach ($requiredSkills as $skill) {
            $prerequisiteQuests = $this->findQuestsThatTeachSkill($skill, $existingQuests);
            $dependencies = array_merge($dependencies, $prerequisiteQuests);
        }
        
        // Network dependencies
        $requiredNetworks = $this->extractNetworkRequirements($questData);
        foreach ($requiredNetworks as $network) {
            $networkQuest = $this->findBasicNetworkQuest($network, $existingQuests);
            if ($networkQuest) {
                $dependencies[] = $networkQuest->id;
            }
        }
        
        // Complexity-based dependencies
        $complexityLevel = $this->assessComplexity($questData);
        if ($complexityLevel > 1) {
            $simplerQuests = $this->findSimplerVersions($questData, $existingQuests);
            $dependencies = array_merge($dependencies, $simplerQuests);
        }
        
        // Story arc dependencies
        if (isset($questData['story_arc'])) {
            $arcQuests = $this->findPreviousInStoryArc($questData['story_arc'], $existingQuests);
            $dependencies = array_merge($dependencies, $arcQuests);
        }
        
        return $this->optimizeDependencyChain($dependencies);
    }
    
    /**
     * Validate dependency chain for loops and conflicts
     */
    public function validateDependencyChain(int $questId, array $dependencies): bool
    {
        // Check for circular dependencies
        if ($this->hasCircularDependency($questId, $dependencies)) {
            return false;
        }
        
        // Check for conflicting requirements
        if ($this->hasConflictingRequirements($dependencies)) {
            return false;
        }
        
        // Validate logical progression
        return $this->hasLogicalProgression($dependencies);
    }
}
```

### Dynamic Unlocking System

```php
<?php
// app/Services/QuestGeneration/QuestUnlockService.php

class QuestUnlockService
{
    /**
     * Check if user can access quest based on dependencies
     */
    public function canUserAccessQuest(User $user, Quest $quest): array
    {
        $dependencies = $quest->dependencies;
        $result = [
            'can_access' => false,
            'missing_requirements' => [],
            'next_steps' => [],
            'progress_percentage' => 0
        ];
        
        foreach ($dependencies as $dependency) {
            $isCompleted = $this->hasUserCompletedQuest($user, $dependency->dependency_quest_id);
            
            if (!$isCompleted) {
                $result['missing_requirements'][] = [
                    'quest_id' => $dependency->dependency_quest_id,
                    'quest_name' => $dependency->dependencyQuest->name,
                    'type' => $dependency->dependency_type
                ];
            }
        }
        
        // Handle complex dependency logic
        $result['can_access'] = $this->evaluateComplexDependencies($user, $quest);
        $result['progress_percentage'] = $this->calculateProgressPercentage($user, $quest);
        $result['next_steps'] = $this->suggestNextSteps($user, $quest);
        
        return $result;
    }
    
    /**
     * Get all quests unlocked by completing specific quest
     */
    public function getUnlockedQuests(User $user, Quest $completedQuest): Collection
    {
        return Quest::whereHas('dependencies', function($query) use ($completedQuest) {
            $query->where('dependency_quest_id', $completedQuest->id);
        })
        ->get()
        ->filter(function($quest) use ($user) {
            return $this->canUserAccessQuest($user, $quest)['can_access'];
        });
    }
}
```

## 📊 Tree Visualization and Navigation

### User Progress Visualization

```javascript
// Quest tree visualization data structure
const questTree = {
  nodes: [
    {
      id: 11,
      name: "Digital Genesis",
      type: "foundation",
      status: "completed",
      position: { x: 0, y: 0 },
      unlocks: [31, 66]
    },
    {
      id: 31,
      name: "Network Touch",
      type: "foundation",
      status: "available", 
      position: { x: -1, y: 1 },
      requires: [11]
    }
    // ... more nodes
  ],
  
  edges: [
    { from: 11, to: 31, type: "linear" },
    { from: 11, to: 66, type: "linear" },
    { from: 31, to: 2, type: "branching" }
    // ... more edges
  ],
  
  paths: {
    sentinel: [2, 3, 4, 5, 6, 7],
    mason: [1, 16, 17, 19],
    senator: [32, 33, 34],
    cross_path: [56, 58, 68]
  }
};
```

### User Journey Mapping

```php
<?php
// app/Services/QuestGeneration/UserJourneyMapper.php

class UserJourneyMapper
{
    /**
     * Generate personalized quest recommendations
     */
    public function generateRecommendations(User $user): array
    {
        $userProgress = $this->analyzeUserProgress($user);
        $preferences = $this->analyzeUserPreferences($user);
        
        return [
            'immediate_next' => $this->getImmediatelyAvailableQuests($user),
            'short_term_goals' => $this->getShortTermGoals($user, $preferences),
            'long_term_path' => $this->suggestLongTermPath($user, $preferences),
            'alternative_routes' => $this->findAlternativeRoutes($user)
        ];
    }
    
    /**
     * Analyze user's preferred progression style
     */
    private function analyzeUserPreferences(User $user): array
    {
        $completedQuests = $user->completedQuests;
        
        return [
            'preferred_categories' => $this->getPreferredCategories($completedQuests),
            'difficulty_preference' => $this->getDifficultyPreference($completedQuests),
            'completion_speed' => $this->getCompletionSpeed($completedQuests),
            'social_vs_individual' => $this->getSocialPreference($completedQuests)
        ];
    }
}
```

## 🎯 Story Arc Integration

### Narrative Progression

```yaml
story_arcs:
  awakening:
    description: "User discovers the Apex Fusion ecosystem"
    quests: [11, 31, 66]
    narrative_theme: "Discovery and first steps"
    
  guardian_rise:
    description: "Beginning the path of network guardian"
    quests: [2, 3]
    narrative_theme: "Responsibility and commitment"
    
  guardian_ascension:
    description: "Proving dedication to network security"
    quests: [4, 5]
    narrative_theme: "Skill development and recognition"
    
  guardian_mastery:
    description: "Achieving mastery in network operations"
    quests: [6]
    narrative_theme: "Excellence and precision"
    
  guardian_legend:
    description: "Becoming a legendary network guardian"
    quests: [7]
    narrative_theme: "Legacy and inspiration"
    
  convergence_complete:
    description: "Mastering all aspects of the ecosystem"
    quests: [MASTER]
    narrative_theme: "Unity and transcendence"
```

### Dynamic Story Generation

```php
<?php
// app/Services/QuestGeneration/StoryGenerator.php

class StoryGenerator
{
    /**
     * Generate contextual story content for quest
     */
    public function generateStoryContent(Quest $quest, User $user): array
    {
        $userProgress = $this->getUserProgressContext($user);
        $questContext = $this->getQuestContext($quest);
        
        $prompt = $this->buildStoryPrompt($quest, $userProgress, $questContext);
        $storyContent = $this->aiService->generateStory($prompt);
        
        return [
            'introduction' => $storyContent['introduction'],
            'motivation' => $storyContent['motivation'],
            'context' => $storyContent['context'],
            'completion_narrative' => $storyContent['completion'],
            'connection_to_previous' => $storyContent['previous_connection'],
            'foreshadowing_next' => $storyContent['next_hint']
        ];
    }
}
```

## 🔧 Administrative Tools

### Dependency Management Interface

```php
<?php
// Admin interface for managing quest dependencies

class QuestDependencyManager
{
    /**
     * Visualize quest dependency graph
     */
    public function getDependencyGraph(): array
    {
        $quests = Quest::with('dependencies.dependencyQuest')->get();
        
        return [
            'nodes' => $quests->map(function($quest) {
                return [
                    'id' => $quest->id,
                    'name' => $quest->name,
                    'type' => $quest->metadata->generated_by ?? 'manual',
                    'difficulty' => $this->calculateDifficulty($quest),
                    'completion_rate' => $quest->analytics->avg('completion_rate')
                ];
            }),
            'edges' => $this->buildDependencyEdges($quests)
        ];
    }
    
    /**
     * Validate entire quest tree for issues
     */
    public function validateQuestTree(): array
    {
        return [
            'circular_dependencies' => $this->findCircularDependencies(),
            'orphaned_quests' => $this->findOrphanedQuests(),
            'broken_chains' => $this->findBrokenChains(),
            'difficulty_inconsistencies' => $this->findDifficultyJumps(),
            'story_arc_gaps' => $this->findStoryArcGaps()
        ];
    }
}
```

---

This Quest Tree System provides the foundation for creating meaningful, interconnected progression paths that guide users through the Apex Fusion ecosystem while maintaining engagement through compelling narratives and appropriate challenge progression. 