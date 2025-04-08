# Apex Fusion Reputation System - Product Requirements Document

## Executive Summary

The Apex Fusion Reputation System is a comprehensive platform designed to track, measure, and reward user engagement and contributions within the Apex Fusion ecosystem. Built on privacy-preserving principles and blockchain-based identity, it incentivizes participation through gamified quests, badges, and reputation scores across four categories: Citizen, Mason, Sentinel, and Senator.

This document outlines the system architecture, features, technical specifications, and integration points for the Reputation System, serving as a reference for both developers and stakeholders.

## 1. System Overview

### 1.1 Vision Statement

The Reputation System (RepSys) tracks user contributions and engagement across the Apex Fusion ecosystem using quests, badges, and reputation scores. It incorporates blockchain-based identity, privacy-preserving mechanisms, and a gamified experience to incentivize participation while maintaining user privacy.

### 1.2 Core Principles

- **Privacy-First**: Leveraging Zero-Knowledge Proofs for privacy-preserving verification
- **Gamified Engagement**: Using quests, badges, and scores to drive participation
- **Decentralized Identity**: Integrating with blockchain-based identity solutions
- **Transparent Verification**: Open-source verification mechanisms with multiple verification methods
- **Scalable Architecture**: Modular design allowing for future extension and third-party integration

### 1.3 System Roles

| Role | Description | Responsibilities |
|------|-------------|------------------|
| User | End user of the reputation system | Completes quests, builds reputation score |
| Admin | System administrator | Manages quests, verifies manual submissions |
| Developer | System developer | Creates and updates verification scripts |
| Integrator | Third-party platform | Creates "side quests" using API integration |

## 2. User Experience

### 2.1 User Registration and Identity

Users connect using an Operational Wallet, which links to:
- A Decentralized Identity (DiD) smart contract
- A name registered through the Apex Fusion Name Service (AFNS) (e.g., `username.apex`)

**Identity Requirements:**
- AFNS names must be a-z and at least 8 characters long
- The operational wallet serves as the primary identifier
- Users select a primary role: Citizen, Mason, Sentinel, or Senator

### 2.2 User Dashboard

The user dashboard provides:
- Overall reputation score visualization
- Breakdown of scores by category
- Available and completed quests
- Earned badges and achievements
- Activity history and progression

### 2.3 Quest Engagement Flow

1. User discovers available quests in the dashboard
2. User initiates quest and views requirements
3. User completes required actions (on-platform or external)
4. System verifies completion (automatic, semi-automatic, or manual)
5. User earns points and/or badges upon successful verification
6. Scores update across relevant categories

### 2.4 Privacy Controls

- Users sign transactions for consent
- Platform covers all transaction fees
- Users control visibility of profile data
- Option to delete personal data or account entirely

## 3. Reputation Framework

### 3.1 Reputation Categories

| Category | Description | Example Activities |
|----------|-------------|-------------------|
| **Citizen** | General ecosystem participants | Transactions, social media engagement, delegation |
| **Mason** | Developers and builders | Creating tools, code contributions, platform development |
| **Sentinel** | Infrastructure maintainers | Running stake pools, maintaining nodes |
| **Senator** | Governance contributors | Participating in governance (future) |

### 3.2 Scoring System

**Formula:**
```
Reputation Score = 1 + (9x⁴) / (x⁴ + 10000x³ + 100x²)
```

Where:
- `x` = raw points earned
- Each activity has a **weight (0-1)** per category
- All four categories contribute equally (25%) to the total score

**Properties:**
- Users start with a score of **1**
- Scores are capped at **10** per activity
- Long-term scores decay without ongoing activity

### 3.3 Badges and NFTs

Badges are earned through quests and are minted as:
- **ERC-721 NFTs**: Transferable visual achievements
- **Soulbound Tokens (SBTs)**: Non-transferable, permanent accomplishments

## 4. Quest System Architecture

### 4.1 Quest Structure

Quests are the primary mechanism for earning points and badges. Each quest:
- Belongs to one or more reputation categories
- Contains multiple steps in sequential order
- Defines verification methods for each step
- Specifies points and rewards for completion

**Quest Components:**
```
Quest
├── Basic Information (name, description, categories)
├── Steps
│   ├── Step 1 (name, description, verification_type, script_path)
│   ├── Step 2
│   └── ...
├── Rewards (points, badges)
└── Metadata (visibility, availability)
```

### 4.2 Quest Verification System

The verification system uses a modular architecture with the following components:

**Core Components:**
1. **Verifiers**: First-level abstraction for different types of verification
   - FormVerifier: Handles form submissions
   - ActionVerifier: Verifies user actions
   - QuizVerifier: Validates quiz responses
   - DisplayTextVerifier: Auto-completes informational steps
   - VideoVerifier: Validates video watching
   - SocialLoginVerifier: Verifies social media connections
   - GenerateCode: Creates verification codes

2. **Handlers**: Implements specific verification logic
   - ApiActionVerificationHandler: Default handler for API-based verification
   - PoolMetadataVerificationHandler: Verifies pool metadata
   - TelegramGroupVerificationHandler: Checks group membership
   - SubmitTweetForVerificationHandler: Handles tweet verification

3. **Quest State Machine**: Manages quest step states and progression
   - States: not_started, pending, autopending, completed, rejected, locked
   - Handles transitions between states based on verification results
   - Tracks user progress and quest completion

### 4.3 Verification Types

