# AI MCP for Apex Faucet

This MCP (Model-Controller-Presenter) allows AI systems like Claude or Cursor to interact with the Apex Faucet project, specifically for managing quests programmatically.

## Configuration

Before using the MCP, you need to:

1. Add these configuration values to your `.env` file (or use the defaults):
   ```
   AI_DEFAULT_QUEST_TYPE_ID=1
   AI_MAX_QUEST_STEPS=10
   AI_MAX_QUEST_SCORE=1000
   ```

2. Create a personal access token for the AI in the Reputation platform with the 'manage-quests' ability.

3. Update the MCP client configuration in `mcp/ai-quest-client.php`:
   ```php
   $baseUrl = 'https://reputation.apexfusion.test/api/ai'; // Update if needed
   $bearerToken = 'your-sanctum-token'; // Replace with your Sanctum token
   ```

## API Endpoints

The API provides the following endpoints (all under the reputation.apexfusion.test domain):

| Method | Endpoint | Description |
|--------|----------|-------------|
| GET | `/api/ai/quest-types` | List all available quest types |
| POST | `/api/ai/quests` | Create a new quest |
| GET | `/api/ai/quests/{id}` | Get quest details |
| PUT | `/api/ai/quests/{id}` | Update a quest |
| POST | `/api/ai/quests/{questId}/steps` | Add a step to a quest |
| GET | `/api/ai/verification-scripts` | Get all available verification scripts |
| GET | `/api/ai/verification-scripts/{scriptName}` | Get parameters for a specific script |
| GET | `/api/ai/all-quests` | Get all existing quests with dependencies |
| GET | `/api/ai/quests/{questId}/steps` | Get detailed steps for a quest |
| POST | `/api/ai-quest/generate` | Generate a quest using the AI MCP |
| POST | `/api/ai-quest/test` | Test a quest or step without affecting the database |

## Authentication

All API requests require a valid Sanctum token in the Authorization header:

```
Authorization: Bearer your-sanctum-token
```

To create a token:
1. Log in to the Reputation domain
2. Go to your profile settings
3. Generate an API token with the 'manage-quests' ability
4. Use this token in all API requests

## Creating Quests

To create a new quest, make a POST request to `/api/ai/quests` with the following structure:

```json
{
  "name": "Quest Name",
  "description": "Quest Description",
  "score": 100,
  "quest_type_id": 1,
  "badge_name": "Badge Name",
  "badge_description": "Badge Description",
  "badge_benefits": ["Benefit 1", "Benefit 2"],
  "steps": [
    {
      "name": "Step 1",
      "description": "Step 1 Description",
      "validation_type": "automatic",
      "script_params": [
        {
          "layout": "quiz",
          "attributes": {
            "questions": [
              {
                "key": "q1",
                "attributes": {
                  "question": "Question text?",
                  "answers": [
                    {
                      "key": "a1",
                      "attributes": {
                        "text": "Correct answer",
                        "is_correct": true
                      }
                    },
                    {
                      "key": "a2",
                      "attributes": {
                        "text": "Wrong answer 1",
                        "is_correct": false
                      }
                    },
                    {
                      "key": "a3",
                      "attributes": {
                        "text": "Wrong answer 2",
                        "is_correct": false
                      }
                    },
                    {
                      "key": "a4",
                      "attributes": {
                        "text": "Wrong answer 3",
                        "is_correct": false
                      }
                    }
                  ]
                }
              }
            ]
          }
        }
      ]
    }
  ]
}
```

## Using the MCP

The PHP-based MCP client provides several functions:

```php
// QUEST MANAGEMENT
// Get quest types
$questTypes = getQuestTypes();

// Get a specific quest
$quest = getQuest($questId);

// Create a quest
$newQuest = createQuest($questData);

// Update a quest
$updatedQuest = updateQuest($questId, $questData);

// Add a step to a quest
$newStep = addQuestStep($questId, $stepData);

// VERIFICATION SCRIPTS
// Get all available verification scripts
$scripts = getVerificationScripts();

// Get parameters for a specific script
$scriptParams = getScriptParameters($scriptName);

// QUEST DISCOVERY
// Get all existing quests with their dependencies
$allQuests = getAllQuests();

// Get detailed steps for a specific quest
$steps = getQuestSteps($questId);

// Find quests that match a search term
$matches = findSimilarQuests('cardano');

// Check if a quest with similar name/description exists
$existingQuests = checkQuestExists('Learn Cardano', 'A quest about Cardano');

// Get dependency tree for a quest
$dependencies = getQuestDependencyTree($questId, 2); // Depth of 2 levels
```

