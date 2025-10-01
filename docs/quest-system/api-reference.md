# 📡 API Reference

## Overview

The Quest Generation System API provides comprehensive endpoints for managing quests, templates, analytics, and blockchain integration. This RESTful API follows Laravel conventions and includes authentication, rate limiting, and comprehensive error handling.

## 🔐 Authentication

### API Token Authentication

```http
Authorization: Bearer {api_token}
```

### Available Token Scopes

```yaml
token_scopes:
  quest:read: "Read quest data"
  quest:write: "Create and modify quests"
  quest:delete: "Delete quests"
  template:read: "Read quest templates"
  template:write: "Create and modify templates"
  analytics:read: "Access analytics data"
  generation:execute: "Execute quest generation"
  blockchain:read: "Read blockchain data"
  blockchain:write: "Trigger blockchain operations"
  admin:all: "Full administrative access"
```

### Rate Limiting

```yaml
rate_limits:
  public_endpoints: "100 requests/hour"
  authenticated_users: "1000 requests/hour"
  premium_users: "5000 requests/hour"
  admin_users: "10000 requests/hour"
  generation_endpoints: "50 requests/hour"
  ai_endpoints: "100 requests/hour"
```

## 🎯 Quest Management API

### List Quests

```http
GET /api/v1/quests
```

**Query Parameters:**
```yaml
filter:
  status: "published|draft|archived"
  category: "string"
  difficulty: "1-10"
  generated_by: "manual|ai|community|template"
  created_after: "2025-01-01"
  created_before: "2025-12-31"

pagination:
  page: 1
  per_page: 50  # max 100

sorting:
  sort_by: "created_at|name|difficulty|completion_rate"
  sort_direction: "asc|desc"

include:
  - dependencies
  - metadata
  - analytics
  - feedback
```

**Response:**
```json
{
  "data": [
    {
      "id": 123,
      "name": "Network Genesis Explorer",
      "description": "Discover the fundamentals of the Nexus network...",
      "status": "published",
      "difficulty": 3,
      "score": 1500,
      "estimated_time": 45,
      "created_at": "2025-02-15T10:30:00Z",
      "updated_at": "2025-02-15T10:30:00Z",
      "category": "network_interaction",
      "generated_by": "ai",
      "completion_stats": {
        "total_attempts": 234,
        "total_completions": 198,
        "completion_rate": 84.6,
        "average_rating": 4.3
      },
      "dependencies": [
        {
          "id": 456,
          "name": "Digital Genesis",
          "dependency_type": "linear"
        }
      ],
      "metadata": {
        "template_id": "network_interaction_basic",
        "quality_score": 8.7,
        "uniqueness_score": 9.2,
        "ai_enhancement_data": {
          "personalization_level": "high",
          "story_complexity": "medium"
        }
      },
      "nft_reward": {
        "eligible": true,
        "type": "achievement_nft",
        "rarity": "uncommon",
        "estimated_value": "0.05 ETH"
      }
    }
  ],
  "meta": {
    "current_page": 1,
    "per_page": 50,
    "total": 1247,
    "last_page": 25
  },
  "links": {
    "first": "/api/v1/quests?page=1",
    "last": "/api/v1/quests?page=25",
    "next": "/api/v1/quests?page=2",
    "prev": null
  }
}
```

### Get Quest Details

```http
GET /api/v1/quests/{id}
```

