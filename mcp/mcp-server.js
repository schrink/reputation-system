#!/usr/bin/env node

const fs = require('fs');
const axios = require('axios');

// Configuration
const config = {
    apiToken: process.env.APEX_MCP_API_TOKEN || 'anGeMvRYQ6vsXPYx2eTGjPKM0cKOvNpbEjKW2jHG9d6003e6',
    apiUrl: process.env.APEX_MCP_API_URL || 'https://reputation.apexfusion.test/api/ai',
    simulationMode: process.env.MCP_SIMULATION_MODE === 'true' || true
};

// MCP Protocol implementation
class MCPServer {
    constructor() {
        this.buffer = '';
        this.initialized = false;
        
        // Initialize stdin/stdout
        process.stdin.setEncoding('utf8');
        
        // Prevent program from exiting when stdin closes
        process.stdin.resume();
        
        // Log startup
        this.log('MCP Server started');
    }
    
    start() {
        // Handle input data
        process.stdin.on('data', (chunk) => {
            this.log(`Received data chunk: ${chunk}`);
            this.buffer += chunk;
            this.processBuffer();
        });
        
        // Handle server shutdown
        process.on('SIGINT', () => {
            this.log('Received SIGINT, shutting down');
            process.exit(0);
        });
        
        process.on('SIGTERM', () => {
            this.log('Received SIGTERM, shutting down');
            process.exit(0);
        });
    }
    
    processBuffer() {
        // Check for Content-Length header
        const match = this.buffer.match(/Content-Length: (\d+)\r\n\r\n/);
        if (!match) return;
        
        const contentLength = parseInt(match[1], 10);
        const headerEndPos = this.buffer.indexOf('\r\n\r\n') + 4;
        const messageEndPos = headerEndPos + contentLength;
        
        // If we have the complete message
        if (this.buffer.length >= messageEndPos) {
            const jsonString = this.buffer.substring(headerEndPos, messageEndPos);
            this.buffer = this.buffer.substring(messageEndPos);
            
            try {
                const message = JSON.parse(jsonString);
                this.log(`Received message: ${JSON.stringify(message)}`);
                this.handleMessage(message);
            } catch (err) {
                this.log(`Error parsing JSON: ${err.message}`);
            }
            
            // Continue processing if there's more in the buffer
            if (this.buffer.length > 0) {
                this.processBuffer();
            }
        }
    }
    
    handleMessage(message) {
        this.log(`Handling message: ${JSON.stringify(message)}`);
        if (!message.method) return;
        
        switch (message.method) {
            case 'initialize':
                this.log('Processing initialize message');
                this.initialized = true;
                const capabilities = this.getCapabilities();
                this.log(`Sending capabilities: ${JSON.stringify(capabilities)}`);
                this.sendResponse(message.id, capabilities);
                this.log('Initialization complete, response sent');
                break;
                
            case 'execute':
                if (!this.initialized) {
                    this.sendError(message.id, -32803, 'Server not initialized');
                    return;
                }
                this.executeFunction(message);
                break;
                
            case 'shutdown':
                this.log('Shutting down server');
                this.sendResponse(message.id, null);
                process.exit(0);
                break;
                
            default:
                this.log(`Unknown method: ${message.method}`);
                this.sendError(message.id, -32000, `Unknown function: ${message.method}`);
        }
    }
    
    executeFunction(message) {
        try {
            const { api, arguments: args = {} } = message.params;
            
            this.log(`Executing function: ${api} with args: ${JSON.stringify(args)}`);
            
            // Handle functions
            switch (api) {
                case 'getQuestTypes':
                    this.makeApiRequest('GET', '/quest-types', null, message.id);
                    break;
                    
                case 'getQuest':
                    this.makeApiRequest('GET', `/quests/${args.questId}`, null, message.id);
                    break;
                    
                case 'createQuest':
                    this.makeApiRequest('POST', '/quests', args.questData, message.id);
                    break;
                    
                case 'updateQuest':
                    this.makeApiRequest('PUT', `/quests/${args.questId}`, args.questData, message.id);
                    break;
                    
                case 'addQuestStep':
                    this.makeApiRequest('POST', `/quests/${args.questId}/steps`, args.stepData, message.id);
                    break;
                    
                case 'getVerificationScripts':
                    this.makeApiRequest('GET', '/verification-scripts', null, message.id);
                    break;
                    
                case 'getScriptParameters':
                    this.makeApiRequest('GET', `/verification-scripts/${args.scriptName}`, null, message.id);
                    break;
                    
                case 'getAllQuests':
                    this.makeApiRequest('GET', '/all-quests', null, message.id);
                    break;
                    
                case 'getQuestSteps':
                    this.makeApiRequest('GET', `/quests/${args.questId}/steps`, null, message.id);
                    break;
                    
                case 'testQuest':
                    const data = {};
                    if (args.quest_data) data.quest_data = args.quest_data;
                    if (args.step_data) data.step_data = args.step_data;
                    if (args.test_inputs) data.test_inputs = args.test_inputs;
                    if (args.user_id) data.user_id = args.user_id;
                    
                    if (!data.quest_data && !data.step_data) {
                        this.sendError(message.id, -32000, 'Must provide either quest_data or step_data');
                        return;
                    }
                    
                    this.makeApiRequest('POST', '/test-quest', data, message.id);
                    break;
                    
                default:
                    this.sendError(message.id, -32000, `Unknown function: ${api}`);
            }
        } catch (err) {
            this.sendError(message.id, -32000, err.message);
        }
    }
    
