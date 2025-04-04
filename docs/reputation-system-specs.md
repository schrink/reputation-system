# Specification for a Reputation System

## 1. Vision Statement

The Reputation System (RepSys) is an extension of the Developer Portal platform. It tracks user contributions and engagement across the Apex Fusion ecosystem using quests, badges, and reputation scores. The system incorporates blockchain-based identity, privacy-preserving mechanisms, and a gamified experience to incentivize participation.

---

## 2. Core Features for MVP (Developed)

### User Registration and Profiles

- **Wallet-based Login**  
  - Users authenticate via WalletConnect.  
  - Option to create a new account or link to an existing Developer Portal account.

- **Profile Creation**  
  Profiles include:  
  - Unique user ID  
  - Registered name through AFNS (e.g., `username.apex`)  
  - Decentralized Identity (DiD) smart contract  
  - Selected role: *Citizen*, *Mason*, *Sentinel*, or *Senator*  
  - Anonymity settings to control visibility of profile data

### Basic Reputation Scoring

- **Quest and Activity Tracking**  
  - Users earn points by completing quests or engaging in activities  
  - Quests can belong to multiple categories with differentiated scores

- **Score Normalization**  
  - Points are normalized using a standard formula and stored locally on RepSys

- **Transactional Updates**  
  - MySQL transactions ensure data consistency across the platform and MVPW Scoring Service

### Display of Reputation

- **Dynamic Dashboard**  
  Displays:  
  - Overall reputation score  
  - Breakdown by category (*Citizen*, *Mason*, *Sentinel*, *Senator*)  
  - Quest progress and achievements  
  - Scores dynamically fetched from the backend

- **Hall of Fame**  
  - A leaderboard showcasing top-performing users

### Basic Admin Controls

- **Admin Dashboard**  
  - Manual score adjustments for errors or disputes  
  - Interactive preview for creating new quests

- **Score Logging**  
  - Detailed logs for all reputation updates for transparency and auditing

---

## 3. Non-Core Features (Deferred)

### Gamification Enhancements

- **Advanced Badges**  
  - Unique, animated badges reflecting significant achievements  
  - Community-driven badge creation via a designer tool

- **Team Quests**  
  - Collective quests with pooled reputation

- **Time-Limited Events**  
  - Competitive events, such as reputation tournaments

### Third-Party Integrations

- **Cross-Platform Engagement**  
  APIs for third-party platforms to create “side quests”:  
  - Apify for social media engagement  
  - Telegram Bot for group participation  
  - Strava for real-world activities

- **DeFi Incentives**  
  - Reputation-based benefits on integrated platforms (e.g., fee reductions, yield bonuses)

---

## 4. Technology Stack

### Frontend (HAL8)

- **Framework**: Vue.js with Inertia.js  
- **Styling**: Tailwind CSS  
- **State Management**: Vuex  
- **Authentication**: WalletConnect with Ethers.js v6  
- **Dynamic Content**:  
  - Animated badges via anime.js (SVG-based)  
  - Video content via Video.js (supports pre-rolls/post-rolls)  
- **Hosting**: Hetzner Cloud (Apex Fusion account), containerized deployment

### Backend (HAL8)

- **Framework**: Laravel 11  
- **Database**: MySQL  
- **Queue Management**: Redis  
- **Logging**: Papertrail  
- **Error Tracking**: Bugsnag  
- **Score Processing**: Parallel processing with transactional updates  
- **Hosting**: Hetzner Cloud, multi-instance architecture

### Apex Fusion Name Service - AFNS (HAL8)

- **Framework**: Node.js with Express  
- **Blockchain**: Hardhat for smart contracts  
- **Smart Contracts**: Solidity  
  - Registers human-readable names (e.g., `username.apex`)  
- **APIs**: Registration, lookup, and updates  
- **Hosting**: Hetzner Cloud

### Verification Services (HAL8)

- **Framework**: Node.js with Express  
- **Script Management**: Dynamic script execution via manifest  
- **Queue Management**: Redis  
- **Third-Party Integrations**:  
  - Apify: Twitter data  
  - Telegram Bot: Group checks  
  - Matomo: Engagement tracking  
- **Programming**: TypeScript  
- **Hosting**: Hetzner Cloud

### RepSys Services (HAL8)

- **Framework**: Node.js with Express  
- **Blockchain Interaction**: Ethers.js v6  
- **Smart Contracts**: Solidity (via Hardhat)  
- **NFT Minting**:  
  - ERC-721: Transferable badges/avatars  
  - Soulbound Tokens (SBTs): Non-transferable achievements  
- **File Storage**: Pinata with IPFS  
- **APIs**:  
  - Smart contract function execution  
  - NFT minting with centralized or IPFS metadata  
- **Hosting**: Hetzner Cloud

### MVPW Scoring Service (MVP Workshop)

- **Framework**: Node.js with Express  
- **Database**: PostgreSQL  
- **DID Support**: Decentralized IDs with zk proof support  
- **API Endpoints**:  
  - `POST /activities/add`  
  - `GET /users/:id/scores`  
  - CRUD for categories  
- **Role**: Central scoring engine syncing normalized scores  
- **Hosting**: External infrastructure (MVP Workshop)

---

## Infrastructure

- **Hosting Provider**: Hetzner Cloud (Apex Fusion account), containerized deployments  
- **CI/CD**: Custom scripts + Laravel Forge  
- **Monitoring Tools**:  
  - Matomo: User metrics  
  - Bugsnag: Error tracking  
  - Papertrail: Log aggregation  
- **Networking**: Managed VPC in Hetzner for secure inter-service communication