#!/usr/bin/env node

import { McpServer } from "@modelcontextprotocol/sdk/server/mcp.js";
import { StdioServerTransport } from "@modelcontextprotocol/sdk/server/stdio.js";
import { z } from "zod";
import axios from 'axios'; // Use import for ES Modules
import https from 'https'; // Import the https module

// Configuration
const config = {
    apiToken: process.env.APEX_MCP_API_TOKEN || 'anGeMvRYQ6vsXPYx2eTGjPKM0cKOvNpbEjKW2jHG9d6003e6',
    apiUrl: process.env.APEX_MCP_API_URL || 'https://reputation.apexfusion.test/api/ai',
    simulationMode: process.env.MCP_SIMULATION_MODE === 'true' || false // Default to false unless explicitly true
};

// Helper function for making API requests (adapted from previous code)
async function makeApiRequest(method, endpoint, data) {
    console.error(`[apex-faucet-mcp] Making API request: ${method} ${endpoint} with data: ${JSON.stringify(data)}`);

    try {
        const response = await axios({
            method,
            url: `${config.apiUrl}${endpoint}`,
            data,
            headers: {
                'Authorization': `Bearer ${config.apiToken}`,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            },
            // WARNING: Only for development/testing with self-signed or invalid certs!
            // Disables SSL certificate verification.
            httpsAgent: new https.Agent({  
                rejectUnauthorized: false
            })
        });
        console.error(`[apex-faucet-mcp] API response: ${JSON.stringify(response.data)}`);
        // Return data suitable for MCP tool response (e.g., text or structured content)
        // Adjust this based on how you want to present API results in Claude
        return { content: [{ type: 'text', text: JSON.stringify(response.data, null, 2) }] };
    } catch (error) {
        const errorMessage = error.response
            ? `API error: ${error.response.status} - ${JSON.stringify(error.response.data)}`
            : `Network error: ${error.message}`;

        console.error(`[apex-faucet-mcp] ${errorMessage}`);
        // Throw an error that the SDK can catch and format as a JSON-RPC error
        throw new Error(errorMessage);
    }
}

// Helper function for simulation (adapted from previous code)
function simulateResponse(apiName, endpoint, args) {
     console.error(`[apex-faucet-mcp] Simulating response for API: ${apiName}, Endpoint: ${endpoint}, Args: ${JSON.stringify(args)}`);
     let simulatedResult = { success: true, data: { message: `Simulated response for ${apiName}` } };

    if (apiName === 'testQuest') {
         if (args.quest_data) {
             simulatedResult = {
                 success: true, message: 'Test completed successfully', test_results: {
                     quest_id: 1, quest_name: args.quest_data.name || 'Test Quest', steps_results: [{
                         step_id: 1, step_name: 'Test Step', validation_type: 'script', test_result: {
                             success: true, status: 'verified', inputs_used: args.test_inputs || {}, response: {
                                 data: { status: 'verified', message: 'Verification successful' }
                             }
                         }
                     }]
                 }
             };
         } else if (args.step_data) {
              simulatedResult = {
                  success: true, message: 'Test completed successfully', test_results: {
                      success: true, status: 'verified', script_path: args.step_data.script_path, validation_type: args.step_data.validation_type || 'script', inputs_used: args.test_inputs || {}, handler_used: 'TestVerifier', response: {
                          success: true, data: { status: 'verified', message: 'Step verification successful' }
                      }
                  }
              };
         }
     }
     // Add more simulation logic for other endpoints if needed

     return { content: [{ type: 'text', text: JSON.stringify(simulatedResult, null, 2) }] };
}


// --- MCP Server Setup using SDK ---

const server = new McpServer({
    name: "apex-faucet-mcp",
    version: "1.0.0", // Use the same name/version
});

// Register tools based on the previous capabilities
// Tool: getQuestTypes
server.tool(
    "getQuestTypes",
    "Get all available quest types",
    {}, // No input parameters
    async () => {
        if (config.simulationMode) return simulateResponse('getQuestTypes', '/quest-types', {});
        return makeApiRequest('GET', '/quest-types', null);
    }
);

