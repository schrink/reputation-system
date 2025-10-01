# Apex Fusion Reputation System Architecture

This document provides architectural diagrams for the Apex Fusion Reputation System, illustrating the system components, data flow, and interaction between modules.

## System Overview

```mermaid
graph TD
    User[User] --> |Interacts| UI[Web/Mobile UI]
    UI --> |API Calls| Backend[Laravel Backend]
    
    subgraph Core System
        Backend --> QS[Quest System]
        Backend --> RS[Reputation Scoring]
        Backend --> IS[Identity Services]
        Backend --> BS[Badge System]
    end
    
    subgraph Verification Layer
        QS --> |Uses| QV[Quest Verification]
        QV --> |Factories| VF[Verification Factory]
        VF --> |Creates| V[Verifiers]
        V --> |Uses| H[Handlers]
        H --> |Updates| QSM[Quest State Machine]
    end
    
    subgraph External Services
        H --> |Calls| API[External Verification API]
        BS --> |Mints| NFT[NFT Services]
        IS --> |Registers| AFNS[Apex Fusion Name Service]
        RS --> |Syncs Scores| MVPW[MVPW Scoring Service]
    end
    
    QSM --> |Updates| DB[(Database)]
    RS --> |Reads| DB
```

## Reputation Scoring Process

```mermaid
sequenceDiagram
    participant User
    participant QuestSystem as Quest System
    participant QSM as Quest State Machine
    participant RepCalc as Reputation Calculator
    participant ScoreSync as MVPW Score Sync
    participant DB as Database
    
    User->>QuestSystem: Complete Quest Step
    QuestSystem->>QSM: Update Step Status
    
    alt All Steps Completed
        QSM->>RepCalc: Calculate Quest Points
        RepCalc->>DB: Store Activity Logs
        RepCalc->>RepCalc: Apply Formula & Weights
        RepCalc->>DB: Update User Scores
        RepCalc->>ScoreSync: Sync to MVPW Service
    end
    
    QSM->>User: Return Step/Quest Status
```

## User Identity and Authentication

```mermaid
graph TD
    User[User] --> |Connects| Wallet[Operational Wallet]
    Wallet --> |Creates| DID[Decentralized Identity]
    Wallet --> |Registers| AFNS[AFNS Name: username.apex]
    
    Wallet --> |Signs| Auth[Authentication]
    Auth --> |Verifies| Backend[Backend Services]
    
    DID --> |Links to| PID[Public Identity]
    PID --> |Displays| Profile[User Profile]
    
    subgraph Privacy Layer
        PID --> |Selectively Reveals| SocialAccounts[Social Accounts]
        PID --> |Selectively Reveals| Activities[User Activities]
        PID --> |Uses| ZKP[Zero-Knowledge Proofs]
    end
```

## Quest Lifecycle

```mermaid
stateDiagram-v2
    [*] --> Created
    Created --> Published
    Published --> Active
    
    Active --> Deprecated: Replaced/Outdated
    Active --> Suspended: Temporarily Unavailable
    Active --> Completed: User Completes All Steps
    
    Completed --> [*]
    Deprecated --> [*]
    
    state Completed {
        [*] --> CalculateRewards
        CalculateRewards --> UpdateScores
        UpdateScores --> MintBadges
        MintBadges --> [*]
    }
```

## Verification System Class Structure

```mermaid
classDiagram
    class VerificationFactory {
        +make(type): Verifier
    }
    
    class Verifier {
        <<interface>>
        +verify(stepId, inputs): VerificationResult
    }
    
    class QuestStateMachine {
        +moveToState(stepId, userId, newStatus, proofs)
        +checkIfQuestCompleted(quest, userId)
        +isLocked(stepId, userId): bool
    }
    
    class VerificationResult {
        +success: bool
        +status: string
        +proof: object
        +message: string
    }
    
    class QuestStep {
        +id: int
        +name: string
        +description: string
        +script_path: string
        +validation_type: string
        +script_params: object
    }
    
    class QuestStepCompletion {
        +id: int
        +quest_step_id: int
        +user_id: int
        +status: string
        +proofs: object
        +locked_at: DateTime
    }
    
    VerificationFactory --> Verifier: creates
    Verifier --> VerificationResult: returns
    Verifier ..> QuestStep: uses
    Verifier ..> QuestStateMachine: updates
    QuestStateMachine ..> QuestStepCompletion: manages
```

## Data Flow in Reputation System

```mermaid
graph LR
    User[User] --> |Completes| Quest[Quest]
    Quest --> |Triggers| Verifier[Verification]
    Verifier --> |Updates| Status[Step Status]
    Status --> |Determines| Completion[Quest Completion]
    Completion --> |Calculates| Points[Reputation Points]
    Points --> |Updates| Category[Category Scores]
    Category --> |Contributes to| Overall[Overall Score]
    Completion --> |May Award| Badges[Badges/NFTs]
    
    subgraph Database
        Status
        Points
        Category
        Overall
        Badges
    end
```

## Integration Points with External Systems

```mermaid
graph TD
    RepSys[Reputation System] --> |Verification API| EV[External Verification]
    RepSys --> |Score Sync| MVPW[MVPW Scoring Service]
    RepSys --> |NFT Minting| BC[Blockchain Services]
    RepSys --> |Name Registration| AFNS[Apex Fusion Name Service]
    
    EV --> |Twitter Data| Twitter[Twitter API]
    EV --> |Group Membership| Telegram[Telegram Bot]
    EV --> |Website Analytics| Matomo[Matomo Tracking]
    EV --> |On-chain Activity| RPC[Blockchain RPC]
    
    BC --> |Token Creation| Mint[NFT Contract]
    BC --> |Metadata| IPFS[IPFS/Pinata]
    
    subgraph Third-Party Integrations
        DeFi[DeFi Platform]
        Game[Gaming Platform]
        Service[Web Service]
    end
    
    RepSys -.-> |Future API| DeFi
    RepSys -.-> |Future API| Game
    RepSys -.-> |Future API| Service
``` 