## Automatic Verification

To create a quest with automatic verification:

1. Use `getVerificationScripts()` to get available verification scripts
2. Use `getScriptParameters(scriptName)` to understand what parameters are needed
3. Create a quest step with `validation_type` set to `automatic` and appropriate `script_params`

Example script params structure:

```php
$scriptParams = [
    'script_name' => 'twitter_follow', // Name of the verification script
    'parameters' => [
        'username' => 'apexfusion', // Parameters specific to the script
        'min_followers' => 100
    ]
];
```

## Example: Creating a Quest with Automatic Verification

```php
// Get available scripts
$scripts = getVerificationScripts();

// Choose a script (e.g., the first one)
$scriptName = $scripts['data'][0]['name'];

// Get script parameters
$scriptParamsInfo = getScriptParameters($scriptName);

// Build script parameters based on the script's requirements
$scriptParams = [
    'script_name' => $scriptName,
    'parameters' => [
        // Fill with appropriate values based on scriptParamsInfo
    ]
];

// Create quest with automatic verification
$questData = [
    'name' => 'Verification Quest',
    'description' => 'Complete the verification task',
    'score' => 50,
    'quest_type_id' => 1,
    'badge_name' => 'Verifier',
    'badge_description' => 'Completed verification',
    'badge_benefits' => ['Verified status'],
    'steps' => [
        [
            'name' => 'Verify Task',
            'description' => 'Follow the instructions',
            'validation_type' => 'automatic',
            'script_params' => $scriptParams
        ]
    ]
];

$newQuest = createQuest($questData);
```

## Avoiding Duplication

Before creating a new quest, use these functions to check for similar existing quests:

```php
// Check if similar quests exist
$existingQuests = checkQuestExists('Quest Name', 'Quest Description');

if ($existingQuests) {
    // Handle existing quests
    foreach ($existingQuests as $quest) {
        echo "Similar quest found: {$quest['name']}\n";
    }
} else {
    // Create new quest
    $newQuest = createQuest($questData);
}
```

## Understanding Dependencies

Quest dependencies can be managed through the API:

```php
// Include dependencies when creating a quest
$questData = [
    // Other quest data...
    'dependencies' => [1, 2, 3] // IDs of quests that must be completed first
];

// Get dependency tree for a quest
$dependencyTree = getQuestDependencyTree($questId);
```

## Validation Types

Quest steps can have different validation types:

- `manual`: Requires manual verification by an admin. Only `input_fiels` step can sometimes be manual.
- `automatic`: Automatically verified using the specified verification script

## Step Layouts

Quest steps can have different layouts:

- `quiz`: Multiple-choice questions with exactly 4 choices per question and exactly 1 correct answer
- `input_fields`: Form-based input to collect user information
- `execute_action`: Button-based action that triggers verification
- `display_text`: Educational content display with HTML support
- `social_login`: Social media login verification (Discord, Telegram, Twitter, LinkedIn)
- `interact_social`: Interaction with a social media post
- `watch_video`: Video watching verification
- `generate_code`: Code generation challenge
- `connect_evm_wallet`: Connect an Ethereum-compatible wallet
- `connect_utxo_wallet`: Connect a UTXO-based wallet (like Cardano)

### Layout Structure Examples

#### Quiz Layout
```json
{
  "layout": "quiz",
  "attributes": {
    "description": "Quiz description text",
    "questions": [
      {
        "key": "q1",
        "attributes": {
          "question": "Question text?",
          "answers": [
            {"key": "a1", "attributes": {"text": "Answer 1", "is_correct": true}},
            {"key": "a2", "attributes": {"text": "Answer 2", "is_correct": false}},
            {"key": "a3", "attributes": {"text": "Answer 3", "is_correct": false}},
            {"key": "a4", "attributes": {"text": "Answer 4", "is_correct": false}}
          ]
        }
      }
    ]
  }
}
```