// Tool: getQuest
server.tool(
    "getQuest",
    "Get details for a specific quest",
    { questId: z.number().int().describe("ID of the quest to retrieve") },
    async ({ questId }) => {
        if (config.simulationMode) return simulateResponse('getQuest', `/quests/${questId}`, { questId });
        return makeApiRequest('GET', `/quests/${questId}`, null);
    }
);

// Tool: createQuest
server.tool(
    "createQuest",
    "Create a new quest with the provided data",
    { questData: z.object({}).passthrough().describe("Data for the new quest including name, description, steps, etc.") },
    async ({ questData }) => {
        if (config.simulationMode) return simulateResponse('createQuest', '/quests', { questData });
        return makeApiRequest('POST', '/quests', questData);
    }
);

// Tool: updateQuest
server.tool(
    "updateQuest",
    "Update an existing quest",
    {
        questId: z.number().int().describe("ID of the quest to update"),
        questData: z.object({}).passthrough().describe("Updated quest data")
    },
    async ({ questId, questData }) => {
         if (config.simulationMode) return simulateResponse('updateQuest', `/quests/${questId}`, { questId, questData });
        return makeApiRequest('PUT', `/quests/${questId}`, questData);
    }
);

// Tool: addQuestStep
server.tool(
    "addQuestStep",
    "Add a step to an existing quest",
    {
        questId: z.number().int().describe("ID of the quest to add a step to"),
        stepData: z.object({}).passthrough().describe("Step data to add")
    },
    async ({ questId, stepData }) => {
         if (config.simulationMode) return simulateResponse('addQuestStep', `/quests/${questId}/steps`, { questId, stepData });
        return makeApiRequest('POST', `/quests/${questId}/steps`, stepData);
    }
);

// Tool: getVerificationScripts
server.tool(
    "getVerificationScripts",
    "Get all available verification scripts",
    {}, // No input parameters
    async () => {
        if (config.simulationMode) return simulateResponse('getVerificationScripts', '/verification-scripts', {});
        return makeApiRequest('GET', '/verification-scripts', null);
    }
);

// Tool: getScriptParameters
server.tool(
    "getScriptParameters",
    "Get parameters for a specific verification script",
    { scriptName: z.string().describe("Name of the script to get parameters for") },
    async ({ scriptName }) => {
        if (config.simulationMode) return simulateResponse('getScriptParameters', `/verification-scripts/${scriptName}`, { scriptName });
        return makeApiRequest('GET', `/verification-scripts/${scriptName}`, null);
    }
);

// Tool: getAllQuests
server.tool(
    "getAllQuests",
    "Get all existing quests with their dependencies",
    {}, // No input parameters
    async () => {
        if (config.simulationMode) return simulateResponse('getAllQuests', '/all-quests', {});
        return makeApiRequest('GET', '/all-quests', null);
    }
);

// Tool: getQuestSteps
server.tool(
    "getQuestSteps",
    "Get detailed steps for a specific quest",
    { questId: z.number().int().describe("ID of the quest to get steps for") },
    async ({ questId }) => {
        if (config.simulationMode) return simulateResponse('getQuestSteps', `/quests/${questId}/steps`, { questId });
        return makeApiRequest('GET', `/quests/${questId}/steps`, null);
    }
);

// Tool: getStepExample
server.tool(
    "getStepExample",
    "Get an example step structure based on validation type, layout, or script path",
    {
        validation_type: z.string().optional().describe("The validation type (manual, automatic, script)"),
        layout: z.string().optional().describe("The layout type (quiz, input_fields, display_text, etc.)"),
        script_path: z.string().optional().describe("The verification script path if any")
    },
    async (params) => {
        if (config.simulationMode) {
            return simulateResponse('getStepExample', '/examples/search', params);
        }
        
        const queryParams = new URLSearchParams();
        if (params.validation_type) queryParams.append('validation_type', params.validation_type);
        if (params.layout) queryParams.append('layout', params.layout);
        if (params.script_path) queryParams.append('script_path', params.script_path);
        
        const queryString = queryParams.toString();
        const endpoint = `/examples/search${queryString ? '?' + queryString : ''}`;
        
        return makeApiRequest('GET', endpoint, null);
    }
);

