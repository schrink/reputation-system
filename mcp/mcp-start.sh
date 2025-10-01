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

# Start the MCP server with nohup to keep it running after Claude connections
echo "Starting Apex Faucet MCP server..."
cd "$(dirname "$0")"
nohup node mcp-server.js > mcp-output.log 2>&1 &

# Output PID for management
echo "Server started with PID $!"
echo "To stop server: kill $!" 