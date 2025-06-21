# 🎖️ Scoring & NFT System

## Overview

The Scoring & NFT System provides a comprehensive rewards framework that combines traditional point-based progression with blockchain-native NFT and Soulbound token rewards. This system creates tangible value for user achievements while maintaining the existing reputation scoring algorithm and extending it with meaningful digital asset rewards.

**Note**: Soulbound tokens use identical infrastructure to NFTs - same Rep Score Services integration, same IPFS storage, same metadata structure. The only difference is setting `is_transferable = false` during minting. This makes them trivial to implement once NFT infrastructure exists.

## 🏅 Three-Tier Reward System (Optimized)

### 1. Achievement Badges (Database-Stored)
- **Purpose**: Traditional achievement recognition within the platform
- **Storage**: Database-only, displayed as avatar overlays and in user profiles
- **Transferability**: Not transferable, account-bound
- **Visual**: Manual templates + selective gpt-image-1 for milestone badges
- **Frequency**: 80% of all quest completions
- **Integration**: CSS overlays on existing 5-tier avatar system
- **Examples**: "First Quest Completed", "Weekly Streak", "Community Helper"

### 2. NFT Rewards (Blockchain-Native, Transferable)
- **Purpose**: Major achievements with marketplace value
- **Storage**: Minted on blockchain via Rep Score Services + IPFS
- **Transferability**: Fully transferable, can be traded
- **Visual**: Manual artwork + selective gpt-image-1 for unique pieces
- **Frequency**: 15% of quest completions (significant milestones)
- **Integration**: Special avatar frames and marketplace presence
- **Examples**: "First Light Badge", "Mainnet Master", "Rare Evo Pioneer"

### 3. Soulbound Tokens (Blockchain-Native, Non-Transferable)
- **Purpose**: Permanent identity modifications and status recognition
- **Storage**: Same as NFTs - Rep Score Services + IPFS (just `is_transferable = false`)
- **Transferability**: Permanently bound to user wallet
- **Visual**: Avatar modifications and special effects via CSS/WebGL
- **Frequency**: 5% of quest completions (legendary achievements only)
- **Integration**: Avatar effects and exclusive privileges
- **Examples**: "Eternal Sentinel", "Genesis Pioneer", "Convergence Avatar"

## 📊 Enhanced Scoring Framework

### Integration with Existing Reputation System

```yaml
scoring_integration:
  existing_formula:
    base_formula: "1 + (9 * x⁴) / (x⁴ + 10000x³ + 100x²)"
    current_behavior:
      - 25_points: "~1.0001 score"
      - 100_points: "~1.0036 score"
      - 500_points: "~1.17 score"
      - 1000_points: "~2.47 score"
      - 2000_points: "~4.35 score"
      - 5000_points: "~7.12 score"
      - 10000_points: "~8.52 score"
  
  quest_integration:
    point_scaling:
      foundation_quests: "100-500 points"
      specialization_quests: "500-2000 points"
      mastery_quests: "2000-5000 points"
      cross_path_quests: "3000-7500 points"
      event_quests: "5000-10000 points"
      master_tier_quests: "10000+ points"
    
    multipliers:
      first_completion: "1.0x base points"
      perfect_completion: "1.2x base points"
      speed_bonus: "1.1x base points"
      collaboration_bonus: "1.15x base points"
      innovation_bonus: "1.3x base points"
      community_recognition: "1.25x base points"
```

### Dynamic Point Calculation