#### Input Fields Layout
```json
{
  "layout": "input_fields",
  "attributes": {
    "description": "Please provide the following information:",
    "screens": [
      {
        "layout": "screen",
        "attributes": {
          "description": "Enter your details below:",
          "fields": [
            {
              "layout": "field",
              "attributes": {
                "key": "parameter_name",
                "label": "User-friendly label",
                "type": "text"
              }
            }
          ]
        }
      }
    ]
  }
}
```

#### Execute Action Layout
```json
{
  "layout": "execute_action",
  "attributes": {
    "description": "Click the button below to verify:",
    "action_name": "Button Text",
    "parameters": [
      {
        "layout": "field",
        "attributes": {
          "key": "parameter_name",
          "value": "parameter_value"
        }
      }
    ]
  }
}
```

#### Display Text Layout
```json
{
  "layout": "display_text",
  "attributes": {
    "description": "HTML content goes here",
    "info": "Additional instructions for users"
  }
}
```

## Notes for AI

When using this MCP:

1. Always ensure each quiz question has exactly 4 answers with exactly 1 correct answer
2. Keep quest scores reasonable (typically between 10-1000)
3. Structure badge benefits as an array of strings
4. Use descriptive names and instructions for users to complete quests
5. Before creating a new quest, check for existing similar quests to avoid duplication
6. When using automatic verification, verify that the script exists and the parameters match its requirements
7. Aim for automatic verification always
8. Manual verification is only possible with `input_fields` type of step layouts


## Input Fields and Execute Action Steps

The MCP also supports creating quests with dynamic input fields and execute action steps:

### Input Fields Quest

This quest type presents users with a form to fill out, which is then verified by a script:

```bash
curl -X POST \
  'https://reputation.apexfusion.test/api/ai-quest/generate' \
  -H 'Content-Type: application/json' \
  -H 'Authorization: Bearer YOUR_TOKEN' \
  -d '{
    "quest_type": "input_fields",
    "options": {
      "script_name": "wallet_verification",
      "parameters": {
        "wallet_address": "Address to verify"
      }
    }
  }'
```

### Execute Action Quest

This quest type presents users with a button that triggers verification when clicked:

```bash
curl -X POST \
  'https://reputation.apexfusion.test/api/ai-quest/generate' \
  -H 'Content-Type: application/json' \
  -H 'Authorization: Bearer YOUR_TOKEN' \
  -d '{
    "quest_type": "execute_action",
    "options": {
      "script_name": "twitter_follow",
      "parameters": {
        "username": "apexfusion"
      }
    }
  }'
```

### Display Text Quest

This quest type displays educational content to the user:

```bash
curl -X POST \
  'https://reputation.apexfusion.test/api/ai-quest/generate' \
  -H 'Content-Type: application/json' \
  -H 'Authorization: Bearer YOUR_TOKEN' \
  -d '{
    "quest_type": "display_text",
    "options": {
      "description": "<h2>Educational Content</h2><p>This is the content users will see.</p>",
      "info": "Additional information displayed in an info box"
    }
  }'
```

### Watch Video Quest

This quest type allows users to watch a video as part of the quest:

```bash
curl -X POST \
  'https://reputation.apexfusion.test/api/ai-quest/generate' \
  -H 'Content-Type: application/json' \
  -H 'Authorization: Bearer YOUR_TOKEN' \
  -d '{
    "quest_type": "watch_video",
    "options": {
      "video_url": "https://www.youtube.com/watch?v=example"
    }
  }'
```

### Social Login Quest

This quest type requires users to connect a social media account:

```bash
curl -X POST \
  'https://reputation.apexfusion.test/api/ai-quest/generate' \
  -H 'Content-Type: application/json' \
  -H 'Authorization: Bearer YOUR_TOKEN' \
  -d '{
    "quest_type": "social_login",
    "options": {
      "provider": "twitter"
    }
  }'
```

### Interact with Social Media Quest

This quest type requires users to interact with a social media post:

