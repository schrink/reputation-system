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

## Step Layout Types

Quest steps can have different layouts:

### 1. Quiz Layout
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

### 2. Input Fields Layout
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
6. Each element in script_params array MUST include a unique "key" field
7. Each parameter inside "parameters" array MUST also include a unique "key" field
8. For script verification, you MUST include a valid script_path value

### Example of the correct TelegramGroupVerification script_params structure:
```json
"script_params": [
    {
        "key": "uniqueRandomKey1",
        "layout": "execute_action",
        "attributes": {
            "parameters": [
                {
                    "key": "uniqueRandomKey2",
                    "layout": "field",
                    "attributes": {
                        "key": "chatId",
                        "value": "-1002053599013" 
                    }
                }
            ],
            "action_name": "Verify Membership",
            "description": "Once you've joined the group, please click on the submit button."
        }
    }
]
```

## Using Step Examples API

The Step Examples API provides real-world examples of different quest step configurations that you can use as templates for creating new steps.

### Building the Examples Library

Before using the API, you need to populate it with examples:

1. First, create a quest step with the exact structure you want to use as an example:
   ```
   # Create a quest with steps for each layout type and verification approach
   ```

2. For each step that should be used as an example, run the artisan command:
   ```bash
   php artisan reputation:quest-dump-examples {step_id} [category_name]
   ```
   - `step_id`: The ID of the step to use as an example
   - `category_name`: (Optional) A custom category name for the example (defaults to validation_type_layout_scriptpath)

3. The command will save the example to the examples library and display the current categories.

### Accessing Examples via the API

The following endpoints are available:

1. **List all example categories**:  
   ```
   GET /api/ai/examples/categories
   ```

2. **Get all examples**:  
   ```
   GET /api/ai/examples/all
   ```

3. **Search for examples by criteria**:  
   ```
   GET /api/ai/examples/search?validation_type=automatic&layout=quiz
   ```
   Supported query parameters:
   - `validation_type`: Filter by validation type (manual, automatic, script)
   - `layout`: Filter by layout type (quiz, input_fields, etc.)
   - `script_path`: Filter by verification script

4. **Get a specific example by category**:  
   ```
   GET /api/ai/examples/{category}
   ```
   The category is the unique identifier for each example, typically combining validation_type, layout, and script_path.

### MCP Tool for Claude

The MCP provides the `getStepExample` tool that Claude can use to fetch appropriate examples:

```javascript
// Claude can get an example quiz with automatic validation:
getStepExample({ validation_type: "automatic", layout: "quiz" })

// Claude can get an example input form with manual validation:
getStepExample({ validation_type: "manual", layout: "input_fields" })

// Claude can get examples for a specific verification script:
getStepExample({ script_path: "twitter_verification" })
```

Examples will include:
- Complete step structure (name, description, validation_type, script_params)
- Script information (if available)
- Metadata about the example (original step ID, quest ID, etc.)

Use these examples as templates when creating new quest steps to ensure the correct structure and parameter format.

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
        "validation_type": "automatic",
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
    "validation_type": "automatic",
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
        "validation_type": "automatic",
        "test_result": {
          "success": true,
          "status": "completed",
          "script_path": "tweet_verification",
          "validation_type": "automatic",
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