```php
<?php
// app/Services/Scoring/QuestScoringService.php

class QuestScoringService
{
    /**
     * Calculate total points for quest completion
     */
    public function calculateQuestPoints(Quest $quest, User $user, array $completionData): int
    {
        $basePoints = $quest->score;
        $multipliers = $this->calculateMultipliers($quest, $user, $completionData);
        $bonuses = $this->calculateBonuses($quest, $user, $completionData);
        
        $totalPoints = $basePoints * $multipliers['total'] + $bonuses['total'];
        
        // Apply ecosystem state modifiers
        $ecosystemModifier = $this->getEcosystemModifier();
        $finalPoints = $totalPoints * $ecosystemModifier;
        
        return max(1, round($finalPoints));
    }
    
    /**
     * Calculate completion multipliers
     */
    private function calculateMultipliers(Quest $quest, User $user, array $completionData): array
    {
        $multipliers = [
            'base' => 1.0,
            'first_time' => $this->isFirstTimeCompletion($quest, $user) ? 1.0 : 1.0,
            'perfect_completion' => $completionData['perfect_completion'] ? 1.2 : 1.0,
            'speed_bonus' => $this->calculateSpeedMultiplier($quest, $completionData['completion_time']),
            'difficulty_bonus' => $this->calculateDifficultyMultiplier($quest, $user),
            'collaboration' => $completionData['team_completion'] ? 1.15 : 1.0,
            'innovation' => $completionData['innovative_approach'] ? 1.3 : 1.0,
            'community_recognition' => $completionData['community_votes'] > 10 ? 1.25 : 1.0
        ];
        
        $multipliers['total'] = array_product($multipliers);
        
        return $multipliers;
    }
    
    /**
     * Calculate bonus points
     */
    private function calculateBonuses(Quest $quest, User $user, array $completionData): array
    {
        $bonuses = [
            'streak_bonus' => $this->calculateStreakBonus($user),
            'milestone_bonus' => $this->calculateMilestoneBonus($user, $quest),
            'seasonal_bonus' => $this->calculateSeasonalBonus($quest),
            'event_bonus' => $this->calculateEventBonus($quest),
            'mentorship_bonus' => $completionData['helped_others'] ? 100 : 0,
            'feedback_bonus' => $completionData['provided_feedback'] ? 50 : 0
        ];
        
        $bonuses['total'] = array_sum($bonuses);
        
        return $bonuses;
    }
    
    /**
     * Calculate ecosystem state modifier
     */
    private function getEcosystemModifier(): float
    {
        $ecosystemState = $this->ecosystemAnalytics->getCurrentState();
        
        $modifiers = [
            // Increase rewards during low activity periods
            'activity_level' => $ecosystemState['activity_level'] < 0.7 ? 1.1 : 1.0,
            
            // Special events boost
            'special_events' => $ecosystemState['has_active_events'] ? 1.15 : 1.0,
            
            // Network health bonus
            'network_health' => $ecosystemState['network_health'] > 0.9 ? 1.05 : 1.0,
            
            // Community engagement boost
            'community_engagement' => $ecosystemState['community_engagement'] > 0.8 ? 1.1 : 1.0
        ];
        
        return array_product($modifiers);
    }
}
```

## 🏆 NFT Reward System

### NFT Types and Categories

```yaml
nft_categories:
  achievement_nfts:
    purpose: "Commemorate specific accomplishments"
    transferable: true
    characteristics:
      - unique_artwork_per_achievement
      - completion_timestamp
      - achievement_metadata
      - rarity_tiers
    
    examples:
      first_light_badge:
        name: "First Light"
        description: "Commemorates your first block minted on Prime network"
        rarity: "uncommon"
        utility: "10% faster verification on future stake pool quests"
        
      mainnet_master:
        name: "Mainnet Master"
        description: "Successfully deployed and managed mainnet application"
        rarity: "rare"
        utility: "Access to exclusive developer channels and early feature previews"
        
      rare_evo_pioneer:
        name: "Rare Evo Pioneer"
        description: "Attended Rare Evo 2025 conference"
        rarity: "legendary"
        utility: "Permanent access to conference recordings and exclusive networking"
  
  milestone_nfts:
    purpose: "Mark significant journey milestones"
    transferable: true
    characteristics:
      - progressive_design_evolution
      - journey_statistics
      - personal_achievement_data
      - future_utility_potential
    
    examples:
      citizen_graduate:
        name: "Citizen Graduate"
        description: "Completed the Citizen specialization path"
        rarity: "uncommon"
        utility: "Enhanced community features and voting power"
        
      convergence_avatar:
        name: "Convergence Avatar"
        description: "Achieved mastery across multiple specialization paths"
        rarity: "mythic"
        utility: "Maximum ecosystem privileges and mentorship opportunities"
  
  seasonal_nfts:
    purpose: "Limited-time seasonal achievements"
    transferable: true
    characteristics:
      - time_limited_availability
      - seasonal_artwork_themes
      - exclusive_story_elements
      - collector_value
    
    examples:
      genesis_season_champion:
        name: "Genesis Season Champion"
        description: "Top performer during the Genesis Season"
        rarity: "legendary"
        utility: "Permanent 5% point bonus and exclusive champion badge"
  
  collaboration_nfts:
    purpose: "Recognize team achievements and partnerships"
    transferable: true
    characteristics:
      - shared_achievement_recognition
      - team_member_attribution
      - collaborative_artwork
      - group_utility_benefits
    
    examples:
      ecosystem_builders:
        name: "Ecosystem Builders"
        description: "Collaborated on major ecosystem development project"
        rarity: "rare"
        utility: "Access to developer DAO and governance participation"
```