```bash
curl -X POST \
  'https://reputation.apexfusion.test/api/ai-quest/generate' \
  -H 'Content-Type: application/json' \
  -H 'Authorization: Bearer YOUR_TOKEN' \
  -d '{
    "quest_type": "interact_social",
    "options": {
      "post_url": "https://twitter.com/apexfusion/status/123456789"
    }
  }'
```

### Wallet Connection Quests

Connect an EVM-compatible wallet:

```bash
curl -X POST \
  'https://reputation.apexfusion.test/api/ai-quest/generate' \
  -H 'Content-Type: application/json' \
  -H 'Authorization: Bearer YOUR_TOKEN' \
  -d '{
    "quest_type": "connect_evm_wallet",
    "options": {
      "description": "Connect your Ethereum wallet to verify ownership"
    }
  }'
```

Connect a UTXO-based wallet:

```bash
curl -X POST \
  'https://reputation.apexfusion.test/api/ai-quest/generate' \
  -H 'Content-Type: application/json' \
  -H 'Authorization: Bearer YOUR_TOKEN' \
  -d '{
    "quest_type": "connect_utxo_wallet",
    "options": {
      "description": "Connect your Cardano wallet to verify ownership"
    }
  }'
```

### Generate Code Quest

This quest type challenges users to generate code:

```bash
curl -X POST \
  'https://reputation.apexfusion.test/api/ai-quest/generate' \
  -H 'Content-Type: application/json' \
  -H 'Authorization: Bearer YOUR_TOKEN' \
  -d '{
    "quest_type": "generate_code",
    "options": {
      "description": "Write a simple function that calculates the Fibonacci sequence"
    }
  }'
```

## Testing Quests and Steps

The MCP provides a way to test quests and steps without making permanent changes to the database. This is useful for verifying that your quest design works correctly before creating it permanently.

### Testing a Quest

To test a complete quest with all its steps, make a POST request to `/api/ai-quest/test` with the following structure:

```json
{
  "quest_data": {
    "name": "Quest Name",
    "description": "Quest Description",
    "score": 100,
    "quest_type_id": 1,
    "badge_name": "Badge Name",
    "badge_description": "Badge Description",
    "steps": [
      {
        "name": "Step 1",
        "description": "Step 1 Description",
        "validation_type": "script",
        "script_path": "tweet_verification",
        "script_params": [
          {
            "layout": "input_fields",
            "attributes": {
              "description": "Please provide your tweet URL:",
              "screens": [
                {
                  "layout": "screen",
                  "attributes": {
                    "description": "Enter your tweet URL below:",
                    "fields": [
                      {
                        "layout": "field",
                        "attributes": {
                          "key": "tweet_url",
                          "label": "Tweet URL",
                          "type": "text"
                        }
                      }
                    ]
                  }
                }
              ]
            }
          }
        ]
      }
    ]
  },
  "test_inputs": {
    "tweet_url": "https://twitter.com/username/status/1234567890"
  },
  "user_id": 123 // Optional: Specify a user ID to test with
}
```

### Testing a Single Step

To test just a single step, use:

```json
{
  "step_data": {
    "name": "Step Name",
    "description": "Step Description",
    "validation_type": "script",
    "script_path": "evm_wallet_verification",
    "script_params": [
      {
        "layout": "connect_evm_wallet",
        "attributes": {
          "description": "Connect your Ethereum wallet"
        }
      }
    ]
  },
  "test_inputs": {
    "wallet_address": "0x1234567890abcdef1234567890abcdef12345678",
    "signature": "0xsample_signature"
  }
}
```

### Response Format

The test endpoint returns detailed information about how each step was processed:

```json
{
  "success": true,
  "message": "Test completed successfully",
  "test_results": {
    "quest_id": 123,
    "quest_name": "Test Quest",
    "steps_results": [
      {
        "step_id": 456,
        "step_name": "Step 1",
        "validation_type": "script",
        "test_result": {
          "success": true,
          "status": "completed",
          "script_path": "tweet_verification",
          "validation_type": "script",
          "inputs_used": {
            "tweet_url": "https://twitter.com/username/status/1234567890"
          },
          "handler_used": "SubmitTweetForVerificationHandler",
          "response": {
            "success": true,
            "data": {
              "status": "completed",
              "message": "Verification successful"
            }
          }
        }
      }
    ]
  }
}
```