**Response:**
```json
{
  "data": {
    "id": 123,
    "name": "Network Genesis Explorer",
    "description": "Discover the fundamentals of the Nexus network through hands-on exploration and real transactions.",
    "status": "published",
    "difficulty": 3,
    "score": 1500,
    "estimated_time": 45,
    "steps": [
      {
        "id": 1,
        "name": "Connect Wallet",
        "description": "Connect your wallet to the Nexus network",
        "verification_type": "automatic",
        "verification_method": "wallet_connection_check",
        "hints": [
          "Make sure you have the latest wallet version",
          "Network RPC should be set to Nexus mainnet"
        ]
      },
      {
        "id": 2,
        "name": "First Transaction",
        "description": "Execute your first transaction on Nexus",
        "verification_type": "blockchain",
        "verification_method": "transaction_verification",
        "verification_config": {
          "min_amount": "0.01",
          "network": "nexus",
          "confirmation_blocks": 3
        }
      }
    ],
    "dependencies": [
      {
        "id": 456,
        "name": "Digital Genesis", 
        "dependency_type": "linear",
        "is_completed": true
      }
    ],
    "unlocks": [
      {
        "id": 789,
        "name": "Advanced Network Operations",
        "dependency_type": "linear"
      }
    ],
    "rewards": {
      "points": 1500,
      "nft": {
        "eligible": true,
        "type": "achievement_nft",
        "name": "Network Explorer",
        "description": "First steps into the Nexus ecosystem",
        "rarity": "uncommon",
        "utility_features": [
          "10% faster verification on network quests",
          "Access to advanced network documentation"
        ]
      },
      "soulbound": null
    },
    "analytics": {
      "completion_rate": 84.6,
      "average_completion_time": 38,
      "average_rating": 4.3,
      "total_completions": 198,
      "common_failure_points": [
        "Wallet connection issues (15%)",
        "Network configuration (8%)"
      ]
    },
    "metadata": {
      "generated_by": "ai",
      "template_id": "network_interaction_basic",
      "generation_date": "2025-02-15T10:30:00Z",
      "ai_model": "gpt-4",
      "quality_score": 8.7,
      "last_optimized": "2025-02-20T14:15:00Z"
    }
  }
}
```

### Create Quest

```http
POST /api/v1/quests
```

**Request Body:**
```json
{
  "name": "Custom Quest Name",
  "description": "Detailed quest description",
  "difficulty": 3,
  "score": 1000,
  "estimated_time": 30,
  "category": "network_interaction",
  "steps": [
    {
      "name": "Step 1",
      "description": "Step description",
      "verification_type": "automatic",
      "verification_method": "custom_check"
    }
  ],
  "dependencies": [
    {
      "quest_id": 456,
      "dependency_type": "linear"
    }
  ],
  "rewards": {
    "nft_eligible": true,
    "nft_type": "achievement_nft",
    "soulbound_eligible": false
  }
}
```

**Response:**
```json
{
  "data": {
    "id": 1248,
    "name": "Custom Quest Name",
    "status": "draft",
    "validation_results": {
      "is_valid": true,
      "quality_score": 7.8,
      "issues": [],
      "suggestions": [
        "Consider adding more detailed step descriptions",
        "Add hints for complex steps"
      ]
    },
    "created_at": "2025-02-20T15:30:00Z"
  }
}
```

## 🤖 Quest Generation API

### Generate Quests from Template

```http
POST /api/v1/quest-generation/generate
```

**Request Body:**
```json
{
  "template_id": "network_interaction_basic",
  "parameters": {
    "target_count": 5,
    "difficulty_range": [2, 4],
    "networks": ["nexus", "prime"],
    "user_personalization": {
      "user_id": 12345,
      "experience_level": "intermediate",
      "preferred_categories": ["technical", "blockchain"]
    },
    "season_context": {
      "current_season": "innovation_epoch",
      "seasonal_modifiers": true
    }
  },
  "generation_options": {
    "ai_enhancement": true,
    "uniqueness_check": true,
    "dependency_calculation": true,
    "immediate_publish": false
  }
}
```

**Response:**
```json
{
  "data": {
    "generation_session_id": "gen_abc123def456",
    "status": "completed",
    "generated_count": 5,
    "success_rate": 100,
    "generation_time_seconds": 12.3,
    "quests": [
      {
        "id": 1249,
        "name": "Nexus Transaction Mastery",
        "difficulty": 3,
        "quality_score": 8.9,
        "uniqueness_score": 9.1,
        "dependencies_calculated": 2,
        "estimated_completion_rate": 78
      }
    ],
    "metadata": {
      "ai_model_used": "gpt-4",
      "total_tokens_used": 2850,
      "cost_estimate_usd": 0.12,
      "generation_parameters": {
        "template_version": "1.2",
        "personalization_applied": true,
        "seasonal_adaptations": ["difficulty_boost", "reward_enhancement"]
      }
    }
  }
}
```