### NFT Metadata Standard

```json
{
  "name": "First Light Badge",
  "description": "Commemorates the first block minted on Prime network",
  "image": "ipfs://QmNFTImageHash",
  "animation_url": "ipfs://QmNFTAnimationHash",
  "attributes": [
    {
      "trait_type": "Achievement Type",
      "value": "Network Milestone"
    },
    {
      "trait_type": "Network",
      "value": "Prime"
    },
    {
      "trait_type": "Rarity",
      "value": "Uncommon"
    },
    {
      "trait_type": "Completion Date",
      "value": "2025-02-15T14:30:00Z"
    },
    {
      "trait_type": "Blocks Minted",
      "value": 1,
      "display_type": "number"
    },
    {
      "trait_type": "Quest Points Earned",
      "value": 2500,
      "display_type": "number"
    },
    {
      "trait_type": "Completion Time",
      "value": 1800,
      "display_type": "duration"
    }
  ],
  "apex_fusion_metadata": {
    "quest_id": 4,
    "user_id": 12345,
    "completion_hash": "0x...",
    "verification_method": "blockchain",
    "ecosystem_state_snapshot": {
      "total_users": 8543,
      "total_blocks_minted": 245789,
      "network_health": 0.97
    },
    "utility_features": {
      "verification_speed_bonus": 0.1,
      "special_access": ["stake_pool_advanced_tutorials"],
      "voting_weight_modifier": 1.05
    }
  }
}
```

## 🔗 Soulbound Token System

### Soulbound Token Characteristics

```yaml
soulbound_system:
  definition:
    transferable: false
    permanent: true
    identity_bound: true
    utility_focus: "avatar enhancement and ecosystem privileges"
  
  soulbound_categories:
    identity_modifiers:
      purpose: "Permanently modify user's digital identity"
      examples:
        eternal_sentinel:
          name: "Eternal Sentinel"
          description: "Permanent recognition as a legendary network guardian"
          avatar_modifications:
            - special_aura_effect
            - guardian_emblem_overlay
            - exclusive_color_scheme
          privileges:
            - priority_network_access
            - advanced_monitoring_tools
            - mentor_designation
        
        wisdom_keeper:
          name: "Wisdom Keeper"
          description: "Recognized master of ecosystem knowledge"
          avatar_modifications:
            - knowledge_crystal_accessory
            - enlightened_glow_effect
            - ancient_symbols_overlay
          privileges:
            - content_creation_privileges
            - community_moderation_rights
            - educational_resource_access
    
    skill_certifications:
      purpose: "Permanent skill and knowledge verification"
      examples:
        blockchain_architect:
          name: "Blockchain Architect"
          description: "Certified blockchain development expertise"
          avatar_modifications:
            - architect_tools_display
            - blueprint_background_effect
            - innovation_particle_system
          privileges:
            - technical_review_participation
            - advanced_developer_resources
            - architecture_proposal_rights
        
        community_catalyst:
          name: "Community Catalyst"
          description: "Proven community building and leadership skills"
          avatar_modifications:
            - leadership_crown_accessory
            - community_bond_visualization
            - inspiration_aura_effect
          privileges:
            - event_organization_tools
            - community_funding_access
            - governance_proposal_creation
    
    achievement_permanents:
      purpose: "Irreversible achievement recognition"
      examples:
        genesis_pioneer:
          name: "Genesis Pioneer"
          description: "Among the first 100 users to complete the Genesis Path"
          avatar_modifications:
            - pioneer_badge_permanent
            - historical_timeline_display
            - founder_frame_effect
          privileges:
            - historical_documentation_access
            - legacy_project_participation
            - founder_event_invitations
```