### Benefits of Testing

- Verify your quest design works as expected
- Test different input scenarios
- Check if verification handlers process inputs correctly
- All without making permanent changes to the database

### Test Behavior

When testing:
1. A database transaction is started
2. The quest and/or step is temporarily created
3. Verification is performed using real handlers
4. Results are captured and returned
5. The transaction is rolled back, leaving no trace in the database

This creates a safe "sandbox" for testing quest designs before implementing them permanently.

## Step Layout Examples and Required Parameters

When creating quest steps, each step must follow a specific JSON structure based on its layout type. Here are the complete examples for each layout:

### 1. Input Fields Layout (Manual or Automatic)
```json
{
  "name": "User Information Step",
  "description": "Please provide your information",
  "validation_type": "manual",
  "script_params": {
    "layout": "input_fields",
    "attributes": {
      "description": "Please provide the following information:",
      "screens": [
        {
          "layout": "screen",
          "attributes": {
            "description": "Enter your details below:",
            "fields": [
              {
                "layout": "field",
                "attributes": {
                  "key": "username",
                  "label": "Username",
                  "type": "text"
                }
              },
              {
                "layout": "field",
                "attributes": {
                  "key": "email",
                  "label": "Email Address",
                  "type": "email"
                }
              }
            ]
          }
        }
      ]
    }
  }
}
```
Available field types: `text`, `textarea`, `hidden`, `file`, `image`, `email`, `code`, `password`

### 2. Quiz Layout
```json
{
  "name": "Knowledge Check",
  "description": "Test your understanding",
  "validation_type": "automatic",
  "script_params": {
    "layout": "quiz",
    "attributes": {
      "description": "Answer the following questions:",
      "questions": [
        {
          "key": "q1",
          "attributes": {
            "question": "What is the question text?",
            "answers": [
              {
                "key": "a1",
                "attributes": {
                  "text": "Correct answer",
                  "is_correct": true
                }
              },
              {
                "key": "a2",
                "attributes": {
                  "text": "Wrong answer 1",
                  "is_correct": false
                }
              },
              {
                "key": "a3",
                "attributes": {
                  "text": "Wrong answer 2",
                  "is_correct": false
                }
              },
              {
                "key": "a4",
                "attributes": {
                  "text": "Wrong answer 3",
                  "is_correct": false
                }
              }
            ]
          }
        }
      ]
    }
  }
}
```

### 3. Display Text Layout
```json
{
  "name": "Educational Content",
  "description": "Learn about the topic",
  "validation_type": "automatic",
  "script_params": {
    "layout": "display_text",
    "attributes": {
      "description": "<h2>Your HTML Content Here</h2><p>This can include any HTML formatting.</p>",
      "info": "Additional information or instructions for the user"
    }
  }
}
```

### 4. Execute Action Layout
```json
{
  "name": "Perform Action",
  "description": "Execute a specific task",
  "validation_type": "automatic",
  "script_params": {
    "layout": "execute_action",
    "attributes": {
      "description": "Click the button below to perform the action",
      "action_name": "Verify Wallet",
      "parameters": [
        {
          "layout": "field",
          "attributes": {
            "key": "wallet_address",
            "value": "required_value"
          }
        }
      ]
    }
  }
}
```

### 5. Social Login Layout
```json
{
  "name": "Connect Social Account",
  "description": "Link your social media account",
  "validation_type": "automatic",
  "script_params": {
    "layout": "social_login",
    "attributes": {
      "provider": "twitter",
      "description": "Connect your Twitter account"
    }
  }
}
```
Available providers: `discord`, `telegram`, `twitter`, `linkedin`

### 6. Watch Video Layout
```json
{
  "name": "Watch Tutorial",
  "description": "Watch the following video",
  "validation_type": "automatic",
  "script_params": {
    "layout": "watch_video",
    "attributes": {
      "video_url": "https://www.youtube.com/watch?v=example",
      "description": "Watch this tutorial video to learn more"
    }
  }
}
```