### Batch Quest Generation

```http
POST /api/v1/quest-generation/batch
```

**Request Body:**
```json
{
  "generation_jobs": [
    {
      "template_id": "network_interaction_basic",
      "target_count": 10,
      "parameters": {
        "difficulty_range": [1, 3],
        "networks": ["nexus"]
      }
    },
    {
      "template_id": "social_engagement_medium",
      "target_count": 5,
      "parameters": {
        "platforms": ["discord", "telegram"],
        "engagement_types": ["content_creation", "community_building"]
      }
    }
  ],
  "batch_options": {
    "parallel_processing": true,
    "quality_threshold": 8.0,
    "auto_publish_threshold": 8.5
  }
}
```

### Get Generation Status

```http
GET /api/v1/quest-generation/status/{session_id}
```

**Response:**
```json
{
  "data": {
    "session_id": "gen_abc123def456",
    "status": "in_progress",
    "progress_percentage": 65,
    "completed_jobs": 3,
    "total_jobs": 5,
    "estimated_completion_time": "2 minutes",
    "current_job": {
      "template_id": "social_engagement_medium",
      "status": "ai_generation",
      "progress": "Generating quest content"
    },
    "completed_quests": [
      {
        "id": 1250,
        "name": "Community Connector",
        "quality_score": 8.7
      }
    ],
    "errors": []
  }
}
```

## 📊 Analytics API

### Quest Performance Analytics

```http
GET /api/v1/analytics/quests/{id}/performance
```

**Query Parameters:**
```yaml
timeframe:
  start_date: "2025-01-01"
  end_date: "2025-02-20"
  granularity: "daily|weekly|monthly"

metrics:
  - completion_rate
  - user_ratings
  - engagement_time
  - step_analytics
  - user_feedback
```

**Response:**
```json
{
  "data": {
    "quest_id": 123,
    "timeframe": {
      "start_date": "2025-01-01",
      "end_date": "2025-02-20",
      "granularity": "weekly"
    },
    "performance_metrics": {
      "completion_rate": {
        "current": 84.6,
        "trend": "+2.3%",
        "weekly_data": [
          {"week": "2025-W01", "rate": 82.1},
          {"week": "2025-W02", "rate": 83.7},
          {"week": "2025-W03", "rate": 84.6}
        ]
      },
      "user_ratings": {
        "average": 4.3,
        "total_ratings": 156,
        "distribution": {
          "5": 68,
          "4": 52,
          "3": 28,
          "2": 6,
          "1": 2
        }
      },
      "engagement_metrics": {
        "average_completion_time": 38,
        "median_completion_time": 35,
        "session_count_average": 1.2,
        "hint_usage_rate": 23.4
      },
      "step_analytics": [
        {
          "step_id": 1,
          "completion_rate": 96.2,
          "average_time": 5,
          "common_issues": ["wallet_connection_timeout"]
        },
        {
          "step_id": 2,
          "completion_rate": 87.8,
          "average_time": 12,
          "common_issues": ["network_configuration", "insufficient_balance"]
        }
      ]
    },
    "insights": {
      "strengths": [
        "High overall completion rate",
        "Positive user feedback on clarity"
      ],
      "improvement_areas": [
        "Step 2 has higher failure rate",
        "Some users struggle with network configuration"
      ],
      "recommendations": [
        "Add more detailed network setup guide",
        "Provide troubleshooting tips for common issues"
      ]
    }
  }
}
```

### User Progress Analytics

```http
GET /api/v1/analytics/users/{id}/progress
```