### Avatar Integration System

```php
<?php
// app/Services/Avatar/SoulboundAvatarService.php

class SoulboundAvatarService
{
    /**
     * Apply soulbound token effects to user avatar
     */
    public function applySoulboundEffects(User $user): array
    {
        $soulboundTokens = $this->getUserSoulboundTokens($user);
        $avatarModifications = [];
        
        foreach ($soulboundTokens as $token) {
            $effects = $this->extractAvatarEffects($token);
            $avatarModifications = $this->mergeAvatarEffects($avatarModifications, $effects);
        }
        
        return [
            'visual_effects' => $avatarModifications['visual'],
            'background_effects' => $avatarModifications['background'],
            'particle_systems' => $avatarModifications['particles'],
            'accessories' => $avatarModifications['accessories'],
            'aura_effects' => $avatarModifications['aura'],
            'special_animations' => $avatarModifications['animations']
        ];
    }
    
    /**
     * Generate avatar preview with all effects
     */
    public function generateAvatarPreview(User $user, array $additionalEffects = []): string
    {
        $currentEffects = $this->applySoulboundEffects($user);
        $allEffects = array_merge_recursive($currentEffects, $additionalEffects);
        
        // Generate avatar image with all effects applied
        $avatarRenderer = new AvatarRenderer();
        $avatarImage = $avatarRenderer->render($user->base_avatar, $allEffects);
        
        // Upload to IPFS for permanent storage
        $ipfsHash = $this->ipfsService->upload($avatarImage);
        
        return $ipfsHash;
    }
}
```

## 🔧 Blockchain Integration Architecture

### Rep Score Services Integration

The system integrates with the existing Rep Score Services for all blockchain operations:

```php
<?php
// app/Services/Blockchain/RepScoreService.php

class RepScoreService
{
    private string $baseUrl;
    private HttpClient $client;
    
    /**
     * Mint NFT via Rep Score Services
     */
    public function mintNFT(array $nftData): array
    {
        return $this->client->post('/nfts/mint', [
            'recipient' => $nftData['user_wallet'],
            'name' => $nftData['name'],
            'description' => $nftData['description'],
            'attributes' => json_encode($nftData['attributes']),
            'type' => $nftData['is_soulbound'] ? 'soulbound' : 'regular',
            'usePinata' => true, // Use IPFS storage
            'centralizedUrl' => $nftData['fallback_url'] ?? null
        ]);
    }
    
    /**
     * Check minting status
     */
    public function getMintingStatus(string $requestId): array
    {
        return $this->client->get("/nfts/mint/{$requestId}/status");
    }
    
    /**
     * Execute smart contract function
     */
    public function executeContract(array $contractData): array
    {
        return $this->client->post('/transactions/execute-transaction', [
            'contractAddress' => $contractData['address'],
            'abi' => $contractData['abi'],
            'functionName' => $contractData['function'],
            'parameters' => $contractData['params'],
            'value' => $contractData['value'] ?? '0'
        ]);
    }
}
```

### Smart Contract System

