# Apex Faucet MCP (Model Context Protocol) Server

This directory contains a Node.js implementation of an MCP server for the Apex Faucet quest system that allows Claude to interact with the quest API directly.

## Overview

The MCP server enables Claude to:

1. Generate quests based on different types and templates
2. Test quests and quest steps without affecting the database
3. Query information about existing quests and verification scripts
4. Perform various quest management operations

## Installation

### Requirements

- Node.js 14.0 or higher
- Claude that supports MCP

### Setup

1. Clone the repository or copy the MCP files to your local machine
2. Ensure Node.js is installed and in your PATH
3. Install dependencies:

```bash
cd /path/to/apex-faucet/mcp
npm install
```

4. Make the shell scripts executable:

```bash
chmod +x mcp-start.sh debug-mcp.sh
```

## Usage

### Running the MCP Server Manually

You can start the MCP server manually by running:

```bash
./mcp-start.sh
```

Or directly with Node:

```bash
node mcp-server.js
```

### Configuring Claude to Use the MCP

To configure Claude to use the MCP server, create a configuration file (already included as `claude-config.json`) and submit it to Claude when prompted. The configuration looks like:

```json
{
  "globalShortcut": "",
  "mcpServers": {
    "apex-faucet-mcp": {
      "command": "node",
      "args": [
        "/path/to/apex-faucet/mcp/mcp-server.js"
      ],
      "env": {
        "APEX_MCP_API_TOKEN": "your-sanctum-token",
        "APEX_MCP_API_URL": "https://reputation.apexfusion.test/api/ai"
      }
    }
  }
}
```

Make sure to replace:
- The path to `mcp-server.js` with the absolute path on your machine
- `your-sanctum-token` with your actual API token
- The API URL if your Apex Faucet instance is hosted at a different URL

### Using the MCP in Claude

Once configured, Claude will be able to use the MCP functions directly. Here are some examples of what you can ask Claude to do:

- "Generate a quiz quest about Cardano"
- "Test this quest to see if it works: [quest data]"
- "Find quests related to blockchain"
- "Test a single step that verifies Twitter login"

## Available Functions

The MCP provides the following functions:

1. **getQuestTypes**: Get all available quest types
2. **getQuest**: Get details for a specific quest
3. **createQuest**: Create a new quest with the provided data
4. **updateQuest**: Update an existing quest
5. **addQuestStep**: Add a step to an existing quest
6. **getVerificationScripts**: Get all available verification scripts
7. **getScriptParameters**: Get parameters for a specific verification script
8. **getAllQuests**: Get all existing quests with their dependencies
9. **getQuestSteps**: Get detailed steps for a specific quest
10. **testQuest**: Test a quest or step without affecting the database

## Testing Quests

The `testQuest` function is particularly useful for validating quests before creating them permanently in the database. It allows you to:

1. Test a complete quest with all its steps
2. Test an individual quest step
3. Provide custom inputs for testing
4. Use either a specific user or a default test user

Example of testing a quest step to verify a Tweet:

```
Test this step:
{
  "name": "Tweet Verification",
  "description": "Verify that the user has tweeted the required content",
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
              "description": "Enter the URL of your tweet:",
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
```

## Troubleshooting

If you encounter issues:

1. Run the debug script to see more detailed logs:
   ```bash
   ./debug-mcp.sh
   ```

2. Check common problems:
   - Verify your API token and URL are correct in the configuration
   - Ensure Node.js can access the internet to connect to the API
   - Check the server logs for API-side errors

## Simulation Mode

By default, when running locally, the MCP server uses a simulation mode that returns mock responses for testing. To use the actual API:

1. Edit `mcp-server.js` and set `simulationMode` to `false` in the config object
2. Or set the environment variable: `export MCP_SIMULATION_MODE=false`
3. Ensure your API token has the necessary permissions
4. Verify the API endpoint is accessible from your machine

## License

This MCP is part of the Apex Faucet project and is subject to the same licensing terms. 