**Response:**
```json
{
  "data": {
    "user_id": 12345,
    "overall_stats": {
      "total_quests_completed": 47,
      "total_points_earned": 52340,
      "current_reputation_score": 6.23,
      "completion_rate": 89.2,
      "average_quest_rating": 4.1
    },
    "pathway_progress": {
      "citizen": {
        "completed": 12,
        "total": 15,
        "progress_percentage": 80,
        "estimated_completion": "1 week"
      },
      "mason": {
        "completed": 8,
        "total": 20,
        "progress_percentage": 40,
        "estimated_completion": "3 weeks"
      },
      "sentinel": {
        "completed": 15,
        "total": 18,
        "progress_percentage": 83.3,
        "estimated_completion": "5 days"
      }
    },
    "skill_development": {
      "blockchain_interaction": 8.2,
      "community_engagement": 6.7,
      "technical_proficiency": 7.9,
      "content_creation": 5.4
    },
    "recent_achievements": [
      {
        "date": "2025-02-18",
        "type": "pathway_milestone",
        "name": "Sentinel Advanced",
        "points_earned": 2500
      }
    ],
    "nft_collection": {
      "total_nfts": 12,
      "soulbound_tokens": 3,
      "collection_value_eth": "0.45",
      "rare_items": 2
    }
  }
}
```

### System-wide Analytics

```http
GET /api/v1/analytics/system/overview
```

**Response:**
```json
{
  "data": {
    "quest_ecosystem": {
      "total_quests": 1247,
      "active_quests": 1089,
      "generated_quests": 892,
      "community_submitted": 67,
      "average_quality_score": 8.4
    },
    "user_engagement": {
      "daily_active_users": 2341,
      "weekly_active_users": 8923,
      "monthly_active_users": 25678,
      "average_session_duration": 28.5,
      "quest_completion_rate": 76.8
    },
    "content_generation": {
      "daily_generation_rate": 47,
      "ai_success_rate": 94.2,
      "average_generation_time": 8.7,
      "cost_per_quest_usd": 0.23
    },
    "blockchain_metrics": {
      "nfts_minted": 3456,
      "soulbound_tokens": 789,
      "total_value_locked_eth": "1234.56",
      "daily_blockchain_interactions": 892
    }
  }
}
```

## 🏆 NFT & Blockchain API

### Get User NFT Collection

```http
GET /api/v1/blockchain/users/{id}/nfts
```

**Query Parameters:**
```yaml
filter:
  token_type: "achievement_nft|milestone_nft|soulbound_identity"
  rarity: "common|uncommon|rare|epic|legendary"
  network: "nexus|ethereum"

include:
  - metadata
  - utility_features
  - transfer_history
```

**Response:**
```json
{
  "data": {
    "user_id": 12345,
    "wallet_address": "0x742d35Cc6635C0532925a3b8D4C3bb33bf6e6c7e",
    "collection_stats": {
      "total_nfts": 12,
      "soulbound_tokens": 3,
      "transferable_nfts": 9,
      "total_collection_value_eth": "0.45"
    },
    "nfts": [
      {
        "token_id": 1337,
        "contract_address": "0x...",
        "name": "First Light Badge",
        "description": "Commemorates first block minted on Prime network",
        "token_type": "achievement_nft",
        "rarity": "uncommon",
        "image_url": "ipfs://QmNFTImageHash",
        "animation_url": "ipfs://QmNFTAnimationHash",
        "metadata": {
          "quest_completed": "First Light",
          "completion_date": "2025-02-15T14:30:00Z",
          "network": "prime",
          "blocks_minted": 1
        },
        "utility_features": {
          "voting_weight_modifier": 1.05,
          "point_multiplier": 1.1,
          "special_access": ["stake_pool_advanced_tutorials"],
          "has_vip_status": false
        },
        "market_data": {
          "current_value_eth": "0.05",
          "floor_price_eth": "0.03",
          "last_sale_eth": "0.048"
        },
        "ownership": {
          "minted_date": "2025-02-15T14:30:00Z",
          "total_transfers": 0,
          "is_original_owner": true
        }
      }
    ],
    "soulbound_tokens": [
      {
        "token_id": 999,
        "name": "Eternal Sentinel",
        "description": "Permanent recognition as legendary network guardian",
        "achievement_type": "mastery",
        "mint_date": "2025-02-10T09:15:00Z",
        "avatar_modifications": [
          "guardian_aura_effect",
          "sentinel_emblem_overlay",
          "exclusive_color_scheme"
        ],
        "permanent_privileges": [
          "priority_network_access",
          "advanced_monitoring_tools",
          "mentor_designation"
        ]
      }
    ]
  }
}
```