```solidity
// ApexFusionNFT.sol
pragma solidity ^0.8.19;

import "@openzeppelin/contracts/token/ERC721/ERC721.sol";
import "@openzeppelin/contracts/token/ERC721/extensions/ERC721URIStorage.sol";
import "@openzeppelin/contracts/access/AccessControl.sol";
import "@openzeppelin/contracts/utils/Counters.sol";

contract ApexFusionNFT is ERC721, ERC721URIStorage, AccessControl {
    using Counters for Counters.Counter;
    
    bytes32 public constant MINTER_ROLE = keccak256("MINTER_ROLE");
    Counters.Counter private _tokenIds;
    
    // Quest completion verification
    mapping(uint256 => QuestCompletion) public questCompletions;
    
    // NFT utility features
    mapping(uint256 => UtilityFeatures) public nftUtilities;
    
    struct QuestCompletion {
        uint256 questId;
        address user;
        uint256 completionTimestamp;
        bytes32 verificationHash;
        uint256 pointsEarned;
    }
    
    struct UtilityFeatures {
        uint256 votingWeightModifier; // basis points (100 = 1%)
        uint256 pointMultiplier; // basis points (110 = 1.1x)
        string[] specialAccess; // array of special access keys
        bool hasVIPStatus;
    }
    
    constructor() ERC721("Apex Fusion Achievement", "AFA") {
        _grantRole(DEFAULT_ADMIN_ROLE, msg.sender);
        _grantRole(MINTER_ROLE, msg.sender);
    }
    
    function mintQuestNFT(
        address to,
        string memory tokenURI,
        uint256 questId,
        bytes32 verificationHash,
        uint256 pointsEarned
    ) public onlyRole(MINTER_ROLE) returns (uint256) {
        _tokenIds.increment();
        uint256 tokenId = _tokenIds.current();
        
        _mint(to, tokenId);
        _setTokenURI(tokenId, tokenURI);
        
        questCompletions[tokenId] = QuestCompletion({
            questId: questId,
            user: to,
            completionTimestamp: block.timestamp,
            verificationHash: verificationHash,
            pointsEarned: pointsEarned
        });
        
        return tokenId;
    }
    
    function setNFTUtility(
        uint256 tokenId,
        uint256 votingWeight,
        uint256 pointMultiplier,
        string[] memory specialAccess,
        bool vipStatus
    ) public onlyRole(DEFAULT_ADMIN_ROLE) {
        require(_exists(tokenId), "Token does not exist");
        
        nftUtilities[tokenId] = UtilityFeatures({
            votingWeightModifier: votingWeight,
            pointMultiplier: pointMultiplier,
            specialAccess: specialAccess,
            hasVIPStatus: vipStatus
        });
    }
    
    // Override functions for proper inheritance
    function _burn(uint256 tokenId) internal override(ERC721, ERC721URIStorage) {
        super._burn(tokenId);
    }
    
    function tokenURI(uint256 tokenId) public view override(ERC721, ERC721URIStorage) returns (string memory) {
        return super.tokenURI(tokenId);
    }
    
    function supportsInterface(bytes4 interfaceId) public view override(ERC721, AccessControl) returns (bool) {
        return super.supportsInterface(interfaceId);
    }
}
```

```solidity
// ApexFusionSoulbound.sol
pragma solidity ^0.8.19;

import "@openzeppelin/contracts/token/ERC721/ERC721.sol";
import "@openzeppelin/contracts/token/ERC721/extensions/ERC721URIStorage.sol";
import "@openzeppelin/contracts/access/AccessControl.sol";

contract ApexFusionSoulbound is ERC721, ERC721URIStorage, AccessControl {
    bytes32 public constant MINTER_ROLE = keccak256("MINTER_ROLE");
    
    // Soulbound specific mappings
    mapping(uint256 => SoulboundMetadata) public soulboundData;
    mapping(address => uint256[]) public userSoulbounds;
    
    struct SoulboundMetadata {
        uint256 achievementType;
        uint256 mintTimestamp;
        bytes32 achievementHash;
        string[] avatarModifications;
        string[] privileges;
    }
    
    constructor() ERC721("Apex Fusion Soulbound", "AFS") {
        _grantRole(DEFAULT_ADMIN_ROLE, msg.sender);
        _grantRole(MINTER_ROLE, msg.sender);
    }
    
    // Override transfer functions to make tokens soulbound
    function _transfer(address from, address to, uint256 tokenId) internal override {
        revert("Soulbound tokens cannot be transferred");
    }
    
    function approve(address to, uint256 tokenId) public override {
        revert("Soulbound tokens cannot be approved for transfer");
    }
    
    function setApprovalForAll(address operator, bool approved) public override {
        revert("Soulbound tokens cannot be approved for transfer");
    }
    
    function mintSoulbound(
        address to,
        string memory tokenURI,
        uint256 achievementType,
        bytes32 achievementHash,
        string[] memory avatarMods,
        string[] memory privileges
    ) public onlyRole(MINTER_ROLE) returns (uint256) {
        uint256 tokenId = uint256(keccak256(abi.encodePacked(to, achievementType, block.timestamp)));
        
        _mint(to, tokenId);
        _setTokenURI(tokenId, tokenURI);
        
        soulboundData[tokenId] = SoulboundMetadata({
            achievementType: achievementType,
            mintTimestamp: block.timestamp,
            achievementHash: achievementHash,
            avatarModifications: avatarMods,
            privileges: privileges
        });
        
        userSoulbounds[to].push(tokenId);
        
        return tokenId;
    }
    
    function getUserSoulbounds(address user) public view returns (uint256[] memory) {
        return userSoulbounds[user];
    }
}
```

