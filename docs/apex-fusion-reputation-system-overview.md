# Apex Fusion Reputation System Overview

The **Apex Fusion Reputation System** is a comprehensive platform designed to reward users for their contributions and activities within the Apex Fusion Ecosystem. By engaging with various quests and activities, users can build their reputation score across four key categories: **Citizen**, **Mason**, **Sentinel**, and **Senator**. This system incentivizes participation and fosters a vibrant, collaborative community.

The **Apex Fusion Foundation** and third parties may leverage reputation scores to offer users benefits such as prioritized support, early feature access, VIP event invites, and other exclusive perks.

---

## How It Works

### Operational Wallet and Identity

- Users connect using an **Operational Wallet**, ideally created specifically for the reputation system.
- This wallet links to:
  - A **Decentralized Identity (DiD)** smart contract.
  - A **name registered through the Apex Fusion Name Service (AFNS)**, like `username.apex`.
- The AFNS name is a verifiable domain tied to the Operational Wallet and can be used ecosystem-wide.
- The DiD gives users control over their identity, while the AFNS serves as a user-friendly domain.

> ⚠️ AFNS names must be a-z and at least 8 characters long.

---

### Privacy and Zero-Knowledge Proofs

- The system uses **Zero-Knowledge Proofs (Zk)** to verify wallet ownership without revealing addresses.
- Participation in quests that require wallet disclosure is optional.
- This ensures privacy-preserving reputation building.

---

## Quests and Categories

Quests are the primary mechanism for earning points and badges. Each quest ties to one of four categories:

- **Citizen**: General users—transactions, delegating, social media, etc.
- **Mason**: Developers—tools, code, platforms, and services.
- **Sentinel**: Stake Pool Operators and infrastructure maintainers.
- **Senator**: Governance contributors (activated after decentralized governance is launched).

---

## Scoring System

The normalized score formula:

```
Reputation Score = 1 + (9x⁴) / (x⁴ + 10000x³ + 100x²)
```

Where:
- `x` = raw points earned
- Each activity has a **weight (0-1)** per category
- All four categories contribute equally (25%) to the total score

> Users start with a score of **1**. Scores are capped at **10** per activity.

---

## Badges and NFTs

Badges are earned through quests and are minted as NFTs:

- **ERC-721 NFTs**: Transferable visual achievements (e.g., skins)
- **Soulbound Tokens (SBTs)**: Non-transferable, permanent accomplishments

---

## Apex Fusion Name Service (AFNS)

- Ties a human-readable name to the user's wallet (`username.apex`)
- Supports additional wallets across Apex Fusion networks
- Public and permanent on-chain data

> Future plans include vanity domains (shorter than 8 characters).

---

## Platform Features

### Free-to-Use Model

- Users **sign transactions** for consent
- **Platform covers all fees**

### Telegram Mini App

- Some quests completed directly in Telegram
- Points claimed via the main web app

### Privacy Controls

- Private data can be made public **at the user's discretion**
- Users can **delete personal data or their account entirely**

---

## Future Development Opportunities

### Team and Competitive Quests

- Users may form **teams** with pooled reputation
- Potential for **reputation tournaments** (e.g., Halloween Quest)

### Third-Party Side Quests

APIs may allow external partners to create their own quests.

#### Web3 Example – DeFi Integration

- Add liquidity/stake on a DeFi platform → earn external score
- Benefits: yield boosts, exclusive access, fee reductions

#### Non-Web3 Example – Streaming Service

- Watch a series or share content → gain reputation with that platform
- Rewards: early access, digital merch, exclusive episodes

---

## Open Source Verification Framework

- Quests are verified via:
  - **Automated scripts** (preferred)
  - **Manual validation** (fallback)

- Scripts use APIs, on-chain activity, or AI
- Verification logic will be open-sourced on GitHub

> The **reputation algorithm will also be open-source**, ensuring transparency and allowing contributions.

---

## Fun Quest Examples Using APIs

- **Strava Integration**: Run 5km in an Apex Fusion shirt + selfie
- **Uber Integration**: Attend an event, verify ride via Uber API
- **Steam Integration**: Win a match in a custom Apex Fusion tournament

These quests bridge blockchain and **real-world engagement**.

---

## Important Considerations

### Account Management

- **Starting Score**: 1
- **Multiple Wallets**: Not linked or transferable
- **Identity**: Can be individual, team, or organization
- **Security**: Lost keys = lost identity
- **Immutability**: Operational Wallet and AFNS domain are permanent

---

### Early Engagement and Testnet Incentives

- Testnet activity **mirrors to mainnet** after launch
- **Early contributors** may receive multipliers
- **Score Decay**: Long-term scores decay without ongoing activity

---

## Conclusion

The **Apex Fusion Reputation System** provides a robust, privacy-respecting, and gamified way to track contributions within the ecosystem. 

Managed by the **Apex Fusion Foundation** with **HAL8** as a contractor and powered by the **MVPW engine**, the system supports:

- Zero-cost onboarding  
- Customizable identity  
- Gamified rewards  
- Open-source transparency

It is a foundation for both ecosystem engagement and third-party integrations, paving the way for **Web3 and real-world expansion** of reputation-based systems.