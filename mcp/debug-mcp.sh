#!/bin/bash

# Simple debugging script for MCP

# Set terminal colors for better visibility
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[1;33m'
BLUE='\033[0;34m'
NC='\033[0m' # No Color

echo -e "${BLUE}====================================${NC}"
echo -e "${BLUE}    MCP Debugging Session          ${NC}"
echo -e "${BLUE}====================================${NC}"
echo

# Make sure Node.js is installed
if ! command -v node &> /dev/null; then
    echo -e "${RED}Error: Node.js is not installed or not in PATH${NC}"
    exit 1
fi

echo -e "${GREEN}Starting the MCP server in debug mode...${NC}"
echo -e "${YELLOW}This will run until you press Ctrl+C${NC}"
echo

# Set environment variables
export APEX_MCP_API_TOKEN="anGeMvRYQ6vsXPYx2eTGjPKM0cKOvNpbEjKW2jHG9d6003e6"
export APEX_MCP_API_URL="https://reputation.apexfusion.test/api/ai"
export MCP_SIMULATION_MODE="true"
export DEBUG="*"

# Run with Node.js debugging
node --trace-warnings "$(dirname "$0")/mcp-server.js" 2>&1 | tee mcp-debug.log

# This part will only execute if the process exits
echo
echo -e "${BLUE}====================================${NC}"
echo -e "${BLUE}    MCP Server Session Ended       ${NC}"
echo -e "${BLUE}====================================${NC}"
echo -e "${GREEN}Debug log saved to: mcp-debug.log${NC}" 