### Mint NFT Reward

```http
POST /api/v1/blockchain/nfts/mint
```

**Request Body:**
```json
{
  "user_id": 12345,
  "quest_id": 123,
  "token_type": "achievement_nft",
  "rarity": "uncommon",
  "metadata": {
    "name": "Network Explorer",
    "description": "First steps into the Nexus ecosystem",
    "quest_completion_data": {
      "completion_time": 38,
      "rating_given": 5,
      "perfect_completion": true
    }
  },
  "utility_features": {
    "voting_weight_modifier": 105,
    "point_multiplier": 110,
    "special_access": ["advanced_network_docs"]
  }
}
```

**Response:**
```json
{
  "data": {
    "mint_request_id": "mint_abc123",
    "status": "pending",
    "estimated_completion_time": "2-5 minutes",
    "transaction_hash": null,
    "gas_estimate": {
      "gas_limit": 150000,
      "gas_price_gwei": 25,
      "estimated_cost_eth": "0.00375"
    },
    "metadata_uri": "ipfs://QmNewMetadataHash"
  }
}
```

### Get Minting Status

```http
GET /api/v1/blockchain/nfts/mint/{request_id}/status
```

**Response:**
```json
{
  "data": {
    "mint_request_id": "mint_abc123",
    "status": "completed",
    "transaction_hash": "0x8ba1f109551bD432803012645Hac136c44661c93",
    "block_number": 12345678,
    "token_id": 1338,
    "gas_used": 147532,
    "actual_cost_eth": "0.003688",
    "confirmation_count": 12,
    "metadata_uri": "ipfs://QmNewMetadataHash",
    "nft_details": {
      "contract_address": "0x...",
      "token_id": 1338,
      "owner_address": "0x742d35Cc6635C0532925a3b8D4C3bb33bf6e6c7e"
    }
  }
}
```

## 🏅 Achievement Badges API

### Get User Badges

```http
GET /api/v1/users/{id}/badges
```

**Query Parameters:**
```yaml
filter:
  category: "citizen|mason|sentinel|general"
  rarity: "common|uncommon|rare|epic"
  is_showcased: true

include:
  - progress_data
  - earned_context
```

**Response:**
```json
{
  "data": {
    "user_id": 12345,
    "total_badges": 23,
    "badges_by_category": {
      "citizen": 8,
      "mason": 6,
      "sentinel": 4,
      "general": 5
    },
    "badges": [
      {
        "id": 456,
        "badge_key": "first_quest_completed",
        "name": "Quest Pioneer",
        "description": "Completed your first quest in the Apex Fusion ecosystem",
        "category": "general",
        "rarity_level": "common",
        "badge_image_url": "https://storage.apex.com/badges/quest_pioneer.png",
        "earned_at": "2025-02-15T10:30:00Z",
        "earned_from_quest": {
          "id": 123,
          "name": "Digital Genesis"
        },
        "is_showcased": true,
        "showcase_order": 1
      }
    ],
    "showcased_badges": [
      {
        "id": 456,
        "name": "Quest Pioneer",
        "badge_image_url": "https://storage.apex.com/badges/quest_pioneer.png"
      }
    ]
  }
}
```

### Update Badge Showcase

```http
PATCH /api/v1/users/{id}/badges/showcase
```

**Request Body:**
```json
{
  "showcased_badges": [
    {"badge_id": 456, "order": 1},
    {"badge_id": 789, "order": 2},
    {"badge_id": 321, "order": 3}
  ]
}
```

## 🎨 AI Image Generation API

### Generate Quest Cover

```http
POST /api/v1/ai/generate-image/quest-cover
```

**Request Body:**
```json
{
  "quest_id": 123,
  "quest_name": "Network Genesis Explorer",
  "category": "network_interaction",
  "difficulty": 3,
  "story_theme": "discovery and exploration",
  "visual_style": "futuristic",
  "custom_prompt_additions": "with glowing blockchain nodes"
}
```