// Tool: formatScriptParams
server.tool(
    "formatScriptParams", 
    "Format script_params with required keys for API submission",
    {
        script_params: z.array(z.object({}).passthrough()).describe("The script params array to format"),
        layout: z.string().describe("The layout type (e.g., execute_action, input_fields)"),
        script_path: z.string().optional().describe("The script path for verification if using script validation type")
    },
    async ({ script_params, layout, script_path }) => {
        // Function to generate a random key
        const generateKey = () => {
            return Math.random().toString(36).substring(2, 15) + Math.random().toString(36).substring(2, 15);
        };

        // Add required keys to script_params
        const formattedParams = script_params.map(param => {
            // Make a copy to avoid modifying the original
            const formattedParam = { ...param };
            
            // Add key if missing
            if (!formattedParam.key) {
                formattedParam.key = generateKey();
            }
            
            // Make sure layout is set
            if (!formattedParam.layout) {
                formattedParam.layout = layout;
            }
            
            // Process parameters in attributes if they exist
            if (formattedParam.attributes && formattedParam.attributes.parameters) {
                formattedParam.attributes.parameters = formattedParam.attributes.parameters.map(subParam => {
                    const formattedSubParam = { ...subParam };
                    if (!formattedSubParam.key) {
                        formattedSubParam.key = generateKey();
                    }
                    return formattedSubParam;
                });
            }
            
            return formattedParam;
        });
        
        // Create a formatted result with guidance
        const result = {
            formatted_params: formattedParams,
            validation_notes: [
                "These script_params are now correctly formatted with required keys.",
                script_path ? `Using script_path: ${script_path}` : "No script_path provided. Required for script validation type.",
                "Each element now has a unique key field.",
                "Parameters inside attributes now have unique key fields."
            ]
        };
        
        return { content: [{ type: 'text', text: JSON.stringify(result, null, 2) }] };
    }
);

// Tool: testQuest
// Define more specific Zod schemas if possible, using passthrough() for now
const testQuestInputSchema = z.object({
  quest_data: z.object({}).passthrough().optional().describe("Quest data to test"),
  step_data: z.object({}).passthrough().optional().describe("Step data to test"),
  test_inputs: z.object({}).passthrough().optional().describe("Custom inputs to use for testing"),
  user_id: z.number().int().optional().describe("Optional user ID to test with"),
}).refine(data => data.quest_data || data.step_data, {
    message: "Must provide either quest_data or step_data",
});

server.tool(
    "testQuest",
    "Test a quest or step without affecting the database",
    testQuestInputSchema,
    async (args) => {
        // Extract relevant data for the API call
        const data = {};
        if (args.quest_data) data.quest_data = args.quest_data;
        if (args.step_data) data.step_data = args.step_data;
        if (args.test_inputs) data.test_inputs = args.test_inputs;
        if (args.user_id) data.user_id = args.user_id;

        if (config.simulationMode) return simulateResponse('testQuest', '/test-quest', args); // Pass original args to simulation

        return makeApiRequest('POST', '/test-quest', data);
    }
);


// Start the server
async function main() {
    const transport = new StdioServerTransport();

    // Optional: Log transport errors
    transport.onerror = (error) => {
        console.error("[apex-faucet-mcp] Error in transport:", error);
    };

    // Optional: Log when the transport closes
     transport.onclose = () => {
         console.error("[apex-faucet-mcp] Transport closed.");
         // The SDK handles cleanup, but you can add custom logic here if needed
     };

    console.error("[apex-faucet-mcp] Connecting server to stdio transport...");
    await server.connect(transport);
    console.error("[apex-faucet-mcp] MCP Server running on stdio using SDK.");
}

main().catch((error) => {
    console.error("[apex-faucet-mcp] Fatal error during server startup:", error);
    process.exit(1);
});

// Note: Removed custom SIGINT/SIGTERM handlers. The SDK and Node's lifecycle
// should handle shutdown more gracefully when stdin closes or signals are received.
// If specific cleanup is needed on exit, process.on('exit', ...) can be used,
// but ensure it doesn't interfere with SDK cleanup. 