### Blockchain Event Monitoring

```php
<?php
// app/Services/Blockchain/EventMonitorService.php

class EventMonitorService
{
    /**
     * Monitor blockchain events for NFT transfers and minting
     */
    public function monitorNFTEvents(): void
    {
        $this->monitorMintEvents();
        $this->monitorTransferEvents();
        $this->monitorUtilityUpdates();
    }
    
    /**
     * Process NFT mint events
     */
    private function monitorMintEvents(): void
    {
        $web3 = $this->getWeb3Connection();
        $contract = $this->getNFTContract($web3);
        
        $filter = [
            'fromBlock' => $this->getLastProcessedBlock(),
            'toBlock' => 'latest',
            'topics' => [
                $this->getEventSignature('Transfer'),
                '0x0000000000000000000000000000000000000000000000000000000000000000', // from: null address (mint)
            ]
        ];
        
        $logs = $web3->eth->getLogs($filter);
        
        foreach ($logs as $log) {
            $this->processMintEvent($log);
        }
    }
    
    /**
     * Process NFT transfer events
     */
    private function monitorTransferEvents(): void
    {
        $web3 = $this->getWeb3Connection();
        $contract = $this->getNFTContract($web3);
        
        $filter = [
            'fromBlock' => $this->getLastProcessedBlock(),
            'toBlock' => 'latest',
            'topics' => [
                $this->getEventSignature('Transfer')
            ]
        ];
        
        $logs = $web3->eth->getLogs($filter);
        
        foreach ($logs as $log) {
            if ($this->isTransferEvent($log)) {
                $this->processTransferEvent($log);
            }
        }
    }
    
    /**
     * Process mint event and update database
     */
    private function processMintEvent(array $log): void
    {
        $tokenId = hexdec($log['topics'][3]);
        $toAddress = '0x' . substr($log['topics'][2], -40);
        
        // Get token metadata from blockchain
        $tokenURI = $this->getTokenURI($tokenId);
        $metadata = $this->fetchMetadata($tokenURI);
        
        // Update database
        MintedToken::create([
            'token_id' => $tokenId,
            'contract_address' => $log['address'],
            'owner_address' => $toAddress,
            'token_uri' => $tokenURI,
            'metadata' => $metadata,
            'mint_transaction_hash' => $log['transactionHash'],
            'mint_block_number' => hexdec($log['blockNumber']),
            'mint_timestamp' => $this->getBlockTimestamp($log['blockNumber'])
        ]);
        
        // Update user's NFT collection
        $user = User::where('operational_wallet_address', $toAddress)->first();
        if ($user) {
            $this->updateUserNFTCollection($user, $tokenId, 'minted');
            $this->triggerNFTMintedNotification($user, $tokenId, $metadata);
        }
    }
    
    /**
     * Process transfer event and update ownership
     */
    private function processTransferEvent(array $log): void
    {
        $tokenId = hexdec($log['topics'][3]);
        $fromAddress = '0x' . substr($log['topics'][1], -40);
        $toAddress = '0x' . substr($log['topics'][2], -40);
        
        // Record transfer in database
        TokenTransfer::create([
            'token_id' => $tokenId,
            'from_address' => $fromAddress,
            'to_address' => $toAddress,
            'transaction_hash' => $log['transactionHash'],
            'block_number' => hexdec($log['blockNumber']),
            'transfer_timestamp' => $this->getBlockTimestamp($log['blockNumber'])
        ]);
        
        // Update ownership
        $mintedToken = MintedToken::where('token_id', $tokenId)->first();
        if ($mintedToken) {
            $mintedToken->update(['owner_address' => $toAddress]);
        }
        
        // Update user collections
        $fromUser = User::where('operational_wallet_address', $fromAddress)->first();
        $toUser = User::where('operational_wallet_address', $toAddress)->first();
        
        if ($fromUser) {
            $this->updateUserNFTCollection($fromUser, $tokenId, 'transferred_out');
        }
        
        if ($toUser) {
            $this->updateUserNFTCollection($toUser, $tokenId, 'transferred_in');
        }
    }
}
```