**Response:**
```json
{
  "data": {
    "generation_id": "img_gen_abc123",
    "status": "completed",
    "image_url": "https://storage.apex.com/quest-covers/123_cover.png",
    "ipfs_hash": "QmImageHash123",
    "generation_metadata": {
              "ai_service": "gpt-image-1",
      "prompt_used": "Create a futuristic quest cover for 'Network Genesis Explorer'...",
      "generation_time": 8.2,
      "cost_usd": 0.04
    }
  }
}
```

### Generate Achievement Badge

```http
POST /api/v1/ai/generate-image/badge
```

**Request Body:**
```json
{
  "achievement_name": "First Light Pioneer",
  "description": "First user to mint a block on Prime network",
  "category": "sentinel",
  "rarity": "uncommon",
  "visual_elements": ["blockchain", "light", "pioneering"]
}
```

### Generate NFT Artwork

```http
POST /api/v1/ai/generate-image/nft-artwork
```

**Request Body:**
```json
{
  "achievement_name": "Mainnet Master",
  "category": "mason",
  "rarity": "rare",
  "theme": "technical mastery",
  "blockchain_network": "nexus",
  "custom_attributes": {
    "completion_time": "fast",
    "innovation_level": "high"
  }
}
```

**Response:**
```json
{
  "data": {
    "generation_id": "nft_gen_def456",
    "status": "completed",
    "artwork": {
      "image_url": "ipfs://QmNFTArtworkHash",
      "metadata_url": "ipfs://QmNFTMetadataHash",
      "animation_url": null
    },
    "metadata": {
      "name": "Mainnet Master",
      "description": "Achievement NFT for demonstrating technical mastery...",
      "attributes": [
        {"trait_type": "Category", "value": "Mason"},
        {"trait_type": "Rarity", "value": "Rare"},
        {"trait_type": "Network", "value": "Nexus"}
      ]
    },
    "generation_details": {
      "prompt_used": "Create a rare NFT artwork representing technical mastery...",
      "cost_usd": 0.04,
      "generation_time": 12.3
    }
  }
}
```

### Get Image Generation Status

```http
GET /api/v1/ai/generate-image/{generation_id}/status
```

**Response:**
```json
{
  "data": {
    "generation_id": "img_gen_abc123",
    "status": "processing",
    "progress_percentage": 65,
    "estimated_completion": "30 seconds",
    "current_step": "ai_generation",
    "error_message": null,
    "retry_count": 0
  }
}
```

## 🎨 Template Management API

### List Templates

```http
GET /api/v1/templates
```

**Query Parameters:**
```yaml
filter:
  category: "network_interaction|social_engagement|skill_development"
  is_active: true
  approval_status: "approved|pending|rejected"

include:
  - performance_metrics
  - usage_statistics
```

**Response:**
```json
{
  "data": [
    {
      "id": 1,
      "template_id": "network_interaction_basic",
      "name": "Basic Network Interaction",
      "category": "network_interaction",
      "description": "Template for creating basic blockchain network interaction quests",
      "version": "1.2",
      "is_active": true,
      "approval_status": "approved",
      "created_by": {
        "id": 456,
        "name": "Template Creator"
      },
      "performance_metrics": {
        "usage_count": 127,
        "success_rate": 94.2,
        "average_quality_score": 8.6,
        "last_used": "2025-02-20T10:30:00Z"
      },
      "template_structure": {
        "variables_count": 8,
        "constraints_count": 12,
        "difficulty_range": [1, 5],
        "estimated_time_range": [15, 60]
      }
    }
  ]
}
```

### Create Template

```http
POST /api/v1/templates
```

**Request Body:**
```json
{
  "template_id": "custom_template_v1",
  "name": "Custom Quest Template",
  "category": "skill_development",
  "description": "Template for skill-based learning quests",
  "template_structure": {
    "metadata": {
      "difficulty_range": [2, 6],
      "estimated_completion_time": "30-90 minutes",
      "tags": ["learning", "skill", "development"]
    },
    "variables": [
      {
        "name": "skill_area",
        "type": "enum",
        "options": ["coding", "design", "analysis"],
        "required": true
      }
    ],
    "content_template": {
      "name": "Master {skill_area|capitalize} Fundamentals",
      "description": "Develop your {skill_area} skills through hands-on practice"
    }
  }
}
```