    makeApiRequest(method, endpoint, data, messageId) {
        this.log(`Making API request: ${method} ${endpoint} with data: ${JSON.stringify(data)}`);
        
        // If in simulation mode, return mock data
        if (config.simulationMode) {
            this.log('Using simulation mode');
            this.sendResponse(messageId, this.simulateResponse(endpoint, data));
            return;
        }
        
        // Make actual API request
        axios({
            method,
            url: `${config.apiUrl}${endpoint}`,
            data,
            headers: {
                'Authorization': `Bearer ${config.apiToken}`,
                'Content-Type': 'application/json',
                'Accept': 'application/json'
            }
        })
        .then(response => {
            this.log(`API response: ${JSON.stringify(response.data)}`);
            this.sendResponse(messageId, response.data);
        })
        .catch(error => {
            const errorMessage = error.response 
                ? `API error: ${error.response.status} - ${JSON.stringify(error.response.data)}`
                : `Network error: ${error.message}`;
            
            this.log(errorMessage);
            this.sendError(messageId, -32000, errorMessage);
        });
    }
    
    simulateResponse(endpoint, data) {
        // Simulate API responses for testing
        if (endpoint === '/test-quest') {
            if (data.quest_data) {
                return {
                    success: true,
                    message: 'Test completed successfully',
                    test_results: {
                        quest_id: 1,
                        quest_name: data.quest_data.name || 'Test Quest',
                        steps_results: [{
                            step_id: 1,
                            step_name: 'Test Step',
                            validation_type: 'script',
                            test_result: {
                                success: true,
                                status: 'verified',
                                inputs_used: data.test_inputs || {},
                                response: {
                                    data: {
                                        status: 'verified',
                                        message: 'Verification successful'
                                    }
                                }
                            }
                        }]
                    }
                };
            } else if (data.step_data) {
                return {
                    success: true,
                    message: 'Test completed successfully',
                    test_results: {
                        success: true,
                        status: 'verified',
                        script_path: data.step_data.script_path,
                        validation_type: data.step_data.validation_type || 'script',
                        inputs_used: data.test_inputs || {},
                        handler_used: 'TestVerifier',
                        response: {
                            success: true,
                            data: {
                                status: 'verified',
                                message: 'Step verification successful'
                            }
                        }
                    }
                };
            }
        }
        
        // Default simulated response
        return {
            success: true,
            data: {
                message: `Simulated response for ${endpoint}`
            }
        };
    }
    
    getCapabilities() {
        return {
            capabilities: {
                executionApis: {
                    getQuestTypes: {
                        description: 'Get all available quest types'
                    },
                    getQuest: {
                        description: 'Get details for a specific quest',
                        parameters: {
                            questId: {
                                type: 'integer',
                                description: 'ID of the quest to retrieve'
                            }
                        }
                    },
                    createQuest: {
                        description: 'Create a new quest with the provided data',
                        parameters: {
                            questData: {
                                type: 'object',
                                description: 'Data for the new quest including name, description, steps, etc.'
                            }
                        }
                    },
                    updateQuest: {
                        description: 'Update an existing quest',
                        parameters: {
                            questId: {
                                type: 'integer',
                                description: 'ID of the quest to update'
                            },
                            questData: {
                                type: 'object',
                                description: 'Updated quest data'
                            }
                        }
                    },
                    addQuestStep: {
                        description: 'Add a step to an existing quest',
                        parameters: {
                            questId: {
                                type: 'integer',
                                description: 'ID of the quest to add a step to'
                            },
                            stepData: {
                                type: 'object',
                                description: 'Step data to add'
                            }
                        }
                    },
                    getVerificationScripts: {
                        description: 'Get all available verification scripts'
                    },
                    getScriptParameters: {
                        description: 'Get parameters for a specific verification script',
                        parameters: {
                            scriptName: {
                                type: 'string',
                                description: 'Name of the script to get parameters for'
                            }
                        }
                    },
                    getAllQuests: {
                        description: 'Get all existing quests with their dependencies'
                    },
                    getQuestSteps: {
                        description: 'Get detailed steps for a specific quest',
                        parameters: {
                            questId: {
                                type: 'integer',
                                description: 'ID of the quest to get steps for'
                            }
                        }
                    },
                    testQuest: {
                        description: 'Test a quest or step without affecting the database',
                        parameters: {
                            quest_data: {
                                type: 'object',
                                description: 'Quest data to test (required if step_data not provided)'
                            },
                            step_data: {
                                type: 'object',
                                description: 'Step data to test (required if quest_data not provided)'
                            },
                            test_inputs: {
                                type: 'object',
                                description: 'Custom inputs to use for testing'
                            },
                            user_id: {
                                type: 'integer',
                                description: 'Optional user ID to test with'
                            }
                        }
                    }
                }
            },
            serverInfo: {
                name: 'apex-faucet-mcp',
                version: '1.0.0'
            }
        };
    }
    
    sendResponse(id, result) {
        const response = {
            jsonrpc: '2.0',
            id,
            result
        };
        
        this.sendMessage(response);
    }
    
    sendError(id, code, message) {
        const error = {
            jsonrpc: '2.0',
            id,
            error: {
                code,
                message
            }
        };
        
        this.sendMessage(error);
    }
    
    sendMessage(message) {
        const jsonString = JSON.stringify(message);
        const header = `Content-Length: ${Buffer.byteLength(jsonString, 'utf8')}\r\n\r\n`;
        
        process.stdout.write(header + jsonString);
        this.log(`Sent response: ${JSON.stringify(message, null, 2)}`);
    }
    
    log(message) {
        console.error(`[apex-faucet-mcp] ${message}`);
    }
}

// Start the server
const server = new MCPServer();
server.start(); 