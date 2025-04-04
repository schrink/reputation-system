# Quest Verification System PRD

## System Overview

The Quest Verification System is a modular framework designed to automatically verify user progress in completing quest steps. It supports multiple verification methods and maintains state across user interactions.

## Core Components

### 1. Verifiers
- **Purpose**: First-level abstraction for different types of verification
- **Types**:
  - `FormVerifier`: Handles form submissions
  - `ActionVerifier`: Verifies user actions
  - `QuizVerifier`: Validates quiz responses
  - `DisplayTextVerifier`: Auto-completes informational steps
  - `VideoVerifier`: Validates video watching
  - `SocialLoginVerifier`: Verifies social media connections
  - `GenerateCode`: Creates verification codes

### 2. Handlers
- **Purpose**: Implements specific verification logic
- **Key Interfaces**:
  - `ActionVerificationHandlerInterface`
  - `FormVerificationHandlerInterface`
- **Common Handlers**:
  - `ApiActionVerificationHandler`: Default handler for API-based verification
  - `PoolMetadataVerificationHandler`: Verifies pool metadata
  - `TelegramGroupVerificationHandler`: Checks group membership
  - `SubmitTweetForVerificationHandler`: Handles tweet verification

### 3. Quest State Machine
- **Purpose**: Manages quest step states and progression
- **States**:
  - `not_started`: Initial state
  - `pending`: Awaiting manual verification
  - `autopending`: Awaiting automated verification
  - `completed`: Successfully verified
  - `rejected`: Failed verification
  - `locked`: Temporarily locked (24h cooldown)

## Verification Types

### 1. Automatic Verification
- Immediate verification through code
- Examples: Quiz answers, wallet connections
- State Flow: not_started -> completed/locked

### 2. Semi-Automatic (Autopending)
- Initial submission followed by background verification
- Examples: Tweet verification, blockchain transactions
- State Flow: not_started -> autopending -> completed/locked

### 3. Manual Verification
- Requires admin review
- Examples: Complex submissions, custom proofs
- State Flow: not_started -> pending -> completed/rejected

## Data Structures

### Quest Step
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

### Step Completion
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

## API Endpoints

### 1. Verify Step
```
POST /api/quests/verify
{
  verifier_type: string;
  script_path: string;
  step_id: number;
  inputs?: object;
}
```

### 2. Check Step Status
```
GET /api/quests/steps/{stepId}/status
Response: {
  status: string;
  message: string;
  proof?: object;
}
```

## Background Jobs

### 1. Process Autopending Items
- Job: `ProcessAutoPendingTweets`
- Frequency: Every 5 minutes
- Purpose: Verify submitted tweets against requirements

## Integration Points

### 1. External Verification API
- Base URL: `config('services.verification.base_url')`
- Used by: ApiActionVerificationHandler, ApiFormVerificationHandler
- Purpose: Offload complex verifications to external service

### 2. Social Media APIs
- Platforms: Twitter, Telegram
- Purpose: Verify social media actions and memberships

## Error Handling

### 1. Verification Failures
- Lock mechanism prevents spam
- 24-hour cooldown period
- Stores failure reason in proofs

### 2. API Failures
- Graceful degradation to manual verification
- Retry mechanism for temporary failures
- Logging for debugging

## AI Considerations

### 1. State Management
- Always check current state before transitions
- Validate state transitions against allowed flows
- Consider concurrent verification requests

### 2. Proof Storage
- Store relevant verification data in proofs
- Format proofs consistently for each verifier type
- Include timestamps and verification method used

### 3. Error Recovery
- Implement idempotent verification methods
- Store sufficient context for retry attempts
- Log verification steps for debugging

## Example Verification Flow

```typescript
// Example verification process
async function verifyStep(stepId: number, inputs: object) {
  // 1. Load step configuration
  const step = await QuestStep.find(stepId);
  
  // 2. Create appropriate verifier
  const verifier = VerificationFactory.make(step.validation_type);
  
  // 3. Attempt verification
  const result = await verifier.verify(stepId, inputs);
  
  // 4. Update state
  await QuestStateMachine.moveToState(
    stepId,
    userId,
    result.success ? 'completed' : 'locked',
    result.proof
  );
  
  return result;
}
``` 