1. **Automatic Verification**
   - Immediate verification through code
   - Examples: Quiz answers, wallet connections
   - State Flow: not_started → completed/locked

2. **Semi-Automatic (Autopending)**
   - Initial submission followed by background verification
   - Examples: Tweet verification, blockchain transactions
   - State Flow: not_started → autopending → completed/locked

3. **Manual Verification**
   - Requires admin review
   - Examples: Complex submissions, custom proofs
   - State Flow: not_started → pending → completed/rejected

### 4.4 Verification Process Flow

```
User submits quest step → 
Verification Controller determines verifier type →
Verifier delegates to specific handler →
Handler processes verification → 
Quest State Machine updates step status →
If all steps complete, quest marked as completed and points awarded
```

### 4.5 Error Handling and Security

- Failed verifications trigger a "locked" state with 24-hour cooldown
- Verification proofs stored for transparency and dispute resolution
- Extensive logging for all verification steps and state changes
- Graceful degradation for API failures

## 5. Technical Specifications

### 5.1 Technology Stack

#### Frontend
- **Framework**: Vue.js with Inertia.js
- **Styling**: Tailwind CSS
- **State Management**: Vuex
- **Authentication**: WalletConnect with Ethers.js v6
- **Dynamic Content**: anime.js (SVG-based), Video.js

#### Backend
- **Framework**: Laravel 11
- **Database**: MySQL
- **Queue Management**: Redis
- **Logging**: Papertrail
- **Error Tracking**: Bugsnag

#### Verification Services
- **Framework**: Node.js with Express
- **Script Management**: Dynamic script execution via manifest
- **Third-Party Integrations**: Apify, Telegram Bot, Matomo

#### Blockchain Services
- **Blockchain Interaction**: Ethers.js v6
- **Smart Contracts**: Solidity (via Hardhat)
- **NFT Minting**: ERC-721 and Soulbound Tokens
- **File Storage**: Pinata with IPFS

### 5.2 Data Structures

#### Quest Step
```typescript
interface QuestStep {
  id: number;
  name: string;
  description: string;
  script_path: string;
  validation_type: 'manual' | 'automatic';
  script_params: Array<{
    layout: string;
    attributes: object;
  }>;
}
```

#### Step Completion
```typescript
interface QuestStepCompletion {
  id: number;
  quest_step_id: number;
  user_id: number;
  status: 'not_started' | 'pending' | 'autopending' | 'completed' | 'rejected' | 'locked';
  proofs: object;
  locked_at: DateTime | null;
}
```

### 5.3 API Endpoints

#### Quest Verification
```
POST /api/quests/verify
{
  verifier_type: string;
  script_path: string;
  step_id: number;
  inputs?: object;
}
```

#### Quest Status
```
GET /api/quests/steps/{stepId}/status
Response: {
  status: string;
  message: string;
  proof?: object;
}
```

#### Reputation Scores
```
GET /api/reputation/scores
Response: {
  overall: number;
  categories: {
    citizen: number;
    mason: number;
    sentinel: number;
    senator: number;
  }
}
```

### 5.4 Integration Points

#### External Verification API
- Base URL: `config('services.verification.base_url')`
- Used by: ApiActionVerificationHandler, ApiFormVerificationHandler
- Purpose: Offload complex verifications to external service

#### MVPW Scoring Service
- Central scoring engine syncing normalized scores
- API Endpoints:
  - `POST /activities/add`
  - `GET /users/:id/scores`
  - CRUD for categories

#### Social Media APIs
- Platforms: Twitter, Telegram
- Purpose: Verify social media actions and memberships

## 6. Future Development

### 6.1 Team and Competitive Quests
- Users may form teams with pooled reputation
- Potential for reputation tournaments (e.g., Halloween Quest)

### 6.2 Third-Party Side Quests
- APIs for external partners to create their own quests
- Example integrations:
  - DeFi platforms (liquidity/staking)
  - Non-Web3 services (streaming platforms, games)
  - Real-world activities (Strava, Uber)

### 6.3 Enhanced Gamification
- Advanced, animated badges
- Community-driven badge creation via designer tool
- More complex quest structures and dependencies

## 7. Implementation Guidelines

### 7.1 Development Priorities

**Phase 1: Core Features**
- User registration and profile creation
- Basic quest system with automatic verification
- Reputation scoring and dashboard
- Admin controls for quest management

**Phase 2: Enhanced Features**
- Advanced verification methods (semi-automatic, manual)
- Badge and NFT integration
- Enhanced user dashboard with analytics
- First third-party integrations

**Phase 3: Ecosystem Expansion**
- Open API for third-party quests
- Team and competitive quests
- Real-world integration examples
- Mobile app enhancements

### 7.2 For AI Assistants

When working with the reputation system codebase:

1. **State Management**
   - Always check current state before transitions
   - Validate state transitions against allowed flows
   - Consider concurrent verification requests

2. **Proof Storage**
   - Store relevant verification data in proofs
   - Format proofs consistently for each verifier type
   - Include timestamps and verification method used

3. **Error Recovery**
   - Implement idempotent verification methods
   - Store sufficient context for retry attempts
   - Log verification steps for debugging

## 8. Conclusion

The Apex Fusion Reputation System provides a robust, privacy-respecting, and gamified way to track contributions within the ecosystem. By leveraging blockchain-based identity, verification, and reward mechanisms, it creates a foundation for ecosystem engagement and third-party integrations, paving the way for Web3 and real-world expansion of reputation-based systems. 