### Template Performance

```http
GET /api/v1/templates/{id}/performance
```

**Response:**
```json
{
  "data": {
    "template_id": "network_interaction_basic",
    "performance_overview": {
      "total_generations": 127,
      "successful_generations": 119,
      "success_rate": 93.7,
      "average_quality_score": 8.6,
      "average_generation_time": 6.2
    },
    "generated_quest_performance": {
      "average_completion_rate": 78.4,
      "average_user_rating": 4.2,
      "total_user_completions": 1847
    },
    "optimization_suggestions": [
      {
        "type": "variable_optimization",
        "suggestion": "Consider expanding network options to include Layer 2 solutions",
        "confidence": 0.85
      },
      {
        "type": "story_enhancement",
        "suggestion": "Add more context about why network interaction matters",
        "confidence": 0.72
      }
    ],
    "usage_trends": {
      "daily_usage": [
        {"date": "2025-02-15", "generations": 8},
        {"date": "2025-02-16", "generations": 12},
        {"date": "2025-02-17", "generations": 6}
      ]
    }
  }
}
```

## 🏘️ Community API

### Submit Quest Proposal

```http
POST /api/v1/community/quest-submissions
```

**Request Body:**
```json
{
  "title": "DeFi Yield Farming Challenge",
  "description": "Learn yield farming by providing liquidity to Nexus DEX pools",
  "category": "defi_interaction",
  "difficulty_suggested": 5,
  "estimated_time_minutes": 90,
  "objectives": [
    "Understand liquidity pool mechanics",
    "Provide liquidity to at least 2 pools",
    "Monitor yield for 24 hours",
    "Calculate impermanent loss"
  ],
  "verification_method": "Smart contract interaction verification + screenshot of yield dashboard",
  "suggested_rewards": {
    "points": 3000,
    "nft_eligible": true,
    "nft_description": "DeFi Pioneer badge for early yield farmers"
  },
  "required_skills": ["wallet_management", "defi_basics", "risk_assessment"],
  "inspiration_source": "Growing DeFi adoption on Nexus network"
}
```

**Response:**
```json
{
  "data": {
    "submission_id": 789,
    "status": "submitted",
    "automated_screening": {
      "content_safety": "passed",
      "technical_feasibility": "passed",
      "uniqueness_check": "passed",
      "estimated_quality": 7.8
    },
    "next_steps": [
      "Community voting period (7 days)",
      "Expert technical review",
      "Final admin approval"
    ],
    "estimated_review_time": "10-14 days"
  }
}
```

### Get Community Submissions

```http
GET /api/v1/community/quest-submissions
```

**Query Parameters:**
```yaml
filter:
  status: "submitted|under_review|approved|rejected"
  category: "string"
  submitter_id: "integer"

sort:
  sort_by: "created_at|community_score|title"
  sort_direction: "asc|desc"
```

### Vote on Community Submission

```http
POST /api/v1/community/quest-submissions/{id}/vote
```

**Request Body:**
```json
{
  "vote": 4,
  "feedback": "Great idea! Love the practical DeFi education approach. Maybe add more beginner-friendly explanations.",
  "vote_categories": {
    "educational_value": 5,
    "feasibility": 4,
    "engagement": 4,
    "innovation": 3
  }
}
```

## 🔍 Search & Discovery API

### Search Quests

```http
GET /api/v1/search/quests
```

**Query Parameters:**
```yaml
query: "blockchain network tutorial"
filters:
  difficulty: [1, 2, 3]
  category: ["network_interaction", "tutorial"]
  estimated_time: {"min": 15, "max": 60}
  has_nft_reward: true

pagination:
  page: 1
  per_page: 20

sort:
  sort_by: "relevance|rating|completion_rate|created_at"
  sort_direction: "desc"
```