### 7. Connect Wallet Layouts
```json
{
  "name": "Connect EVM Wallet",
  "description": "Connect your Ethereum wallet",
  "validation_type": "automatic",
  "script_params": {
    "layout": "connect_evm_wallet",
    "attributes": {
      "description": "Connect your Ethereum-compatible wallet to verify ownership"
    }
  }
}
```

```json
{
  "name": "Connect UTXO Wallet",
  "description": "Connect your Cardano wallet",
  "validation_type": "automatic",
  "script_params": {
    "layout": "connect_utxo_wallet",
    "attributes": {
      "description": "Connect your Cardano wallet to verify ownership"
    }
  }
}
```

### Important Notes:
1. Manual validation is ONLY allowed with `input_fields` layout type
2. Quiz layout MUST have exactly 4 answers per question with exactly 1 correct answer
3. Each step must have a unique name within its quest
4. All validation_type values must be either "manual" or "automatic"
5. The script_params structure must match exactly with the layout type being used


## Input Fields and Execute Action Steps

The MCP also supports creating quests with dynamic input fields and execute action steps:

### Input Fields Quest

This quest type presents users with a form to fill out, which is then verified by a script:

```bash
curl -X POST \
  'https://reputation.apexfusion.test/api/ai-quest/generate' \
  -H 'Content-Type: application/json' \
  -H 'Authorization: Bearer YOUR_TOKEN' \
  -d '{
    "quest_type": "input_fields",
    "options": {
      "script_name": "wallet_verification",
      "parameters": {
        "wallet_address": "Address to verify"
      }
    }
  }'
```

### Execute Action Quest

This quest type presents users with a button that triggers verification when clicked:

```bash
curl -X POST \
  'https://reputation.apexfusion.test/api/ai-quest/generate' \
  -H 'Content-Type: application/json' \
  -H 'Authorization: Bearer YOUR_TOKEN' \
  -d '{
    "quest_type": "execute_action",
    "options": {
      "script_name": "twitter_follow",
      "parameters": {
        "username": "apexfusion"
      }
    }
  }'
```

### Display Text Quest

This quest type displays educational content to the user:

```bash
curl -X POST \
  'https://reputation.apexfusion.test/api/ai-quest/generate' \
  -H 'Content-Type: application/json' \
  -H 'Authorization: Bearer YOUR_TOKEN' \
  -d '{
    "quest_type": "display_text",
    "options": {
      "description": "<h2>Educational Content</h2><p>This is the content users will see.</p>",
      "info": "Additional information displayed in an info box"
    }
  }'
```

### Watch Video Quest

This quest type allows users to watch a video as part of the quest:

```bash
curl -X POST \
  'https://reputation.apexfusion.test/api/ai-quest/generate' \
  -H 'Content-Type: application/json' \
  -H 'Authorization: Bearer YOUR_TOKEN' \
  -d '{
    "quest_type": "watch_video",
    "options": {
      "video_url": "https://www.youtube.com/watch?v=example"
    }
  }'
```

### Social Login Quest

This quest type requires users to connect a social media account:

```bash
curl -X POST \
  'https://reputation.apexfusion.test/api/ai-quest/generate' \
  -H 'Content-Type: application/json' \
  -H 'Authorization: Bearer YOUR_TOKEN' \
  -d '{
    "quest_type": "social_login",
    "options": {
      "provider": "twitter"
    }
  }'
```

### Interact with Social Media Quest

This quest type requires users to interact with a social media post:

```bash
curl -X POST \
  'https://reputation.apexfusion.test/api/ai-quest/generate' \
  -H 'Content-Type: application/json' \
  -H 'Authorization: Bearer YOUR_TOKEN' \
  -d '{
    "quest_type": "interact_social",
    "options": {
      "post_url": "https://twitter.com/apexfusion/status/123456789"
    }
  }'
```

### Wallet Connection Quests

Connect an EVM-compatible wallet:

```bash
curl -X POST \
  'https://reputation.apexfusion.test/api/ai-quest/generate' \
  -H 'Content-Type: application/json' \
  -H 'Authorization: Bearer YOUR_TOKEN' \
  -d '{
    "quest_type": "connect_evm_wallet",
    "options": {
      "description": "Connect your Ethereum wallet to verify ownership"
    }
  }'
```