## 💎 Reward Distribution Strategy

### Dynamic Reward Allocation

```yaml
reward_distribution:
  point_to_nft_thresholds:
    bronze_tier: "500-1499 points"
    silver_tier: "1500-2999 points"
    gold_tier: "3000-4999 points"
    platinum_tier: "5000-7499 points"
    diamond_tier: "7500+ points"
  
  nft_probability_by_tier:
    bronze_tier:
      common_nft: 70%
      uncommon_nft: 25%
      rare_nft: 5%
      
    silver_tier:
      common_nft: 50%
      uncommon_nft: 35%
      rare_nft: 14%
      epic_nft: 1%
      
    gold_tier:
      uncommon_nft: 40%
      rare_nft: 40%
      epic_nft: 18%
      legendary_nft: 2%
      
    platinum_tier:
      rare_nft: 30%
      epic_nft: 50%
      legendary_nft: 18%
      mythic_nft: 2%
      
    diamond_tier:
      epic_nft: 30%
      legendary_nft: 40%
      mythic_nft: 25%
      unique_nft: 5%
  
  soulbound_conditions:
    eternal_achievements:
      - first_in_category: "First user to complete a specific quest type"
      - perfect_streaks: "100+ consecutive perfect completions"
      - community_leadership: "Mentored 50+ users to completion"
      - ecosystem_contribution: "Created content used by 1000+ users"
      
    skill_certifications:
      - technical_mastery: "Demonstrated expertise across all technical quests"
      - social_mastery: "Achieved top 1% in community engagement"
      - innovation_mastery: "Created 5+ accepted community quest proposals"
      - teaching_mastery: "Educational content with 95%+ satisfaction rate"
```

### Reward Economics

```php
<?php
// app/Services/Rewards/RewardEconomicsService.php

class RewardEconomicsService
{
    /**
     * Calculate total reward value for quest completion
     */
    public function calculateRewardValue(Quest $quest, User $user, array $completionData): array
    {
        $points = $this->questScoringService->calculateQuestPoints($quest, $user, $completionData);
        $nftEligibility = $this->calculateNFTEligibility($quest, $points, $completionData);
        $soulboundEligibility = $this->calculateSoulboundEligibility($quest, $user, $completionData);
        
        return [
            'points' => [
                'amount' => $points,
                'reputation_impact' => $this->calculateReputationImpact($points),
                'level_progress' => $this->calculateLevelProgress($user, $points)
            ],
            'nft_rewards' => $nftEligibility,
            'soulbound_rewards' => $soulboundEligibility,
            'utility_benefits' => $this->calculateUtilityBenefits($nftEligibility, $soulboundEligibility),
            'total_estimated_value' => $this->estimateTotalValue($points, $nftEligibility, $soulboundEligibility)
        ];
    }
    
    /**
     * Determine NFT reward eligibility
     */
    private function calculateNFTEligibility(Quest $quest, int $points, array $completionData): array
    {
        $eligibility = [
            'eligible' => false,
            'nft_type' => null,
            'rarity_tier' => null,
            'probability' => 0,
            'special_conditions' => []
        ];
        
        // Check if quest has predefined NFT rewards
        if ($quest->nft_reward_config) {
            $eligibility['eligible'] = true;
            $eligibility['nft_type'] = $quest->nft_reward_config['type'];
            $eligibility['rarity_tier'] = $this->determineRarityTier($points);
            $eligibility['probability'] = $this->calculateNFTProbability($points, $completionData);
        }
        
        // Check for special achievement conditions
        $specialConditions = $this->checkSpecialNFTConditions($quest, $completionData);
        if ($specialConditions) {
            $eligibility['special_conditions'] = $specialConditions;
            $eligibility['probability'] = 100; // Guaranteed for special achievements
        }
        
        return $eligibility;
    }
    
    /**
     * Determine soulbound token eligibility
     */
    private function calculateSoulboundEligibility(Quest $quest, User $user, array $completionData): array
    {
        $eligibility = [
            'eligible' => false,
            'soulbound_type' => null,
            'achievement_category' => null,
            'permanent_benefits' => []
        ];
        
        // Check for milestone achievements
        if ($this->isMilestoneAchievement($quest, $user)) {
            $eligibility['eligible'] = true;
            $eligibility['soulbound_type'] = 'milestone';
            $eligibility['achievement_category'] = $this->getMilestoneCategory($quest);
        }
        
        // Check for mastery achievements
        if ($this->isMasteryAchievement($quest, $user, $completionData)) {
            $eligibility['eligible'] = true;
            $eligibility['soulbound_type'] = 'mastery';
            $eligibility['achievement_category'] = $this->getMasteryCategory($quest);
        }
        
        // Check for unique achievements
        if ($this->isUniqueAchievement($quest, $user, $completionData)) {
            $eligibility['eligible'] = true;
            $eligibility['soulbound_type'] = 'unique';
            $eligibility['achievement_category'] = 'legendary';
        }
        
        if ($eligibility['eligible']) {
            $eligibility['permanent_benefits'] = $this->calculateSoulboundBenefits($eligibility);
        }
        
        return $eligibility;
    }
}
```

