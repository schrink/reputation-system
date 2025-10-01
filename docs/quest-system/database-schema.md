# 🗄️ Database Schema

## Overview

This document provides the complete database schema design for the Quest Generation System. The schema is designed to integrate seamlessly with the existing Apex Fusion platform while providing the flexibility and performance needed for AI-powered quest generation, blockchain integration, and comprehensive analytics.

## 📊 Schema Design Principles

### Core Principles

#### 1. Backward Compatibility
- Maintains compatibility with existing `quests` table
- Extends functionality through additional tables
- Preserves existing relationships and data integrity

#### 2. Scalability
- Designed for millions of quests and user interactions
- Optimized for high-volume analytics queries
- Efficient indexing strategy for performance

#### 3. Flexibility
- Supports complex quest dependency relationships
- Accommodates diverse AI generation metadata
- Enables extensible reward and NFT systems

#### 4. Performance
- Strategic indexing for common query patterns
- Partitioning strategies for large analytical tables
- Caching-friendly data structures

## 🏗️ Core Quest System Tables

### Enhanced Quest Dependencies

```sql
-- Complex quest dependency management
CREATE TABLE quest_dependencies (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    quest_id BIGINT NOT NULL COMMENT 'Quest that has requirements',
    dependency_quest_id BIGINT NOT NULL COMMENT 'Required prerequisite quest',
    dependency_type ENUM('linear', 'branching', 'parallel', 'temporal', 'conditional') DEFAULT 'linear',
    dependency_group VARCHAR(50) NULL COMMENT 'Group identifier for complex logic',
    dependency_logic ENUM('AND', 'OR', 'XOR', 'NAND') DEFAULT 'AND' COMMENT 'Logic for group evaluation',
    minimum_required_in_group INT DEFAULT 1 COMMENT 'Minimum completions needed from group',
    minimum_completion_score INT DEFAULT NULL COMMENT 'Minimum score required',
    time_delay_hours INT DEFAULT 0 COMMENT 'Time delay after dependency completion',
    conditional_parameters JSON NULL COMMENT 'Additional conditions for dependency',
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Foreign key constraints
    FOREIGN KEY (quest_id) REFERENCES quests(id) ON DELETE CASCADE,
    FOREIGN KEY (dependency_quest_id) REFERENCES quests(id) ON DELETE CASCADE,
    
    -- Indexes for performance
    UNIQUE KEY unique_dependency (quest_id, dependency_quest_id),
    INDEX idx_quest_dependencies (quest_id),
    INDEX idx_dependency_quest (dependency_quest_id),
    INDEX idx_dependency_type (dependency_type),
    INDEX idx_dependency_group (dependency_group),
    INDEX idx_active_dependencies (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Quest Metadata & AI Tracking

```sql
-- AI generation and optimization tracking
CREATE TABLE quest_metadata (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    quest_id BIGINT NOT NULL,
    generated_by ENUM('manual', 'ai', 'community', 'template') DEFAULT 'manual',
    template_id VARCHAR(100) NULL COMMENT 'Template used for generation',
    template_version VARCHAR(20) NULL COMMENT 'Version of template used',
    generation_parameters JSON NULL COMMENT 'Parameters used for generation',
    ai_model_used VARCHAR(50) NULL COMMENT 'AI model used for generation',
    ai_prompt_hash VARCHAR(64) NULL COMMENT 'Hash of prompt used',
    ai_response_metadata JSON NULL COMMENT 'AI response metadata and stats',
    ai_enhancement_data JSON NULL COMMENT 'AI enhancement history',
    quality_score DECIMAL(3,2) NULL COMMENT 'Overall quality score 0-10',
    uniqueness_score DECIMAL(3,2) NULL COMMENT 'Uniqueness score 0-10',
    validation_results JSON NULL COMMENT 'Validation results and issues',
    optimization_history JSON NULL COMMENT 'History of optimizations',
    generation_attempt_count INT DEFAULT 1,
    last_optimization_date TIMESTAMP NULL,
    performance_metrics JSON NULL COMMENT 'Performance tracking data',
    user_feedback_summary JSON NULL COMMENT 'Aggregated user feedback',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Foreign key constraints
    FOREIGN KEY (quest_id) REFERENCES quests(id) ON DELETE CASCADE,
    
    -- Indexes
    UNIQUE KEY unique_quest_metadata (quest_id),
    INDEX idx_generated_by (generated_by),
    INDEX idx_template_id (template_id),
    INDEX idx_quality_score (quality_score),
    INDEX idx_uniqueness_score (uniqueness_score),
    INDEX idx_ai_model (ai_model_used),
    INDEX idx_last_optimization (last_optimization_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Quest Templates

```sql
-- Reusable quest templates for AI generation
CREATE TABLE quest_templates (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    template_id VARCHAR(100) NOT NULL UNIQUE COMMENT 'Unique template identifier',
    name VARCHAR(255) NOT NULL,
    category VARCHAR(100) NOT NULL,
    subcategory VARCHAR(100) NULL,
    description TEXT NOT NULL,
    template_structure JSON NOT NULL COMMENT 'Complete template definition',
    variables_config JSON NOT NULL COMMENT 'Variable definitions and constraints',
    constraints JSON NOT NULL COMMENT 'Generation constraints and rules',
    content_template JSON NOT NULL COMMENT 'Content generation templates',
    verification_templates JSON NULL COMMENT 'Verification method templates',
    reward_templates JSON NULL COMMENT 'Reward calculation templates',
    difficulty_range JSON NOT NULL COMMENT 'Min/max difficulty levels',
    estimated_time_range JSON NOT NULL COMMENT 'Min/max completion time estimates',
    target_audiences JSON NULL COMMENT 'Target user segments',
    prerequisites JSON NULL COMMENT 'Template prerequisites',
    tags JSON NULL COMMENT 'Template tags for categorization',
    is_active BOOLEAN DEFAULT TRUE,
    version VARCHAR(20) DEFAULT '1.0',
    created_by BIGINT NULL COMMENT 'User who created template',
    approved_by BIGINT NULL COMMENT 'Admin who approved template',
    approval_status ENUM('pending', 'approved', 'rejected', 'deprecated') DEFAULT 'pending',
    success_rate DECIMAL(5,2) DEFAULT 0 COMMENT 'Historical success rate',
    usage_count INT DEFAULT 0,
    average_quality_score DECIMAL(3,2) NULL,
    last_used_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Foreign key constraints
    FOREIGN KEY (created_by) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (approved_by) REFERENCES users(id) ON DELETE SET NULL,
    
    -- Indexes
    INDEX idx_template_category (category),
    INDEX idx_template_subcategory (subcategory),
    INDEX idx_template_active (is_active),
    INDEX idx_approval_status (approval_status),
    INDEX idx_success_rate (success_rate),
    INDEX idx_usage_count (usage_count),
    INDEX idx_last_used (last_used_at),
    FULLTEXT KEY ft_template_search (name, description)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

## 📊 Analytics & Performance Tables

### Quest Analytics (Daily Aggregates)

```sql
-- Daily quest performance analytics
CREATE TABLE quest_analytics (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    quest_id BIGINT NOT NULL,
    analytics_date DATE NOT NULL,
    total_attempts INT DEFAULT 0,
    total_completions INT DEFAULT 0,
    total_abandonments INT DEFAULT 0,
    completion_rate DECIMAL(5,2) DEFAULT 0 COMMENT 'Percentage completion rate',
    abandonment_rate DECIMAL(5,2) DEFAULT 0 COMMENT 'Percentage abandonment rate',
    average_completion_time INT DEFAULT 0 COMMENT 'Average completion time in minutes',
    median_completion_time INT DEFAULT 0 COMMENT 'Median completion time in minutes',
    fastest_completion_time INT DEFAULT 0 COMMENT 'Fastest completion time in minutes',
    average_user_rating DECIMAL(3,2) DEFAULT 0,
    total_user_ratings INT DEFAULT 0,
    rating_distribution JSON NULL COMMENT 'Distribution of ratings 1-5',
    step_analytics JSON NULL COMMENT 'Per-step performance data',
    user_feedback_summary JSON NULL COMMENT 'Categorized feedback themes',
    completion_by_user_level JSON NULL COMMENT 'Completion rates by user experience level',
    device_analytics JSON NULL COMMENT 'Performance by device type',
    geographic_analytics JSON NULL COMMENT 'Performance by geographic region',
    referral_source_analytics JSON NULL COMMENT 'Performance by user acquisition source',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Foreign key constraints
    FOREIGN KEY (quest_id) REFERENCES quests(id) ON DELETE CASCADE,
    
    -- Indexes
    UNIQUE KEY unique_quest_date (quest_id, analytics_date),
    INDEX idx_analytics_date (analytics_date),
    INDEX idx_completion_rate (completion_rate),
    INDEX idx_user_rating (average_user_rating),
    INDEX idx_quest_performance (quest_id, completion_rate, average_user_rating)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
PARTITION BY RANGE (TO_DAYS(analytics_date)) (
    PARTITION p_2025_q1 VALUES LESS THAN (TO_DAYS('2025-04-01')),
    PARTITION p_2025_q2 VALUES LESS THAN (TO_DAYS('2025-07-01')),
    PARTITION p_2025_q3 VALUES LESS THAN (TO_DAYS('2025-10-01')),
    PARTITION p_2025_q4 VALUES LESS THAN (TO_DAYS('2026-01-01')),
    PARTITION p_future VALUES LESS THAN MAXVALUE
);
```

### User Quest Engagement

```sql
-- Detailed user interaction tracking
CREATE TABLE user_quest_engagement (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT NOT NULL,
    quest_id BIGINT NOT NULL,
    engagement_date DATE NOT NULL,
    total_time_spent INT DEFAULT 0 COMMENT 'Total time in minutes',
    session_count INT DEFAULT 0 COMMENT 'Number of sessions',
    step_progress JSON NULL COMMENT 'Progress through quest steps',
    hint_usage_count INT DEFAULT 0,
    help_requests_count INT DEFAULT 0,
    retry_attempts JSON NULL COMMENT 'Retry attempts per step',
    device_types_used JSON NULL COMMENT 'Devices used during quest',
    peak_engagement_time TIME NULL COMMENT 'Time of day with highest engagement',
    collaboration_interactions INT DEFAULT 0 COMMENT 'Team/community interactions',
    social_shares_count INT DEFAULT 0,
    feedback_provided BOOLEAN DEFAULT FALSE,
    final_rating INT NULL COMMENT '1-5 star rating',
    completion_status ENUM('not_started', 'in_progress', 'completed', 'abandoned') DEFAULT 'not_started',
    completion_timestamp TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Foreign key constraints
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (quest_id) REFERENCES quests(id) ON DELETE CASCADE,
    
    -- Indexes
    UNIQUE KEY unique_user_quest_date (user_id, quest_id, engagement_date),
    INDEX idx_user_engagement (user_id, engagement_date),
    INDEX idx_quest_engagement (quest_id, engagement_date),
    INDEX idx_completion_status (completion_status),
    INDEX idx_engagement_metrics (total_time_spent, session_count)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
PARTITION BY RANGE (TO_DAYS(engagement_date)) (
    PARTITION p_2025_q1 VALUES LESS THAN (TO_DAYS('2025-04-01')),
    PARTITION p_2025_q2 VALUES LESS THAN (TO_DAYS('2025-07-01')),
    PARTITION p_2025_q3 VALUES LESS THAN (TO_DAYS('2025-10-01')),
    PARTITION p_2025_q4 VALUES LESS THAN (TO_DAYS('2026-01-01')),
    PARTITION p_future VALUES LESS THAN MAXVALUE
);
```

### Quest Feedback & Reviews

```sql
-- User feedback and reviews
CREATE TABLE quest_feedback (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT NOT NULL,
    quest_id BIGINT NOT NULL,
    rating INT NOT NULL COMMENT '1-5 star rating',
    feedback_text TEXT NULL,
    feedback_categories JSON NULL COMMENT 'Categorized feedback (difficulty, clarity, engagement, etc.)',
    improvement_suggestions TEXT NULL,
    technical_issues JSON NULL COMMENT 'Reported technical problems',
    completion_time_minutes INT NULL,
    difficulty_perceived ENUM('too_easy', 'just_right', 'too_hard') NULL,
    would_recommend BOOLEAN NULL,
    helpful_votes INT DEFAULT 0 COMMENT 'Community votes on feedback helpfulness',
    is_featured BOOLEAN DEFAULT FALSE COMMENT 'Featured by moderators',
    moderation_status ENUM('pending', 'approved', 'rejected', 'flagged') DEFAULT 'pending',
    moderated_by BIGINT NULL,
    moderated_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Foreign key constraints
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (quest_id) REFERENCES quests(id) ON DELETE CASCADE,
    FOREIGN KEY (moderated_by) REFERENCES users(id) ON DELETE SET NULL,
    
    -- Indexes
    INDEX idx_quest_feedback (quest_id, rating),
    INDEX idx_user_feedback (user_id),
    INDEX idx_moderation_status (moderation_status),
    INDEX idx_helpful_votes (helpful_votes),
    INDEX idx_featured_feedback (is_featured),
    FULLTEXT KEY ft_feedback_search (feedback_text, improvement_suggestions)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

## 🎨 AI & Content Generation Tables

### AI Generation Logs

```sql
-- AI generation attempt tracking
CREATE TABLE ai_generation_logs (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    generation_session_id VARCHAR(64) NOT NULL COMMENT 'UUID for generation session',
    template_id VARCHAR(100) NULL,
    generation_parameters JSON NOT NULL,
    ai_model_used VARCHAR(50) NOT NULL,
    prompt_text TEXT NOT NULL,
    prompt_hash VARCHAR(64) NOT NULL,
    ai_response_raw TEXT NULL,
    ai_response_processed JSON NULL,
    generation_status ENUM('pending', 'success', 'failed', 'timeout', 'rate_limited') DEFAULT 'pending',
    error_message TEXT NULL,
    processing_time_ms INT NULL,
    token_usage_input INT NULL,
    token_usage_output INT NULL,
    cost_estimate DECIMAL(10,6) NULL COMMENT 'Estimated cost in USD',
    quality_scores JSON NULL COMMENT 'AI-assessed quality metrics',
    validation_results JSON NULL,
    retry_attempt_number INT DEFAULT 1,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Indexes
    INDEX idx_generation_session (generation_session_id),
    INDEX idx_template_generation (template_id),
    INDEX idx_generation_status (generation_status),
    INDEX idx_ai_model (ai_model_used),
    INDEX idx_prompt_hash (prompt_hash),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
PARTITION BY RANGE (UNIX_TIMESTAMP(created_at)) (
    PARTITION p_current VALUES LESS THAN (UNIX_TIMESTAMP('2025-04-01')),
    PARTITION p_next VALUES LESS THAN (UNIX_TIMESTAMP('2025-07-01')),
    PARTITION p_future VALUES LESS THAN MAXVALUE
);
```

### Content Quality Metrics

```sql
-- Content quality assessment and tracking
CREATE TABLE content_quality_metrics (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    content_id BIGINT NOT NULL,
    content_type ENUM('quest', 'template', 'educational', 'narrative', 'community_submission') NOT NULL,
    assessment_type ENUM('ai_initial', 'ai_enhanced', 'human_review', 'community_feedback', 'performance_based') NOT NULL,
    quality_scores JSON NOT NULL COMMENT 'Detailed quality assessment scores',
    overall_quality_score DECIMAL(3,2) NOT NULL COMMENT 'Overall score 0-10',
    assessment_criteria JSON NOT NULL COMMENT 'Criteria used for assessment',
    improvement_suggestions JSON NULL,
    assessed_by_user_id BIGINT NULL COMMENT 'Human assessor if applicable',
    assessment_confidence DECIMAL(3,2) NULL COMMENT 'Confidence in assessment 0-10',
    benchmark_comparisons JSON NULL COMMENT 'Comparison to similar content',
    review_date TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Indexes
    INDEX idx_content_quality (content_id, content_type),
    INDEX idx_quality_score (overall_quality_score),
    INDEX idx_assessment_type (assessment_type),
    INDEX idx_review_date (review_date),
    INDEX idx_assessed_by (assessed_by_user_id)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Template Performance Tracking

```sql
-- Template effectiveness and optimization tracking
CREATE TABLE template_performance (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    template_id VARCHAR(100) NOT NULL,
    performance_date DATE NOT NULL,
    generation_attempts INT DEFAULT 0,
    successful_generations INT DEFAULT 0,
    failed_generations INT DEFAULT 0,
    average_quality_score DECIMAL(3,2) NULL,
    average_uniqueness_score DECIMAL(3,2) NULL,
    average_generation_time_ms INT NULL,
    quests_published INT DEFAULT 0,
    quests_completed_by_users INT DEFAULT 0,
    average_user_rating DECIMAL(3,2) NULL,
    total_user_engagement_score DECIMAL(10,2) DEFAULT 0,
    optimization_suggestions JSON NULL,
    performance_trends JSON NULL COMMENT 'Trend analysis data',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Foreign key constraints
    FOREIGN KEY (template_id) REFERENCES quest_templates(template_id) ON DELETE CASCADE,
    
    -- Indexes
    UNIQUE KEY unique_template_date (template_id, performance_date),
    INDEX idx_performance_date (performance_date),
    INDEX idx_success_rate (template_id, successful_generations),
    INDEX idx_quality_trends (average_quality_score, performance_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

## 🎖️ NFT & Blockchain Integration Tables

### NFT Contracts Registry

```sql
-- Registry of deployed NFT contracts
CREATE TABLE nft_contracts (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    contract_address VARCHAR(42) NOT NULL,
    network VARCHAR(50) NOT NULL COMMENT 'blockchain network (nexus, ethereum, etc.)',
    contract_type ENUM('nft', 'soulbound') NOT NULL,
    contract_name VARCHAR(255) NOT NULL,
    contract_symbol VARCHAR(20) NOT NULL,
    abi_json JSON NOT NULL COMMENT 'Contract ABI for interaction',
    implementation_type ENUM('erc721', 'erc1155', 'custom') NOT NULL,
    supports_royalties BOOLEAN DEFAULT FALSE,
    royalty_percentage DECIMAL(5,2) NULL,
    royalty_recipient VARCHAR(42) NULL,
    is_upgradeable BOOLEAN DEFAULT FALSE,
    proxy_contract_address VARCHAR(42) NULL,
    deployment_transaction_hash VARCHAR(66) NOT NULL,
    deployment_block_number BIGINT NOT NULL,
    deployer_address VARCHAR(42) NOT NULL,
    gas_used BIGINT NULL,
    deployment_cost_wei DECIMAL(78,0) NULL,
    verification_status ENUM('pending', 'verified', 'failed') DEFAULT 'pending',
    is_active BOOLEAN DEFAULT TRUE,
    metadata_base_uri VARCHAR(500) NULL,
    deployed_at TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Indexes
    UNIQUE KEY unique_contract_network (contract_address, network),
    INDEX idx_contract_type (contract_type),
    INDEX idx_network (network),
    INDEX idx_deployment_block (deployment_block_number),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Minted Tokens Registry

```sql
  -- Registry of all minted NFT and Soulbound tokens
CREATE TABLE minted_tokens (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    token_id BIGINT NOT NULL,
    contract_id BIGINT NOT NULL COMMENT 'Reference to nft_contracts table',
    quest_id BIGINT NULL COMMENT 'Quest that triggered the mint',
    user_id BIGINT NULL COMMENT 'Original recipient user',
    current_owner_address VARCHAR(42) NOT NULL,
    original_mint_address VARCHAR(42) NOT NULL,
    token_type ENUM('achievement_nft', 'milestone_nft', 'seasonal_nft', 'collaboration_nft', 'soulbound_identity', 'soulbound_achievement') NOT NULL,
    rarity_tier ENUM('common', 'uncommon', 'rare', 'epic', 'legendary', 'mythic', 'unique') NOT NULL,
    metadata_uri VARCHAR(500) NOT NULL,
    metadata_json JSON NOT NULL COMMENT 'Complete token metadata',
    utility_features JSON NULL COMMENT 'Token utility and benefits',
    mint_transaction_hash VARCHAR(66) NOT NULL,
    mint_block_number BIGINT NOT NULL,
    mint_gas_used BIGINT NULL,
    mint_cost_wei DECIMAL(78,0) NULL,
    is_transferable BOOLEAN DEFAULT TRUE,
    is_soulbound BOOLEAN DEFAULT FALSE,
    transfer_restrictions JSON NULL COMMENT 'Transfer restrictions if any',
    last_transfer_date TIMESTAMP NULL,
    total_transfers INT DEFAULT 0,
    current_market_value_wei DECIMAL(78,0) NULL,
    utility_usage_count INT DEFAULT 0,
    community_votes INT DEFAULT 0,
    mint_timestamp TIMESTAMP NOT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Foreign key constraints
    FOREIGN KEY (contract_id) REFERENCES nft_contracts(id) ON DELETE CASCADE,
    FOREIGN KEY (quest_id) REFERENCES quests(id) ON DELETE SET NULL,
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE SET NULL,
    
    -- Indexes
    UNIQUE KEY unique_token_contract (token_id, contract_id),
    INDEX idx_current_owner (current_owner_address),
    INDEX idx_original_mint (original_mint_address),
    INDEX idx_quest_tokens (quest_id),
    INDEX idx_user_tokens (user_id),
    INDEX idx_token_type (token_type),
    INDEX idx_rarity_tier (rarity_tier),
    INDEX idx_soulbound (is_soulbound),
    INDEX idx_mint_date (mint_timestamp)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Token Transfers History

```sql
-- Complete history of token transfers
CREATE TABLE token_transfers (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    token_id BIGINT NOT NULL,
    contract_id BIGINT NOT NULL,
    from_address VARCHAR(42) NOT NULL COMMENT '0x0 for mints',
    to_address VARCHAR(42) NOT NULL COMMENT '0x0 for burns',
    transfer_type ENUM('mint', 'transfer', 'burn', 'approve', 'revoke') NOT NULL,
    transaction_hash VARCHAR(66) NOT NULL,
    block_number BIGINT NOT NULL,
    block_timestamp TIMESTAMP NOT NULL,
    gas_used BIGINT NULL,
    gas_price_wei DECIMAL(78,0) NULL,
    transaction_fee_wei DECIMAL(78,0) NULL,
    transfer_value_wei DECIMAL(78,0) NULL COMMENT 'Value if paid transfer',
    marketplace_platform VARCHAR(100) NULL COMMENT 'Platform if marketplace transfer',
    royalty_paid_wei DECIMAL(78,0) NULL,
    event_log_index INT NOT NULL,
    from_user_id BIGINT NULL COMMENT 'Sender user if known',
    to_user_id BIGINT NULL COMMENT 'Recipient user if known',
    transfer_reason ENUM('sale', 'gift', 'mint', 'burn', 'utility', 'migration', 'unknown') DEFAULT 'unknown',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Foreign key constraints
    FOREIGN KEY (token_id, contract_id) REFERENCES minted_tokens(token_id, contract_id) ON DELETE CASCADE,
    FOREIGN KEY (from_user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (to_user_id) REFERENCES users(id) ON DELETE SET NULL,
    
    -- Indexes
    INDEX idx_token_transfers (token_id, contract_id),
    INDEX idx_from_address (from_address),
    INDEX idx_to_address (to_address),
    INDEX idx_transaction_hash (transaction_hash),
    INDEX idx_block_number (block_number),
    INDEX idx_transfer_timestamp (block_timestamp),
    INDEX idx_transfer_type (transfer_type)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
PARTITION BY RANGE (UNIX_TIMESTAMP(block_timestamp)) (
    PARTITION p_2025_q1 VALUES LESS THAN (UNIX_TIMESTAMP('2025-04-01')),
    PARTITION p_2025_q2 VALUES LESS THAN (UNIX_TIMESTAMP('2025-07-01')),
    PARTITION p_2025_q3 VALUES LESS THAN (UNIX_TIMESTAMP('2025-10-01')),
    PARTITION p_2025_q4 VALUES LESS THAN (UNIX_TIMESTAMP('2026-01-01')),
    PARTITION p_future VALUES LESS THAN MAXVALUE
);
```

### Blockchain Events Log

```sql
-- Comprehensive blockchain event monitoring
CREATE TABLE blockchain_events (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    event_type ENUM('mint', 'transfer', 'approval', 'burn', 'contract_deployment', 'contract_upgrade', 'utility_usage') NOT NULL,
    network VARCHAR(50) NOT NULL,
    contract_address VARCHAR(42) NOT NULL,
    transaction_hash VARCHAR(66) NOT NULL,
    block_number BIGINT NOT NULL,
    block_timestamp TIMESTAMP NOT NULL,
    event_data JSON NOT NULL COMMENT 'Complete event data',
    processed BOOLEAN DEFAULT FALSE,
    processing_attempts INT DEFAULT 0,
    last_processing_attempt TIMESTAMP NULL,
    processing_error TEXT NULL,
    related_quest_id BIGINT NULL,
    related_user_id BIGINT NULL,
    impact_on_user_state JSON NULL COMMENT 'Changes to user state from this event',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Foreign key constraints
    FOREIGN KEY (related_quest_id) REFERENCES quests(id) ON DELETE SET NULL,
    FOREIGN KEY (related_user_id) REFERENCES users(id) ON DELETE SET NULL,
    
    -- Indexes
    INDEX idx_event_type (event_type),
    INDEX idx_network (network),
    INDEX idx_contract_address (contract_address),
    INDEX idx_transaction_hash (transaction_hash),
    INDEX idx_block_number (block_number),
    INDEX idx_processed (processed),
    INDEX idx_processing_queue (processed, processing_attempts),
    INDEX idx_block_timestamp (block_timestamp)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
PARTITION BY RANGE (UNIX_TIMESTAMP(block_timestamp)) (
    PARTITION p_2025_q1 VALUES LESS THAN (UNIX_TIMESTAMP('2025-04-01')),
    PARTITION p_2025_q2 VALUES LESS THAN (UNIX_TIMESTAMP('2025-07-01')),
    PARTITION p_2025_q3 VALUES LESS THAN (UNIX_TIMESTAMP('2025-10-01')),
    PARTITION p_2025_q4 VALUES LESS THAN (UNIX_TIMESTAMP('2026-01-01')),
    PARTITION p_future VALUES LESS THAN MAXVALUE
);
```

## 🎨 AI Image Generation Tables

### AI Image Generation Logs

```sql
-- AI image generation tracking
CREATE TABLE ai_image_generation_logs (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    generation_type ENUM('quest_cover', 'badge', 'nft_artwork', 'avatar_effect') NOT NULL,
    related_id BIGINT NULL COMMENT 'Quest ID, Achievement ID, etc.',
    prompt_text TEXT NOT NULL,
    prompt_parameters JSON NOT NULL,
    ai_service ENUM('gpt-image-1', 'midjourney', 'stable-diffusion') DEFAULT 'gpt-image-1',
    generation_status ENUM('pending', 'success', 'failed', 'rejected') DEFAULT 'pending',
    generated_image_url VARCHAR(500) NULL,
    ipfs_hash VARCHAR(100) NULL,
    local_file_path VARCHAR(500) NULL,
    generation_metadata JSON NULL,
    cost_usd DECIMAL(10,4) NULL,
    processing_time_seconds INT NULL,
    error_message TEXT NULL,
    retry_count INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Indexes
    INDEX idx_generation_type (generation_type),
    INDEX idx_related_id (related_id),
    INDEX idx_generation_status (generation_status),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Achievement Badges (Non-Blockchain)

```sql
-- Traditional achievement badges
CREATE TABLE achievement_badges (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    badge_key VARCHAR(100) NOT NULL UNIQUE COMMENT 'Unique identifier for badge type',
    name VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    category ENUM('citizen', 'mason', 'sentinel', 'general') NOT NULL,
    badge_image_url VARCHAR(500) NULL COMMENT 'AI-generated badge image',
    badge_icon_url VARCHAR(500) NULL COMMENT 'Small icon version',
    rarity_level ENUM('common', 'uncommon', 'rare', 'epic') DEFAULT 'common',
    unlock_criteria JSON NOT NULL COMMENT 'Criteria for earning this badge',
    display_order INT DEFAULT 0,
    is_active BOOLEAN DEFAULT TRUE,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Indexes
    INDEX idx_category (category),
    INDEX idx_rarity_level (rarity_level),
    INDEX idx_is_active (is_active)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### User Badge Ownership

```sql
-- User badge ownership tracking
CREATE TABLE user_achievement_badges (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT NOT NULL,
    badge_id BIGINT NOT NULL,
    earned_at TIMESTAMP NOT NULL,
    earned_from_quest_id BIGINT NULL COMMENT 'Quest that triggered this badge',
    earned_from_activity VARCHAR(100) NULL COMMENT 'Other activity that triggered badge',
    progress_data JSON NULL COMMENT 'Progress data when badge was earned',
    is_showcased BOOLEAN DEFAULT FALSE COMMENT 'Displayed on user profile',
    showcase_order INT NULL,
    
    -- Foreign key constraints
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (badge_id) REFERENCES achievement_badges(id) ON DELETE CASCADE,
    FOREIGN KEY (earned_from_quest_id) REFERENCES quests(id) ON DELETE SET NULL,
    
    -- Indexes
    UNIQUE KEY unique_user_badge (user_id, badge_id),
    INDEX idx_user_badges (user_id, earned_at),
    INDEX idx_showcased_badges (user_id, is_showcased, showcase_order)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Rep Score Services Integration

```sql
-- Integration with Rep Score Services
CREATE TABLE rep_score_mint_requests (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT NOT NULL,
    quest_id BIGINT NULL,
    mint_type ENUM('nft', 'soulbound') NOT NULL,
    request_payload JSON NOT NULL COMMENT 'Complete request sent to Rep Score Services',
    rep_score_request_id VARCHAR(100) NULL COMMENT 'ID from Rep Score Services',
    status ENUM('pending', 'processing', 'completed', 'failed') DEFAULT 'pending',
    transaction_hash VARCHAR(66) NULL,
    token_id BIGINT NULL,
    contract_address VARCHAR(42) NULL,
    error_message TEXT NULL,
    metadata_ipfs_hash VARCHAR(100) NULL,
    image_ipfs_hash VARCHAR(100) NULL,
    minting_cost_wei DECIMAL(78,0) NULL,
    gas_used BIGINT NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    completed_at TIMESTAMP NULL,
    
    -- Foreign key constraints
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (quest_id) REFERENCES quests(id) ON DELETE SET NULL,
    
    -- Indexes
    INDEX idx_user_mint_requests (user_id),
    INDEX idx_quest_mint_requests (quest_id),
    INDEX idx_rep_score_request (rep_score_request_id),
    INDEX idx_status (status),
    INDEX idx_created_at (created_at)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

## 🏘️ Community & Content Management Tables

### Community Quest Submissions

```sql
-- User-submitted quest proposals
CREATE TABLE community_quest_submissions (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    submitter_user_id BIGINT NOT NULL,
    title VARCHAR(255) NOT NULL,
    description TEXT NOT NULL,
    category VARCHAR(100) NOT NULL,
    subcategory VARCHAR(100) NULL,
    difficulty_suggested INT NOT NULL COMMENT '1-10 difficulty scale',
    estimated_time_minutes INT NOT NULL,
    objectives JSON NOT NULL COMMENT 'List of quest objectives',
    suggested_rewards JSON NULL COMMENT 'Suggested point/NFT rewards',
    verification_method TEXT NOT NULL,
    required_skills JSON NULL COMMENT 'Prerequisites and skills needed',
    target_audience JSON NULL COMMENT 'Target user segments',
    inspiration_source TEXT NULL COMMENT 'What inspired this quest',
    similar_quests JSON NULL COMMENT 'References to similar existing quests',
    additional_resources JSON NULL COMMENT 'Helpful resources for completion',
    submission_status ENUM('submitted', 'under_review', 'community_voting', 'expert_review', 'approved', 'rejected', 'needs_revision') DEFAULT 'submitted',
    rejection_reason TEXT NULL,
    revision_requests JSON NULL COMMENT 'Requested changes for resubmission',
    community_vote_score DECIMAL(3,2) NULL COMMENT 'Average community rating',
    total_community_votes INT DEFAULT 0,
    expert_reviews JSON NULL COMMENT 'Expert evaluation comments',
    automated_screening_results JSON NULL COMMENT 'AI screening results',
    reviewed_by_user_id BIGINT NULL,
    approved_at TIMESTAMP NULL,
    converted_to_quest_id BIGINT NULL COMMENT 'Quest ID if approved and created',
    submitter_reputation_bonus INT DEFAULT 0,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Foreign key constraints
    FOREIGN KEY (submitter_user_id) REFERENCES users(id) ON DELETE CASCADE,
    FOREIGN KEY (reviewed_by_user_id) REFERENCES users(id) ON DELETE SET NULL,
    FOREIGN KEY (converted_to_quest_id) REFERENCES quests(id) ON DELETE SET NULL,
    
    -- Indexes
    INDEX idx_submitter (submitter_user_id),
    INDEX idx_submission_status (submission_status),
    INDEX idx_category (category),
    INDEX idx_community_score (community_vote_score),
    INDEX idx_submitted_date (created_at),
    FULLTEXT KEY ft_submission_search (title, description)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### Content Moderation

```sql
-- Content moderation and safety tracking
CREATE TABLE content_moderation (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    content_type ENUM('quest', 'quest_submission', 'feedback', 'comment', 'template') NOT NULL,
    content_id BIGINT NOT NULL,
    moderation_type ENUM('automated', 'human', 'community', 'ai_assisted') NOT NULL,
    moderation_status ENUM('pending', 'approved', 'rejected', 'flagged', 'escalated') NOT NULL,
    safety_scores JSON NULL COMMENT 'AI safety assessment scores',
    flagged_content JSON NULL COMMENT 'Specific flagged elements',
    moderation_reasons JSON NULL COMMENT 'Reasons for moderation action',
    moderator_user_id BIGINT NULL,
    moderator_notes TEXT NULL,
    automated_action_taken ENUM('none', 'auto_approved', 'auto_rejected', 'flagged_for_review') NULL,
    community_reports INT DEFAULT 0,
    appeal_submitted BOOLEAN DEFAULT FALSE,
    appeal_status ENUM('none', 'pending', 'approved', 'rejected') DEFAULT 'none',
    appeal_notes TEXT NULL,
    resolution_notes TEXT NULL,
    moderated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    resolved_at TIMESTAMP NULL,
    
    -- Foreign key constraints
    FOREIGN KEY (moderator_user_id) REFERENCES users(id) ON DELETE SET NULL,
    
    -- Indexes
    INDEX idx_content (content_type, content_id),
    INDEX idx_moderation_status (moderation_status),
    INDEX idx_moderator (moderator_user_id),
    INDEX idx_moderated_date (moderated_at),
    INDEX idx_community_reports (community_reports),
    INDEX idx_appeal_status (appeal_status)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

## 🔍 User Avatar & Soulbound Integration

### User Avatar State

```sql
-- User avatar modifications from soulbound tokens
CREATE TABLE user_avatar_state (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT NOT NULL,
    base_avatar_config JSON NOT NULL COMMENT 'Base avatar configuration',
    soulbound_modifications JSON NOT NULL COMMENT 'All active soulbound modifications',
    visual_effects JSON NOT NULL COMMENT 'Active visual effects',
    background_effects JSON NULL COMMENT 'Background and environmental effects',
    particle_systems JSON NULL COMMENT 'Particle effect configurations',
    accessories JSON NULL COMMENT 'Avatar accessories and items',
    aura_effects JSON NULL COMMENT 'Aura and glow effects',
    special_animations JSON NULL COMMENT 'Special animation triggers',
    privilege_indicators JSON NULL COMMENT 'Visual privilege indicators',
    achievement_showcase JSON NULL COMMENT 'Featured achievements display',
    last_avatar_generation_hash VARCHAR(64) NULL COMMENT 'IPFS hash of last generated avatar',
    generation_parameters JSON NULL COMMENT 'Parameters used for last generation',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP,
    
    -- Foreign key constraints
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    
    -- Indexes
    UNIQUE KEY unique_user_avatar (user_id),
    INDEX idx_last_generation (last_avatar_generation_hash)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

### User Privileges & Benefits

```sql
-- User privileges from NFTs and soulbound tokens
CREATE TABLE user_privileges (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT NOT NULL,
    privilege_type ENUM('voting_weight', 'point_multiplier', 'special_access', 'priority_support', 'governance_rights', 'exclusive_content', 'marketplace_benefits', 'social_features') NOT NULL,
    privilege_source_type ENUM('nft', 'soulbound', 'achievement', 'milestone', 'manual') NOT NULL,
    privilege_source_id BIGINT NULL COMMENT 'ID of source (token, achievement, etc.)',
    privilege_details JSON NOT NULL COMMENT 'Specific privilege configuration',
    multiplier_value DECIMAL(5,2) NULL COMMENT 'Multiplier if applicable',
    access_keys JSON NULL COMMENT 'Access keys for special features',
    expiry_date TIMESTAMP NULL COMMENT 'Expiry if time-limited',
    usage_count INT DEFAULT 0,
    usage_limit INT NULL,
    is_active BOOLEAN DEFAULT TRUE,
    granted_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    last_used_at TIMESTAMP NULL,
    
    -- Foreign key constraints
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    
    -- Indexes
    INDEX idx_user_privileges (user_id, privilege_type),
    INDEX idx_privilege_source (privilege_source_type, privilege_source_id),
    INDEX idx_active_privileges (user_id, is_active),
    INDEX idx_expiry_date (expiry_date),
    INDEX idx_usage_tracking (usage_count, usage_limit)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;
```

## 📈 Advanced Analytics Tables

### User Progression Tracking

```sql
-- Detailed user progression analytics
CREATE TABLE user_progression_tracking (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT NOT NULL,
    tracking_date DATE NOT NULL,
    total_quests_completed INT DEFAULT 0,
    total_points_earned BIGINT DEFAULT 0,
    reputation_score DECIMAL(8,4) DEFAULT 0,
    skill_levels JSON NOT NULL COMMENT 'Skill level progression',
    pathway_progress JSON NOT NULL COMMENT 'Progress on each specialization path',
    achievement_milestones JSON NULL COMMENT 'Milestones reached',
    social_engagement_score DECIMAL(5,2) DEFAULT 0,
    community_contribution_score DECIMAL(5,2) DEFAULT 0,
    learning_velocity DECIMAL(5,2) DEFAULT 0 COMMENT 'Rate of skill acquisition',
    consistency_score DECIMAL(5,2) DEFAULT 0 COMMENT 'Engagement consistency',
    collaboration_frequency DECIMAL(5,2) DEFAULT 0,
    innovation_score DECIMAL(5,2) DEFAULT 0 COMMENT 'Creative problem solving',
    mentorship_activity INT DEFAULT 0,
    content_creation_count INT DEFAULT 0,
    nft_collection_value DECIMAL(18,8) DEFAULT 0,
    soulbound_benefits_active INT DEFAULT 0,
    level_up_events JSON NULL COMMENT 'Level progression events',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Foreign key constraints
    FOREIGN KEY (user_id) REFERENCES users(id) ON DELETE CASCADE,
    
    -- Indexes
    UNIQUE KEY unique_user_date (user_id, tracking_date),
    INDEX idx_tracking_date (tracking_date),
    INDEX idx_reputation_score (reputation_score),
    INDEX idx_social_engagement (social_engagement_score),
    INDEX idx_learning_velocity (learning_velocity)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
PARTITION BY RANGE (TO_DAYS(tracking_date)) (
    PARTITION p_2025_q1 VALUES LESS THAN (TO_DAYS('2025-04-01')),
    PARTITION p_2025_q2 VALUES LESS THAN (TO_DAYS('2025-07-01')),
    PARTITION p_2025_q3 VALUES LESS THAN (TO_DAYS('2025-10-01')),
    PARTITION p_2025_q4 VALUES LESS THAN (TO_DAYS('2026-01-01')),
    PARTITION p_future VALUES LESS THAN MAXVALUE
);
```

### System Performance Metrics

```sql
-- System-wide performance and health metrics
CREATE TABLE system_performance_metrics (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    metric_date TIMESTAMP NOT NULL,
    metric_type ENUM('quest_generation', 'user_engagement', 'ai_performance', 'blockchain_sync', 'system_health') NOT NULL,
    metrics_data JSON NOT NULL COMMENT 'Detailed metrics for the type',
    performance_score DECIMAL(5,2) NOT NULL COMMENT 'Overall performance score 0-100',
    alerts_triggered JSON NULL COMMENT 'Any alerts triggered',
    optimization_opportunities JSON NULL COMMENT 'Identified optimization areas',
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Indexes
    INDEX idx_metric_type (metric_type),
    INDEX idx_metric_date (metric_date),
    INDEX idx_performance_score (performance_score)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci
PARTITION BY RANGE (UNIX_TIMESTAMP(metric_date)) (
    PARTITION p_current VALUES LESS THAN (UNIX_TIMESTAMP('2025-04-01')),
    PARTITION p_next VALUES LESS THAN (UNIX_TIMESTAMP('2025-07-01')),
    PARTITION p_future VALUES LESS THAN MAXVALUE
);
```

## 🔄 Backup and Archival Strategy

### Data Retention Policies

```sql
-- Data retention and archival policies
CREATE TABLE data_retention_policies (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    table_name VARCHAR(100) NOT NULL,
    retention_period_days INT NOT NULL,
    archival_strategy ENUM('delete', 'archive_s3', 'archive_cold_storage', 'summarize_and_delete') NOT NULL,
    partition_strategy ENUM('none', 'date_based', 'range_based', 'hash_based') DEFAULT 'none',
    compression_enabled BOOLEAN DEFAULT TRUE,
    encryption_required BOOLEAN DEFAULT FALSE,
    backup_frequency ENUM('daily', 'weekly', 'monthly') DEFAULT 'daily',
    last_cleanup_date DATE NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    
    -- Indexes
    UNIQUE KEY unique_table_policy (table_name),
    INDEX idx_retention_period (retention_period_days),
    INDEX idx_cleanup_date (last_cleanup_date)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

-- Insert retention policies
INSERT INTO data_retention_policies (table_name, retention_period_days, archival_strategy, partition_strategy) VALUES
('quest_analytics', 1095, 'archive_s3', 'date_based'), -- 3 years
('user_quest_engagement', 730, 'archive_s3', 'date_based'), -- 2 years
('ai_generation_logs', 365, 'summarize_and_delete', 'date_based'), -- 1 year
('blockchain_events', 1825, 'archive_cold_storage', 'date_based'), -- 5 years
('token_transfers', 1825, 'archive_cold_storage', 'date_based'), -- 5 years
('system_performance_metrics', 90, 'summarize_and_delete', 'date_based'); -- 3 months
```

## 🔧 Database Optimization

### Index Strategy

```sql
-- Composite indexes for common query patterns
CREATE INDEX idx_quest_user_engagement ON user_quest_engagement (user_id, quest_id, completion_status, engagement_date);
CREATE INDEX idx_quest_performance_analytics ON quest_analytics (quest_id, analytics_date, completion_rate, average_user_rating);
CREATE INDEX idx_template_usage_performance ON template_performance (template_id, performance_date, successful_generations);
CREATE INDEX idx_user_nft_ownership ON minted_tokens (user_id, is_soulbound, token_type, mint_timestamp);
CREATE INDEX idx_blockchain_processing_queue ON blockchain_events (processed, processing_attempts, network, event_type);

-- Full-text search indexes
CREATE FULLTEXT INDEX ft_quest_content_search ON quests (name, description);
CREATE FULLTEXT INDEX ft_feedback_analysis ON quest_feedback (feedback_text, improvement_suggestions);
CREATE FULLTEXT INDEX ft_community_submissions ON community_quest_submissions (title, description);
```

### Database Configuration

```sql
-- Recommended MySQL configuration for quest system
-- Add to my.cnf or equivalent

[mysqld]
# InnoDB Settings
innodb_buffer_pool_size = 4G  # Adjust based on available RAM
innodb_log_file_size = 1G
innodb_flush_log_at_trx_commit = 2  # Better performance for analytics
innodb_file_per_table = 1

# Query Cache (if using MySQL < 8.0)
query_cache_type = 1
query_cache_size = 256M

# Connection Settings
max_connections = 500
max_user_connections = 50

# Partition Settings
partition_enabled = 1

# Full-text Search Settings
ft_min_word_len = 3
ft_boolean_syntax = '+ -><()~*:""&|'
```

---

This comprehensive database schema provides the foundation for a scalable, high-performance quest generation system with robust analytics, blockchain integration, and community features while maintaining compatibility with the existing Apex Fusion platform. 