Connect a UTXO-based wallet:

```bash
curl -X POST \
  'https://reputation.apexfusion.test/api/ai-quest/generate' \
  -H 'Content-Type: application/json' \
  -H 'Authorization: Bearer YOUR_TOKEN' \
  -d '{
    "quest_type": "connect_utxo_wallet",
    "options": {
      "description": "Connect your Cardano wallet to verify ownership"
    }
  }'
```

### Generate Code Quest

This quest type challenges users to generate code:

```bash
curl -X POST \
  'https://reputation.apexfusion.test/api/ai-quest/generate' \
  -H 'Content-Type: application/json' \
  -H 'Authorization: Bearer YOUR_TOKEN' \
  -d '{
    "quest_type": "generate_code",
    "options": {
      "description": "Write a simple function that calculates the Fibonacci sequence"
    }
  }'
```

## Testing Quests and Steps

The MCP provides a way to test quests and steps without making permanent changes to the database. This is useful for verifying that your quest design works correctly before creating it permanently.

### Testing a Quest

To test a complete quest with all its steps, make a POST request to `/api/ai-quest/test` with the following structure:

```json
{
  "quest_data": {
    "name": "Quest Name",
    "description": "Quest Description",
    "score": 100,
    "quest_type_id": 1,
    "badge_name": "Badge Name",
    "badge_description": "Badge Description",
    "steps": [
      {
        "name": "Step 1",
        "description": "Step 1 Description",
        "validation_type": "script",
        "script_path": "tweet_verification",
        "script_params": [
          {
            "layout": "input_fields",
            "attributes": {
              "description": "Please provide your tweet URL:",
              "screens": [
                {
                  "layout": "screen",
                  "attributes": {
                    "description": "Enter your tweet URL below:",
                    "fields": [
                      {
                        "layout": "field",
                        "attributes": {
                          "key": "tweet_url",
                          "label": "Tweet URL",
                          "type": "text"
                        }
                      }
                    ]
                  }
                }
              ]
            }
          }
        ]
      }
    ]
  },
  "test_inputs": {
    "tweet_url": "https://twitter.com/username/status/1234567890"
  },
  "user_id": 123 // Optional: Specify a user ID to test with
}
```

### Testing a Single Step

To test just a single step, use:

```json
{
  "step_data": {
    "name": "Step Name",
    "description": "Step Description",
    "validation_type": "script",
    "script_path": "evm_wallet_verification",
    "script_params": [
      {
        "layout": "connect_evm_wallet",
        "attributes": {
          "description": "Connect your Ethereum wallet"
        }
      }
    ]
  },
  "test_inputs": {
    "wallet_address": "0x1234567890abcdef1234567890abcdef12345678",
    "signature": "0xsample_signature"
  }
}
```

### Response Format

The test endpoint returns detailed information about how each step was processed:

```json
{
  "success": true,
  "message": "Test completed successfully",
  "test_results": {
    "quest_id": 123,
    "quest_name": "Test Quest",
    "steps_results": [
      {
        "step_id": 456,
        "step_name": "Step 1",
        "validation_type": "script",
        "test_result": {
          "success": true,
          "status": "completed",
          "script_path": "tweet_verification",
          "validation_type": "script",
          "inputs_used": {
            "tweet_url": "https://twitter.com/username/status/1234567890"
          },
          "handler_used": "SubmitTweetForVerificationHandler",
          "response": {
            "success": true,
            "data": {
              "status": "completed",
              "message": "Verification successful"
            }
          }
        }
      }
    ]
  }
}
```

### Benefits of Testing

- Verify your quest design works as expected
- Test different input scenarios
- Check if verification handlers process inputs correctly
- All without making permanent changes to the database

### Test Behavior

When testing:
1. A database transaction is started
2. The quest and/or step is temporarily created
3. Verification is performed using real handlers
4. Results are captured and returned
5. The transaction is rolled back, leaving no trace in the database

This creates a safe "sandbox" for testing quest designs before implementing them permanently. 