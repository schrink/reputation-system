# Quest Verification System Diagrams

## Architecture Overview

```mermaid
graph TD
    User[User] --> UI[Quest UI]
    UI --> |Submit Step| VC[Verification Controller]
    
    subgraph Verification System
        VC --> VF[Verification Factory]
        VF --> |Create| V[Verifiers]
        V --> |Use| H[Handlers]
        H --> |Call| API[External API]
        H --> |Update| QSM[Quest State Machine]
    end
    
    subgraph Verifier Types
        V --> FV[Form Verifier]
        V --> AV[Action Verifier]
        V --> QV[Quiz Verifier]
        V --> DV[Display Text Verifier]
        V --> SV[Social Login Verifier]
    end
    
    subgraph Handler Types
        H --> PH[Pool Metadata Handler]
        H --> TH[Telegram Group Handler]
        H --> FH[Faucet Handler]
        H --> TwH[Tweet Handler]
    end
    
    QSM --> |Update| DB[(Database)]
```

## Quest Step State Machine

```mermaid
stateDiagram-v2
    [*] --> not_started
    not_started --> pending: Manual Verification
    not_started --> autopending: Semi-Automatic
    not_started --> completed: Automatic Success
    not_started --> locked: Verification Failed
    
    pending --> completed: Admin Approves
    pending --> rejected: Admin Rejects
    
    autopending --> completed: Background Job Success
    autopending --> locked: Background Job Failure
    
    locked --> not_started: After 24h
    
    completed --> [*]
    rejected --> [*]
```

## Verification Process Flow

```mermaid
sequenceDiagram
    participant U as User
    participant UI as Frontend
    participant VC as VerificationController
    participant VF as VerifierFactory
    participant V as Verifier
    participant H as Handler
    participant QSM as QuestStateMachine
    participant DB as Database
    
    U->>UI: Complete Quest Step
    UI->>VC: POST /api/quests/verify
    VC->>VF: Create Verifier
    VF->>V: Create
    V->>H: Delegate Verification
    
    alt Automatic Verification
        H->>QSM: Update State (completed/locked)
    else Manual Verification
        H->>QSM: Update State (pending)
    else Semi-Automatic
        H->>QSM: Update State (autopending)
        Note over H,QSM: Background Job Verifies Later
    end
    
    QSM->>DB: Save State
    QSM->>VC: Return Result
    VC->>UI: Return Response
    UI->>U: Show Status
```

## Handler Types and Their Verification Methods

```mermaid
classDiagram
    class Verifier {
        <<interface>>
        +verify(stepId, inputs)
    }
    
    class Handler {
        <<interface>>
        +verifyAction(params, stepId, user)
        +verifyFormData(inputs, stepId, scriptPath)
    }
    
    class FormVerifier {
        +verify()
    }
    
    class ActionVerifier {
        +verify()
    }
    
    class QuizVerifier {
        +verify()
        -extractCorrectAnswers()
        -buildDetailedResults()
    }
    
    class ApiHandler {
        +verifyAction()
        +callExternalApi()
    }
    
    class TweetHandler {
        +verifyFormData()
        -extractTweetId()
    }
    
    Verifier <|-- FormVerifier
    Verifier <|-- ActionVerifier
    Verifier <|-- QuizVerifier
    
    Handler <|-- ApiHandler
    Handler <|-- TweetHandler
```

## Quest Completion Flow

```mermaid
graph TD
    Start[Start] --> Step1{Step 1 Complete?}
    Step1 -->|No| V1[Verify Step 1]
    Step1 -->|Yes| Step2{Step 2 Complete?}
    
    V1 --> |Success| Step2
    V1 --> |Failure| Lock1[Lock Step 1]
    Lock1 --> |24h| Step1
    
    Step2 -->|No| V2[Verify Step 2]
    Step2 -->|Yes| Step3{Step 3 Complete?}
    
    V2 --> |Success| Step3
    V2 --> |Failure| Lock2[Lock Step 2]
    Lock2 --> |24h| Step2
    
    Step3 -->|No| V3[Verify Step 3]
    Step3 -->|Yes| Complete[Quest Complete]
    
    V3 --> |Success| Complete
    V3 --> |Failure| Lock3[Lock Step 3]
    Lock3 --> |24h| Step3
``` 