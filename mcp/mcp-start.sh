#!/bin/bash

# Check if Node.js is installed
if ! command -v node &> /dev/null; then
    echo "Error: Node.js is not installed or not in the PATH."
    exit 1
fi

# Set up environment variables
export APEX_MCP_API_TOKEN="anGeMvRYQ6vsXPYx2eTGjPKM0cKOvNpbEjKW2jHG9d6003e6"
export APEX_MCP_API_URL="https://reputation.apexfusion.test/api/ai"
export MCP_SIMULATION_MODE="true"

# Start the MCP server
echo "Starting Apex Faucet MCP server..."
node "$(dirname "$0")/mcp-server.js" 