**Response:**
```json
{
  "data": {
    "query": "blockchain network tutorial",
    "total_results": 47,
    "results": [
      {
        "id": 123,
        "name": "Network Genesis Explorer",
        "description": "Discover the fundamentals of the Nexus network...",
        "relevance_score": 0.92,
        "match_highlights": {
          "name": "Network Genesis Explorer",
          "description": "...fundamentals of the <em>Nexus network</em>..."
        },
        "quick_stats": {
          "difficulty": 3,
          "completion_rate": 84.6,
          "rating": 4.3,
          "estimated_time": 45
        }
      }
    ],
    "facets": {
      "categories": [
        {"name": "network_interaction", "count": 28},
        {"name": "tutorial", "count": 19}
      ],
      "difficulty_levels": [
        {"level": 1, "count": 12},
        {"level": 2, "count": 18},
        {"level": 3, "count": 17}
      ]
    }
  }
}
```

### Get Personalized Recommendations

```http
GET /api/v1/recommendations/quests
```

**Query Parameters:**
```yaml
user_id: 12345
count: 10
include_explanations: true
recommendation_types:
  - next_in_pathway
  - skill_development
  - similar_interests
  - trending
```

**Response:**
```json
{
  "data": {
    "user_id": 12345,
    "recommendations": [
      {
        "quest_id": 456,
        "name": "Advanced Smart Contracts",
        "recommendation_type": "next_in_pathway",
        "confidence_score": 0.89,
        "explanation": "Based on your recent completion of 'Smart Contract Basics' and your Mason pathway progress",
        "estimated_engagement": 0.85,
        "predicted_completion_rate": 0.78
      },
      {
        "quest_id": 789,
        "name": "Community Leadership Challenge",
        "recommendation_type": "skill_development",
        "confidence_score": 0.76,
        "explanation": "Your social engagement scores suggest you'd excel at leadership-focused content",
        "estimated_engagement": 0.72
      }
    ],
    "recommendation_metadata": {
      "generated_at": "2025-02-20T15:30:00Z",
      "algorithm_version": "v2.1",
      "user_profile_factors": [
        "pathway_progress",
        "skill_development_history",
        "social_engagement_preference",
        "completion_patterns"
      ]
    }
  }
}
```

## 🚨 Error Handling

### Standard Error Response Format

```json
{
  "error": {
    "code": "VALIDATION_ERROR",
    "message": "The request contains invalid parameters",
    "details": {
      "field": "difficulty",
      "issue": "Value must be between 1 and 10"
    },
    "timestamp": "2025-02-20T15:30:00Z",
    "request_id": "req_abc123def456"
  }
}
```

### Common Error Codes

```yaml
error_codes:
  AUTHENTICATION_REQUIRED: 401
  INSUFFICIENT_PERMISSIONS: 403
  RESOURCE_NOT_FOUND: 404
  VALIDATION_ERROR: 422
  RATE_LIMIT_EXCEEDED: 429
  GENERATION_FAILED: 500
  AI_SERVICE_UNAVAILABLE: 503
  BLOCKCHAIN_ERROR: 502
```

## 🔧 Webhooks

### Webhook Events

```yaml
webhook_events:
  quest.completed:
    description: "User completed a quest"
    payload:
      user_id: integer
      quest_id: integer
      completion_time: integer
      rating: integer
      rewards_earned: object
      
  nft.minted:
    description: "NFT successfully minted"
    payload:
      user_id: integer
      token_id: integer
      contract_address: string
      transaction_hash: string
      
  quest.generated:
    description: "New quest generated via AI"
    payload:
      quest_id: integer
      template_id: string
      quality_score: float
      generation_session_id: string
```

### Webhook Configuration

```http
POST /api/v1/webhooks
```

**Request Body:**
```json
{
  "url": "https://your-app.com/webhooks/apex-fusion",
  "events": ["quest.completed", "nft.minted"],
  "secret": "your_webhook_secret",
  "active": true
}
```

---

This API Reference provides comprehensive documentation for all endpoints in the Quest Generation System, including authentication, request/response formats, error handling, and practical examples for integration. 