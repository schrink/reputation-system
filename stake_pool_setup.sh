#!/bin/bash

set -e  # Exit immediately if a command exits with a non-zero status

# Set environment variables
export NETWORK_MAGIC=3311
export CARDANO_NODE_SOCKET_PATH=/ipc/node.socket
DOCKER_CONTAINER_NAME="prime-public-testnet-tools-v4-apex-relay-1"
GENESIS_FILE_PATH=./config/node/genesis/shelley/genesis.json
BLOCKFROST_API_URL="http://localhost:3033"
NODE_HOME=/config
WORK_DIR=$NODE_HOME/keys

# Create directories on the host and in the Docker container
rm -rf $WORK_DIR
mkdir -p $WORK_DIR
docker exec -it $DOCKER_CONTAINER_NAME rm -rf $WORK_DIR
docker exec -it $DOCKER_CONTAINER_NAME mkdir -p $WORK_DIR

# Function to run commands in Docker container
run_in_docker() {
  docker exec -it $DOCKER_CONTAINER_NAME "$@"
}

# Function to check transaction confirmation
wait_for_confirmation() {
  local address=$1
  local retries=30
  local wait_time=10

  echo "Waiting for transaction to be confirmed..."
  initial_utxo=$(run_in_docker cardano-cli query utxo --address "$address" --testnet-magic $NETWORK_MAGIC --socket-path $CARDANO_NODE_SOCKET_PATH)

  for ((i=0; i<$retries; i++)); do
    echo "Checking transaction confirmation... ($((i+1))/$retries)"
    current_utxo=$(run_in_docker cardano-cli query utxo --address "$address" --testnet-magic $NETWORK_MAGIC --socket-path $CARDANO_NODE_SOCKET_PATH)

    if [[ "$current_utxo" != "$initial_utxo" ]]; then
      echo "Transaction confirmed."
      return
    fi
    sleep $wait_time
  done

  echo "Transaction not confirmed after $((retries * wait_time)) seconds. Please check the transaction manually."
  exit 1
}


# Function to convert APEX to Lovelace (1 APEX = 1,000,000 Lovelace)
apex_to_lovelace() {
  echo "$1 * 1000000" | bc
}

# Colors for prompts
RED='\033[0;31m'
GREEN='\033[0;32m'
YELLOW='\033[0;33m'
CYAN='\033[0;36m'
NC='\033[0m' # No Color

# Disclaimer
echo -e "${RED}============================================"
echo -e "          IMPORTANT DISCLAIMER"
echo -e "============================================${NC}"
echo -e "${YELLOW}This script is intended for testnet use only.${NC}"
echo -e "${YELLOW}For mainnet, many keys should be generated on an air-gapped machine.${NC}"
echo -e "${YELLOW}Do not use this script for mainnet without proper security precautions.${NC}"
echo -e "${RED}============================================${NC}"

# Function to check if the pool name or ticker already exists
check_existing_pools() {
  local name=$1
  local ticker=$2

  echo "Checking if the pool name or ticker already exists..."

  # Get all pool IDs
  POOL_IDS=$(curl -s "$BLOCKFROST_API_URL/pools")

  for pool_id in $(echo "$POOL_IDS" | jq -r '.[]'); do
    response=$(curl -s -w "%{http_code}" "$BLOCKFROST_API_URL/pools/$pool_id/metadata" -o /tmp/metadata.json)
    http_code=$(echo $response | tail -c 4)
    if [ "$http_code" == "500" ]; then
      continue
    fi

    metadata_url=$(cat /tmp/metadata.json | jq -r '.url')
    if [[ ! -z "$metadata_url" ]]; then
      metadata=$(curl -s "$metadata_url")
      existing_name=$(echo "$metadata" | jq -r '.name')
      existing_ticker=$(echo "$metadata" | jq -r '.ticker')

      if ([[ "$existing_name" == "$name" ]] || [[ "$existing_ticker" == "$ticker" ]]); then
        echo -e "${RED}A pool with the name '$name' or ticker '$ticker' already exists.${NC}"
        return 1
      fi
    fi
  done

  return 0
}