## 📈 Utility and Value Creation

### NFT Utility Framework

```yaml
nft_utility_system:
  voting_rights:
    governance_participation:
      - proposal_creation_rights
      - enhanced_voting_weight
      - priority_proposal_review
      - governance_token_bonuses
    
    community_decisions:
      - quest_approval_voting
      - content_moderation_rights
      - feature_request_prioritization
      - community_fund_allocation
  
  access_privileges:
    exclusive_content:
      - advanced_tutorials
      - early_feature_access
      - beta_testing_programs
      - developer_documentation
    
    social_benefits:
      - vip_community_channels
      - direct_team_access
      - priority_support
      - exclusive_events
  
  economic_benefits:
    point_multipliers:
      - quest_completion_bonuses
      - referral_reward_boosts
      - trading_fee_discounts
      - staking_reward_bonuses
    
    marketplace_advantages:
      - reduced_transaction_fees
      - priority_listings
      - enhanced_visibility
      - verified_seller_status
  
  functional_utilities:
    platform_enhancements:
      - custom_avatar_options
      - advanced_analytics_access
      - automation_tools
      - integration_apis
    
    quest_advantages:
      - skip_prerequisites_option
      - hint_system_access
      - progress_backup
      - retry_bonuses
```

### Value Tracking and Analytics

```sql
-- NFT value tracking
CREATE TABLE nft_value_analytics (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    token_id BIGINT NOT NULL,
    date DATE NOT NULL,
    holder_address VARCHAR(42) NOT NULL,
    utility_usage_count INT DEFAULT 0,
    governance_participation_count INT DEFAULT 0,
    marketplace_interactions INT DEFAULT 0,
    estimated_market_value DECIMAL(18,8) DEFAULT 0,
    utility_value_score DECIMAL(5,2) DEFAULT 0,
    community_recognition_score DECIMAL(5,2) DEFAULT 0,
    INDEX idx_token_date (token_id, date),
    INDEX idx_holder_date (holder_address, date)
);

-- Soulbound impact tracking
CREATE TABLE soulbound_impact_analytics (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    token_id BIGINT NOT NULL,
    user_id BIGINT NOT NULL,
    date DATE NOT NULL,
    avatar_modification_views INT DEFAULT 0,
    privilege_usage_count INT DEFAULT 0,
    community_influence_score DECIMAL(5,2) DEFAULT 0,
    mentorship_activities INT DEFAULT 0,
    content_creation_boost DECIMAL(3,2) DEFAULT 1.0,
    INDEX idx_token_user_date (token_id, user_id, date)
);
```

---

This Scoring & NFT System provides a comprehensive framework for rewarding user achievements through both traditional points and blockchain-native assets, creating lasting value and utility within the Apex Fusion ecosystem while maintaining compatibility with the existing reputation system. 