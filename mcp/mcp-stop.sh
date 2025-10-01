#!/bin/bash

# Find and kill MCP server process
echo "Stopping Apex Faucet MCP server..."

# Look for the process running mcp-server.js
PID=$(ps aux | grep "[m]cp-server.js" | awk '{print $2}')

if [ -n "$PID" ]; then
    echo "Found MCP server with PID $PID, sending SIGINT..."
    kill -INT $PID
    echo "Server stopped."
else
    echo "No running MCP server found."
fi 