# Prompt for necessary values
while true; do
  echo -e "${CYAN}============================================"
  echo -e "     Stake Pool Setup Wizard"
  echo -e "============================================${NC}"
  read -p "$(echo -e ${CYAN}Enter your relay node DNS \(default: relay1-testnet.charlie-vitaly.top\): ${NC})" RELAY_DNS
  RELAY_DNS=${RELAY_DNS:-relay1-testnet.charlie-vitaly.top}
  read -p "$(echo -e ${CYAN}Enter your relay node port \(default: 5521\): ${NC})" RELAY_PORT
  RELAY_PORT=${RELAY_PORT:-5521}

  # Prompt for metadata values
  echo -e "${CYAN}============================================"
  echo -e "     Stake Pool Metadata"
  echo -e "============================================${NC}"
  read -p "$(echo -e ${CYAN}Enter pool name \(default: CharlieVitalySuperstar\): ${NC})" POOL_NAME
  POOL_NAME=${POOL_NAME:-CharlieVitalySuperstar}
  read -p "$(echo -e ${CYAN}Enter pool description \(default: Charile Vitaly Superstar Stake Pool\): ${NC})" POOL_DESCRIPTION
  POOL_DESCRIPTION=${POOL_DESCRIPTION:-Charile Vitaly Superstar Stake Pool}
  read -p "$(echo -e ${CYAN}Enter pool ticker \(default: CVS\): ${NC})" POOL_TICKER
  POOL_TICKER=${POOL_TICKER:-CVS}
  read -p "$(echo -e ${CYAN}Enter pool homepage \(default: https://charlie-vitaly.top\): ${NC})" POOL_HOMEPAGE
  POOL_HOMEPAGE=${POOL_HOMEPAGE:-https://charlie-vitaly.top}

  if check_existing_pools "$POOL_NAME" "$POOL_TICKER"; then
    break
  else
    echo -e "${RED}Please enter a new pool name and ticker.${NC}"
  fi
done

# Prompt for stake pool setup values
echo -e "${CYAN}============================================"
echo -e "     Stake Pool Setup Values"
echo -e "============================================${NC}"
read -p "$(echo -e ${CYAN}Enter pool pledge \(default: 25 APEX\): ${NC})" POOL_PLEDGE
POOL_PLEDGE=${POOL_PLEDGE:-25}
POOL_PLEDGE_LOVELACE=$(apex_to_lovelace $POOL_PLEDGE)

read -p "$(echo -e ${CYAN}Enter pool cost \(default: 15 APEX\): ${NC})" POOL_COST
POOL_COST=${POOL_COST:-15}
POOL_COST_LOVELACE=$(apex_to_lovelace $POOL_COST)

read -p "$(echo -e ${CYAN}Enter pool margin \(default: 0.15\): ${NC})" POOL_MARGIN
POOL_MARGIN=${POOL_MARGIN:-0.15}

DEFAULT_METADATA_PATH="/metadata.json"

# Prompt for metadata URL
read -p "$(echo -e ${CYAN}Enter the relative path for your metadata file \(e.g., /metadata.json\): ${NC})" METADATA_PATH

# Use the default value if no input is provided
METADATA_PATH=${METADATA_PATH:-$DEFAULT_METADATA_PATH}

METADATA_URL="$POOL_HOMEPAGE$METADATA_PATH"

# Generate keys and certificates
run_in_docker cardano-cli node key-gen-KES --verification-key-file $WORK_DIR/kes.vkey --signing-key-file $WORK_DIR/kes.skey
echo -e "${GREEN}Generated and copied KES keys.${NC}"

run_in_docker cardano-cli node key-gen --cold-verification-key-file $WORK_DIR/node.vkey --cold-signing-key-file $WORK_DIR/node.skey --operational-certificate-issue-counter $WORK_DIR/node.counter
echo -e "${GREEN}Generated and copied node cold keys and node counter.${NC}"

# Get current slot
CURRENT_SLOT=$(run_in_docker cardano-cli query tip --testnet-magic $NETWORK_MAGIC --socket-path $CARDANO_NODE_SOCKET_PATH | jq -r '.slot')
echo -e "${CYAN}Current Slot: $CURRENT_SLOT${NC}"

# Determine slots per KES period
SLOTS_PER_KES_PERIOD=$(cat $GENESIS_FILE_PATH | jq -r '.slotsPerKESPeriod')
echo -e "${CYAN}Slots per KES period: $SLOTS_PER_KES_PERIOD${NC}"

# Calculate KES period
START_KES_PERIOD=$(expr ${CURRENT_SLOT} / ${SLOTS_PER_KES_PERIOD})
echo -e "${CYAN}Start KES Period: $START_KES_PERIOD${NC}"

# Generate operational certificate
run_in_docker cardano-cli node issue-op-cert --kes-verification-key-file $WORK_DIR/kes.vkey --cold-signing-key-file $WORK_DIR/node.skey --operational-certificate-issue-counter $WORK_DIR/node.counter --kes-period $START_KES_PERIOD --out-file $WORK_DIR/node.cert
echo -e "${GREEN}Generated and copied operational certificate.${NC}"

run_in_docker cardano-cli node key-gen-VRF --verification-key-file $WORK_DIR/vrf.vkey --signing-key-file $WORK_DIR/vrf.skey
echo -e "${GREEN}Generated and copied VRF keys.${NC}"

run_in_docker cardano-cli address key-gen --verification-key-file $WORK_DIR/payment.vkey --signing-key-file $WORK_DIR/payment.skey
echo -e "${GREEN}Generated and copied payment keys.${NC}"

run_in_docker cardano-cli stake-address key-gen --verification-key-file $WORK_DIR/stake.vkey --signing-key-file $WORK_DIR/stake.skey
echo -e "${GREEN}Generated and copied stake keys.${NC}"

run_in_docker cardano-cli stake-address build --stake-verification-key-file $WORK_DIR/stake.vkey --out-file $WORK_DIR/stake.addr --testnet-magic $NETWORK_MAGIC
if [ ! -f "$WORK_DIR/stake.addr" ]; then
  echo -e "${RED}Failed to create stake.addr file.${NC}"
  exit 1
fi
echo -e "${GREEN}Generated and copied stake address.${NC}"

run_in_docker cardano-cli address build --payment-verification-key-file $WORK_DIR/payment.vkey --stake-verification-key-file $WORK_DIR/stake.vkey --out-file $WORK_DIR/payment.addr --testnet-magic $NETWORK_MAGIC
if [ ! -f "$WORK_DIR/payment.addr" ]; then
  echo -e "${RED}Failed to create payment.addr file.${NC}"
  exit 1
fi
echo -e "${GREEN}Generated and copied payment address.${NC}"

run_in_docker cardano-cli stake-address registration-certificate --stake-verification-key-file $WORK_DIR/stake.vkey --out-file $WORK_DIR/stake.cert
if [ ! -f "$WORK_DIR/stake.cert" ]; then
  echo -e "${RED}Failed to create stake.cert file.${NC}"
  exit 1
fi
echo -e "${GREEN}Generated and copied stake address registration certificate.${NC}"

# Generate metadata hash
cat <<EOF > $WORK_DIR/sp_metadata.json
{
  "name": "$POOL_NAME",
  "description": "$POOL_DESCRIPTION",
  "ticker": "$POOL_TICKER",
  "homepage": "$POOL_HOMEPAGE"
}
EOF

# Check if the metadata file is created successfully
if [[ ! -f "$WORK_DIR/sp_metadata.json" ]]; then
  echo -e "${RED}Failed to create metadata file sp_metadata.json.${NC}"
  exit 1
fi

# Generate metadata hash and print it
metadata_hash=$(run_in_docker cardano-cli stake-pool metadata-hash --pool-metadata-file $WORK_DIR/sp_metadata.json | tr -d '\n\r')
if [[ -z "$metadata_hash" ]]; then
  echo -e "${RED}Failed to generate metadata hash.${NC}"
  exit 1
fi
echo "Metadata hash: $metadata_hash"
echo "$metadata_hash" > $WORK_DIR/poolMetaDataHashFile.txt
echo -e "${GREEN}Generated new stake pool metadata hash.${NC}"

# Prompt the user to upload the metadata file to the web server
echo -e "${CYAN}Please upload the metadata file to the following URL:${NC}"
echo -e "${CYAN}$METADATA_URL${NC}"
echo -e "${CYAN}Press Enter to continue after uploading the file...${NC}"
read

# Verify the metadata URL is accessible
echo -e "${CYAN}Verifying the metadata URL is accessible...${NC}"
metadata_check=$(curl -s -o /dev/null -w "%{http_code}" $METADATA_URL)
if [[ "$metadata_check" != "200" ]]; then
  echo -e "${RED}Metadata URL is not accessible. Please ensure the file is uploaded correctly and try again.${NC}"
  exit 1
fi
echo -e "${GREEN}Metadata URL is accessible.${NC}"

# Query protocol parameters and get min pool cost and stake pool depositi
run_in_docker cardano-cli query protocol-parameters --testnet-magic $NETWORK_MAGIC --socket-path $CARDANO_NODE_SOCKET_PATH --out-file $WORK_DIR/params.json
if [ ! -f "$WORK_DIR/params.json" ]; then
    echo -e "${RED}Failed to generate params.json.${NC}"
    exit 1
fi

export MIN_POOL_COST=$(cat $WORK_DIR/params.json | jq -r .minPoolCost)
echo -e "${CYAN}minPoolCost: ${MIN_POOL_COST}${NC}"

export STAKE_ADDRESS_DEPOSIT=$(cat $WORK_DIR/params.json | jq -r .stakeAddressDeposit)
echo -e "${CYAN}stakeAddressDeposit: ${STAKE_ADDRESS_DEPOSIT}${NC}"

# Calculate the required funds
REQUIRED_FUNDS_LOVELACE=$((POOL_PLEDGE_LOVELACE + STAKE_ADDRESS_DEPOSIT + MIN_POOL_COST + 2000000))  # Adding an extra 2 APEX for fees
REQUIRED_FUNDS_APEX=$(echo "$REQUIRED_FUNDS_LOVELACE / 1000000" | bc)

# Check payment address balance
run_in_docker cardano-cli query utxo --address $(cat $WORK_DIR/payment.addr) --testnet-magic $NETWORK_MAGIC --socket-path $CARDANO_NODE_SOCKET_PATH --out-file $WORK_DIR/utxo.json
echo -e "${GREEN}Queried UTXO and saved to $WORK_DIR/utxo.json${NC}"

# Calculate total balance and verify sufficient funds
TOTAL_BALANCE=$(jq -r '[.[] | .value.lovelace] | add' $WORK_DIR/utxo.json)
TOTAL_BALANCE_APEX=$(echo "$TOTAL_BALANCE / 1000000" | bc)
if (( TOTAL_BALANCE < REQUIRED_FUNDS_LOVELACE )); then
  echo -e "${RED}Insufficient funds in payment address. Required: $REQUIRED_FUNDS_APEX APEX. Found: $TOTAL_BALANCE_APEX${NC}"
  echo -e "${CYAN}Please fund the address $(cat $WORK_DIR/payment.addr) using the faucet at https://developers.apexfusion.org and press Enter to continue...${NC}"
  read -p "$(echo -e ${CYAN}Press Enter to continue after funding the address...${NC})"
  run_in_docker cardano-cli query utxo --address $(cat $WORK_DIR/payment.addr) --testnet-magic $NETWORK_MAGIC --socket-path $CARDANO_NODE_SOCKET_PATH --out-file $WORK_DIR/utxo.json
  docker cp $DOCKER_CONTAINER_NAME:$WORK_DIR/utxo.json $WORK_DIR/utxo.json
  TOTAL_BALANCE=$(jq -r '[.[] | .value.lovelace] | add' $WORK_DIR/utxo.json)
  TOTAL_BALANCE_APEX=$(echo "$TOTAL_BALANCE / 1000000" | bc)
  if (( TOTAL_BALANCE < REQUIRED_FUNDS_LOVELACE )); then
    echo -e "${RED}Still insufficient funds in payment address. Exiting.${NC}"
    exit 1
  fi
fi
echo -e "${GREEN}Sufficient funds: $TOTAL_BALANCE_APEX${NC}"

# Restart the node with new keys
docker compose restart apex-relay

# Wait for block producer node to sync
echo -e "${CYAN}Waiting for block producing node to sync...${NC}"
sleep 3
# while true; do
#   SYNC_STATUS=$(run_in_docker cardano-cli query tip --testnet-magic $NETWORK_MAGIC --socket-path $CARDANO_NODE_SOCKET_PATH | jq -r '.syncProgress')
#   if [ "$SYNC_STATUS" == "100.00" ]; then
#     echo -e "${GREEN}Block producing node is fully synced.${NC}"
#     break
#   else
#     echo -e "${YELLOW}Sync progress: $SYNC_STATUS%${NC}"
#     sleep 10
#   fi
# done

# Get tx-ins automatically
TX_INS=$(jq -r 'keys[]' $WORK_DIR/utxo.json | awk '{print "--tx-in " $1}' | paste -sd " " -)
echo -e "${CYAN}Using tx-ins: $TX_INS${NC}"


# Calculate the amount to send
if (( STAKE_ADDRESS_DEPOSIT > 0 )); then
    SEND_AMOUNT_LOVELACE=$((${STAKE_ADDRESS_DEPOSIT} + 1000000))  # Stake address deposit + 1 APEX
else
    SEND_AMOUNT_LOVELACE=1000000  # 1 APEX
fi

# Build raw transaction
run_in_docker cardano-cli transaction build-raw $TX_INS --tx-out $(cat $WORK_DIR/payment.addr)+$SEND_AMOUNT_LOVELACE --tx-out $(cat $WORK_DIR/payment.addr)+$((${TOTAL_BALANCE} - $SEND_AMOUNT_LOVELACE - 200000)) --invalid-hereafter $((${CURRENT_SLOT} + 10000)) --fee 200000 --certificate $WORK_DIR/stake.cert --out-file $WORK_DIR/tx.raw

if [ ! -f "$WORK_DIR/tx.raw" ]; then
    echo -e "${RED}Failed to create tx.raw file.${NC}"
    exit 1
fi
echo -e "${GREEN}Built raw transaction.${NC}"

# Sign the transaction with all necessary keys
run_in_docker cardano-cli transaction sign --tx-body-file $WORK_DIR/tx.raw --signing-key-file $WORK_DIR/payment.skey --signing-key-file $WORK_DIR/stake.skey --testnet-magic $NETWORK_MAGIC --out-file $WORK_DIR/tx.signed
if [ ! -f "$WORK_DIR/tx.signed" ]; then
    echo -e "${RED}Failed to create tx.signed file.${NC}"
    exit 1
fi
echo -e "${GREEN}Signed the transaction.${NC}"

# Submit the transaction and wait for confirmation
run_in_docker cardano-cli transaction submit --tx-file $WORK_DIR/tx.signed --testnet-magic $NETWORK_MAGIC --socket-path $CARDANO_NODE_SOCKET_PATH
echo -e "${CYAN}Submitted the transaction. Waiting for confirmation...${NC}"
wait_for_confirmation $(cat $WORK_DIR/payment.addr)

echo -e "${CYAN}Registered stake address on blockchain${NC}"

# Generate pool registration certificate
run_in_docker cardano-cli stake-pool registration-certificate \
    --cold-verification-key-file $WORK_DIR/node.vkey \
    --vrf-verification-key-file $WORK_DIR/vrf.vkey \
    --pool-pledge $POOL_PLEDGE_LOVELACE \
    --pool-cost $POOL_COST_LOVELACE \
    --pool-margin $POOL_MARGIN \
    --pool-reward-account-verification-key-file $WORK_DIR/stake.vkey \
    --pool-owner-stake-verification-key-file $WORK_DIR/stake.vkey \
    --testnet-magic $NETWORK_MAGIC \
    --single-host-pool-relay $RELAY_DNS \
    --pool-relay-port $RELAY_PORT \
    --metadata-url $METADATA_URL \
    --metadata-hash $metadata_hash \
    --out-file $WORK_DIR/pool.cert
if [ ! -f "$WORK_DIR/pool.cert" ]; then
    echo -e "${RED}Failed to create pool.cert file.${NC}"
    exit 1
fi
echo -e "${GREEN}Generated pool registration certificate.${NC}"

# Generate delegation certificate
# echo "cardano-cli stake-address delegation-certificate --stake-verification-key-file $WORK_DIR/stake.vkey --cold-verification-key-file $WORK_DIR/node.vkey --out-file $WORK_DIR/deleg.cert"
run_in_docker cardano-cli stake-address delegation-certificate --stake-verification-key-file $WORK_DIR/stake.vkey --cold-verification-key-file $WORK_DIR/node.vkey --out-file $WORK_DIR/deleg.cert
if [ ! -f "$WORK_DIR/deleg.cert" ]; then
    echo -e "${RED}Failed to create deleg.cert file.${NC}"
    exit 1
fi
echo -e "${GREEN}Generated delegation certificate.${NC}"

# Get current slot
CURRENT_SLOT=$(run_in_docker cardano-cli query tip --testnet-magic $NETWORK_MAGIC --socket-path $CARDANO_NODE_SOCKET_PATH | jq -r '.slot')
echo -e "${CYAN}Current Slot: $CURRENT_SLOT${NC}"

# Check payment address balance
run_in_docker cardano-cli query utxo --address $(cat $WORK_DIR/payment.addr) --testnet-magic $NETWORK_MAGIC --socket-path $CARDANO_NODE_SOCKET_PATH --out-file $WORK_DIR/utxo.json
echo -e "${GREEN}Queried UTXO and saved to $WORK_DIR/utxo.json${NC}"

# Get tx-ins automatically
TX_INS=$(jq -r 'keys[]' $WORK_DIR/utxo.json | awk '{print "--tx-in " $1}' | paste -sd " " -)
echo -e "${CYAN}Using tx-ins: $TX_INS${NC}"

TOTAL_BALANCE=$(jq -r '[.[] | .value.lovelace] | add' $WORK_DIR/utxo.json)

echo "${CYAN}Total Balance: $TOTAL_BALANCE DFM{NC}"

# Build raw transaction
run_in_docker cardano-cli transaction build-raw $TX_INS --tx-out $(cat $WORK_DIR/payment.addr)+$POOL_PLEDGE_LOVELACE --tx-out $(cat $WORK_DIR/payment.addr)+$((${TOTAL_BALANCE} - $POOL_PLEDGE_LOVELACE - 200000)) --invalid-hereafter $((${CURRENT_SLOT} + 10000)) --fee 200000 --certificate-file $WORK_DIR/pool.cert --certificate-file $WORK_DIR/deleg.cert --out-file $WORK_DIR/tx-pledge.raw

if [ ! -f "$WORK_DIR/tx-pledge.raw" ]; then
    echo -e "${RED}Failed to create tx-pledge.raw file.${NC}"
    exit 1
fi
echo -e "${GREEN}Built raw transaction.${NC}"

# Verify the transaction
#run_in_docker cardano-cli transaction view --tx-body-file $WORK_DIR/tx-pledge.raw

# Sign the transaction with all necessary keys
run_in_docker cardano-cli transaction sign --tx-body-file $WORK_DIR/tx-pledge.raw --signing-key-file $WORK_DIR/payment.skey --signing-key-file $WORK_DIR/node.skey --signing-key-file $WORK_DIR/stake.skey --testnet-magic $NETWORK_MAGIC --out-file $WORK_DIR/tx-pledge.signed
if [ ! -f "$WORK_DIR/tx-pledge.signed" ]; then
    echo -e "${RED}Failed to create tx-pledge.signed file.${NC}"
    exit 1
fi
echo -e "${GREEN}Signed the transaction.${NC}"

# Submit the transaction and wait for confirmation
run_in_docker cardano-cli transaction submit --tx-file $WORK_DIR/tx-pledge.signed --testnet-magic $NETWORK_MAGIC --socket-path $CARDANO_NODE_SOCKET_PATH
echo -e "${CYAN}Submitted the pool registration transaction. Waiting for confirmation...${NC}"
wait_for_confirmation $(cat $WORK_DIR/payment.addr)

# Get stake pool ID if not already retrieved
run_in_docker cardano-cli stake-pool id --cold-verification-key-file $WORK_DIR/node.vkey --output-format hex > $WORK_DIR/sp_id.txt
if [ ! -f "$WORK_DIR/sp_id.txt" ]; then
    echo -e "${RED}Failed to create sp_id.txt file.${NC}"
    exit 1
fi
echo -e "${GREEN}Retrieved hex stake pool ID: $(cat $WORK_DIR/sp_id.txt)${NC}"

POOL_ID_HEX=$(cat $WORK_DIR/sp_id.txt)
POOL_ID_BASE64=$(echo -n $POOL_ID_HEX | xxd -r -p | base64)
echo -e "${GREEN}Congratulations, this is your new stake pool registered - $POOL_ID_BASE64${NC}"

# Check stake pool registration
run_in_docker cardano-cli query stake-snapshot --stake-pool-id $(cat $WORK_DIR/sp_id.txt) --testnet-magic $NETWORK_MAGIC --socket-path $CARDANO_NODE_SOCKET_PATH
echo -e "${GREEN}Checked stake pool registration.${NC}"

# Generate topology.json for block producer and relay
echo -e "${CYAN}Generating topology.json files...${NC}"

# Fetch the IP address and port of the current machine
IP_ADDRESS=$(hostname -I | awk '{print $1}')
PORT=5521

# Block Producer Topology
cat <<EOF > $WORK_DIR/topology-block-producer.json
{
  "localRoots": [],
  "publicRoots": [
    { "accessPoints": [
        { "address": "$RELAY_DNS", "port": $RELAY_PORT }
      ],
      "advertise": false,
      "valency": 1
    }
  ],
  "useLedgerAfterSlot": 0
}
EOF
echo -e "${GREEN}Generated topology-block-producer.json${NC}"

# Relay Topology
cat <<EOF > $WORK_DIR/topology-relay.json
{
  "localRoots": [
    { "accessPoints": [
        { "address": "$IP_ADDRESS", "port": $PORT }
      ],
      "advertise": false,
      "valency": 1
    }
  ],
  "publicRoots": [
    { "accessPoints": [
        { "address": "167.235.223.34", "port": 5348 },
        { "address": "34.172.103.126", "port": 3001 },
        { "address": "34.72.34.21", "port": 3001 },
        { "address": "84.247.179.231", "port": 7000 },
        { "address": "relaynode1.charli3.com", "port": 6000 },
        { "address": "49.13.218.63", "port": 5521 },
        { "address": "74.249.184.246", "port": 5520 },
        { "address": "213.239.234.66", "port": 5358 },
        { "address": "15.235.84.202", "port": 5358 }
      ],
      "advertise": true,
      "valency": 1
    },
    { "accessPoints": [
        { "address": "prime-pub-testnet-relay.cryptoblocks.pro", "port": 5520 }
      ],
      "advertise": true,
      "valency": 2
    },
    { "accessPoints": [
        { "address": "prime-pub-testnet-relay.cryptoblocks.pro", "port": 5521 }
      ],
      "advertise": true,
      "valency": 4
    },
    { "accessPoints": [
        { "address": "prime-pub-testnet-relay.cryptoblocks.pro", "port": 5522 }
      ],
      "advertise": true,
      "valency": 4
    }
  ],
  "useLedgerAfterSlot": 0
}
EOF
echo -e "${GREEN}Generated topology-relay.json${NC}"

echo -e "${CYAN}Instructions for setting up topology.json on the block producer and relay:${NC}"
echo -e "${CYAN}1. Copy topology-block-producer.json to the block producer node.${NC}"
echo -e "${CYAN}2. Copy topology-relay.json to the relay node.${NC}"
echo -e "${CYAN}3. Restart the nodes to apply the new topology configurations.${NC}"
