#!/bin/bash

set -e  # Exit immediately if a command exits with a non-zero status

# Set environment variables
# Changed from testnet usage to mainnet usage by removing '--testnet-magic' references
# and replacing them with '--mainnet' where needed.
export NETWORK_MAGIC=3311  # Not used on mainnet, but left as-is to preserve the script's structure.
export CARDANO_NODE_SOCKET_PATH=/ipc/node.socket
DOCKER_CONTAINER_NAME="prime-mainnet-921-prime-relay-1"
GENESIS_FILE_PATH=./config/node/genesis/shelley/genesis.json
BLOCKFROST_API_URL="http://localhost:3033"
NODE_HOME=/config
WORK_DIR=$NODE_HOME/keys
HOST_WORK_DIR=./config/node/keys

# Create directories on the host and in the Docker container
#rm -rf $HOST_WORK_DIR
mkdir -p $HOST_WORK_DIR

# Function to run commands in Docker container
run_in_docker() {
  docker exec -it $DOCKER_CONTAINER_NAME "$@"
}

# Function to check transaction confirmation
# This checks if UTXOs have changed on the address, signifying confirmation.
wait_for_confirmation() {
  local address=$1
  local retries=30
  local wait_time=10

  echo "Waiting for transaction to be confirmed..."
  initial_utxo=$(run_in_docker cardano-cli query utxo --address "$address" --mainnet --socket-path $CARDANO_NODE_SOCKET_PATH)

  for ((i=0; i<$retries; i++)); do
    echo "Checking transaction confirmation... ($((i+1))/$retries)"
    current_utxo=$(run_in_docker cardano-cli query utxo --address "$address" --mainnet --socket-path $CARDANO_NODE_SOCKET_PATH)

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
# This calls the Blockfrost API to see if there's a matching name/ticker in the metadata.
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
echo -e "${CYAN}Please go to https://developers.apexfusion.org/spo and generate your stake pool metadata.${NC}"
read -p "$(echo -e ${CYAN}Press any key to continue once you have done this...${NC})"
read -p "$(echo -e ${CYAN}Enter your stake pool metadata URL: ${NC})" METADATA_URL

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

# Generate keys and certificates
run_in_docker cardano-cli node key-gen-KES --verification-key-file $WORK_DIR/kes.vkey --signing-key-file $WORK_DIR/kes.skey
echo -e "${GREEN}Generated and copied KES keys.${NC}"

run_in_docker cardano-cli node key-gen \
  --cold-verification-key-file $WORK_DIR/node.vkey \
  --cold-signing-key-file $WORK_DIR/node.skey \
  --operational-certificate-issue-counter $WORK_DIR/node.counter
echo -e "${GREEN}Generated and copied node cold keys and node counter.${NC}"

# Get current slot
CURRENT_SLOT=$(run_in_docker cardano-cli query tip --mainnet --socket-path $CARDANO_NODE_SOCKET_PATH | jq -r '.slot')
echo -e "${CYAN}Current Slot: $CURRENT_SLOT${NC}"

# Determine slots per KES period
SLOTS_PER_KES_PERIOD=$(cat $GENESIS_FILE_PATH | jq -r '.slotsPerKESPeriod')
echo -e "${CYAN}Slots per KES period: $SLOTS_PER_KES_PERIOD${NC}"

# Calculate KES period
START_KES_PERIOD=$(expr ${CURRENT_SLOT} / ${SLOTS_PER_KES_PERIOD})
echo -e "${CYAN}Start KES Period: $START_KES_PERIOD${NC}"

# Generate operational certificate
run_in_docker cardano-cli node issue-op-cert \
  --kes-verification-key-file $WORK_DIR/kes.vkey \
  --cold-signing-key-file $WORK_DIR/node.skey \
  --operational-certificate-issue-counter $WORK_DIR/node.counter \
  --kes-period $START_KES_PERIOD \
  --out-file $WORK_DIR/node.cert
echo -e "${GREEN}Generated and copied operational certificate.${NC}"

run_in_docker cardano-cli node key-gen-VRF \
  --verification-key-file $WORK_DIR/vrf.vkey \
  --signing-key-file $WORK_DIR/vrf.skey
echo -e "${GREEN}Generated and copied VRF keys.${NC}"

# Generate payment keys
if [ -f "$HOST_WORK_DIR/payment.vkey" ] && [ -f "$HOST_WORK_DIR/payment.skey" ]; then
  echo -e "${CYAN}Payment keys already exist. Skipping generation.${NC}"
else
  run_in_docker cardano-cli address key-gen \
    --verification-key-file $WORK_DIR/payment.vkey \
    --signing-key-file $WORK_DIR/payment.skey
  echo -e "${GREEN}Generated payment keys.${NC}"
fi

# Generate stake keys
if [ -f "$HOST_WORK_DIR/stake.vkey" ] && [ -f "$HOST_WORK_DIR/stake.skey" ]; then
  echo -e "${CYAN}Stake keys already exist. Skipping generation.${NC}"
else
  run_in_docker cardano-cli stake-address key-gen \
    --verification-key-file $WORK_DIR/stake.vkey \
    --signing-key-file $WORK_DIR/stake.skey
  echo -e "${GREEN}Generated stake keys.${NC}"
fi

# Generate payment address
if [ -f "$HOST_WORK_DIR/payment.addr" ]; then
  echo -e "${CYAN}Payment address already exists. Skipping generation.${NC}"
else
  run_in_docker cardano-cli address build \
    --payment-verification-key-file $WORK_DIR/payment.vkey \
    --stake-verification-key-file $WORK_DIR/stake.vkey \
    --out-file $WORK_DIR/payment.addr \
    --mainnet
  echo -e "${GREEN}Generated payment address.${NC}"
fi


# Generate stake address
if [ -f "$HOST_WORK_DIR/stake.addr" ]; then
  echo -e "${CYAN}Stake address already exists. Skipping generation.${NC}"
else
  run_in_docker cardano-cli stake-address build \
    --stake-verification-key-file $WORK_DIR/stake.vkey \
    --out-file $WORK_DIR/stake.addr \
    --mainnet
  echo -e "${GREEN}Generated stake address.${NC}"
fi

run_in_docker cardano-cli stake-address registration-certificate \
  --stake-verification-key-file $WORK_DIR/stake.vkey \
  --out-file $WORK_DIR/stake.cert
echo -e "${GREEN}Generated and copied stake address registration certificate.${NC}"

# Download metadata from the provided URL
curl -s $METADATA_URL -o $HOST_WORK_DIR/sp_metadata.json

# Check if the metadata file is downloaded successfully
if [[ ! -f "$HOST_WORK_DIR/sp_metadata.json" ]]; then
  echo -e "${RED}Failed to download metadata file from $METADATA_URL.${NC}"
  exit 1
fi

echo -e "${GREEN}Downloaded stake pool metadata from $METADATA_URL.${NC}"

# Generate metadata hash and print it
metadata_hash=$(run_in_docker cardano-cli stake-pool metadata-hash --pool-metadata-file $WORK_DIR/sp_metadata.json | tr -d '\n\r')
if [[ -z "$metadata_hash" ]]; then
  echo -e "${RED}Failed to generate metadata hash.${NC}"
  exit 1
fi
echo "Metadata hash: $metadata_hash"
echo "$metadata_hash" > $HOST_WORK_DIR/poolMetaDataHashFile.txt
echo -e "${GREEN}Generated new stake pool metadata hash.${NC}"

# Query protocol parameters and get min pool cost and stake pool deposit
# Adjusted to use --mainnet instead of --testnet-magic
run_in_docker cardano-cli query protocol-parameters \
  --mainnet \
  --socket-path $CARDANO_NODE_SOCKET_PATH \
  --out-file $WORK_DIR/params.json

if [ ! -f "$HOST_WORK_DIR/params.json" ]; then
    echo -e "${RED}Failed to generate params.json.${NC}"
    exit 1
fi

export MIN_POOL_COST=$(run_in_docker cat $WORK_DIR/params.json | jq -r .minPoolCost)
echo -e "${CYAN}minPoolCost: ${MIN_POOL_COST}${NC}"

export STAKE_ADDRESS_DEPOSIT=$(run_in_docker cat $WORK_DIR/params.json | jq -r .stakeAddressDeposit)
echo -e "${CYAN}stakeAddressDeposit: ${STAKE_ADDRESS_DEPOSIT}${NC}"

################################################################################
# Overriding the chain deposit values to 2 APEX (for stake) and 5 APEX (for pool).
# This ensures minimal deposit usage: 2 APEX stake deposit, 5 APEX pool deposit.
################################################################################
STAKE_ADDRESS_DEPOSIT=2000000     # 2 APEX in lovelace
# The script does not explicitly reference stakePoolDeposit,
# but the network will enforce 5 APEX (5,000,000 lovelace) for the pool deposit.
# We'll rely on the chain to require that.
################################################################################

# Calculate the required funds
# The script sums pledge + stakeAddressDeposit + minPoolCost + 2 APEX for fees.
REQUIRED_FUNDS_LOVELACE=$((POOL_PLEDGE_LOVELACE + STAKE_ADDRESS_DEPOSIT + 2000000))
REQUIRED_FUNDS_APEX=$(echo "$REQUIRED_FUNDS_LOVELACE / 1000000" | bc)

# Check payment address balance
run_in_docker cardano-cli query utxo \
  --address "$(run_in_docker cat $WORK_DIR/payment.addr)" \
  --mainnet \
  --socket-path $CARDANO_NODE_SOCKET_PATH \
  --out-file $WORK_DIR/utxo.json

echo -e "${GREEN}Queried UTXO and saved to $WORK_DIR/utxo.json${NC}"
docker cp $DOCKER_CONTAINER_NAME:$WORK_DIR/utxo.json $HOST_WORK_DIR/utxo-h.json

# Calculate total balance and verify sufficient funds
TOTAL_BALANCE=$(jq -r '[.[] | .value.lovelace] | add' $HOST_WORK_DIR/utxo-h.json)
TOTAL_BALANCE_APEX=$(echo "$TOTAL_BALANCE / 1000000" | bc)
if (( TOTAL_BALANCE < REQUIRED_FUNDS_LOVELACE )); then
  echo -e "${RED}Insufficient funds in payment address. Required: $REQUIRED_FUNDS_APEX APEX. Found: $TOTAL_BALANCE_APEX${NC}"
  echo -e "${CYAN}Please fund the address $(run_in_docker cat $WORK_DIR/payment.addr) and press Enter to continue...${NC}"
  read -p "$(echo -e ${CYAN}Press Enter to continue after funding the address...${NC})"
  run_in_docker cardano-cli query utxo \
    --address "$(run_in_docker cat $WORK_DIR/payment.addr)" \
    --mainnet \
    --socket-path $CARDANO_NODE_SOCKET_PATH \
    --out-file $WORK_DIR/utxo.json

  docker cp $DOCKER_CONTAINER_NAME:$WORK_DIR/utxo.json $HOST_WORK_DIR/utxo-h.json
  TOTAL_BALANCE=$(jq -r '[.[] | .value.lovelace] | add' $HOST_WORK_DIR/utxo-h.json)
  TOTAL_BALANCE_APEX=$(echo "$TOTAL_BALANCE / 1000000" | bc)
  if (( TOTAL_BALANCE < REQUIRED_FUNDS_LOVELACE )); then
    echo -e "${RED}Still insufficient funds in payment address. Exiting.${NC}"
    exit 1
  fi
fi
echo -e "${GREEN}Sufficient funds: $TOTAL_BALANCE_APEX${NC}"

# Restart the node with new keys
docker compose down

# Wait for the services to stop
while [ "$(docker-compose ps -q | wc -l)" -gt 0 ]; do
    echo "Waiting for services to stop..."
    sleep 1
done

docker compose -f docker-compose-spo.yml up -d

echo "All services are up and running."

echo -e "${CYAN}Waiting for block producing node to sync...${NC}"
sleep 3

# Get tx-ins automatically
TX_INS=$(jq -r 'keys[]' $HOST_WORK_DIR/utxo-h.json | awk '{print "--tx-in " $1}' | paste -sd " " -)
echo -e "${CYAN}Using tx-ins: $TX_INS${NC}"

# Calculate the amount to send for stake address registration
if (( STAKE_ADDRESS_DEPOSIT > 0 )); then
        SEND_AMOUNT_LOVELACE=1000000
fi

leftoverStake=$(( TOTAL_BALANCE - SEND_AMOUNT_LOVELACE - STAKE_ADDRESS_DEPOSIT - 200000 ))

echo "DEBUG INFO:"
echo "  TOTAL_BALANCE: $TOTAL_BALANCE"
echo "  STAKE_ADDRESS_DEPOSIT: $STAKE_ADDRESS_DEPOSIT"
echo "  EXTRA (if any): 1000000"
echo "  FEE: 200000"
echo "  leftover candidate: $leftoverStake"


# Build raw transaction for stake registration
run_in_docker cardano-cli transaction build-raw \
  $TX_INS \
  --tx-out "$(run_in_docker cat $WORK_DIR/payment.addr)+$SEND_AMOUNT_LOVELACE" \
  --tx-out "$(run_in_docker cat $WORK_DIR/payment.addr)+$leftoverStake" \
  --invalid-hereafter $(( CURRENT_SLOT + 10000 )) \
  --fee 200000 \
  --certificate $WORK_DIR/stake.cert \
  --out-file $WORK_DIR/tx.raw

echo -e "${GREEN}Built raw transaction.${NC}"

# Sign the stake registration transaction
run_in_docker cardano-cli transaction sign \
  --tx-body-file $WORK_DIR/tx.raw \
  --signing-key-file $WORK_DIR/payment.skey \
  --signing-key-file $WORK_DIR/stake.skey \
  --mainnet \
  --out-file $WORK_DIR/tx.signed

echo -e "${GREEN}Signed the transaction.${NC}"

# Submit the stake registration transaction and wait for confirmation
run_in_docker cardano-cli transaction submit \
  --tx-file $WORK_DIR/tx.signed \
  --mainnet \
  --socket-path $CARDANO_NODE_SOCKET_PATH

echo -e "${CYAN}Submitted the transaction. Waiting for confirmation...${NC}"
wait_for_confirmation "$(run_in_docker cat $WORK_DIR/payment.addr)"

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
    --mainnet \
    --single-host-pool-relay $RELAY_DNS \
    --pool-relay-port $RELAY_PORT \
    --metadata-url $METADATA_URL \
    --metadata-hash $metadata_hash \
    --out-file $WORK_DIR/pool.cert
echo -e "${GREEN}Generated pool registration certificate.${NC}"

# Generate delegation certificate
run_in_docker cardano-cli stake-address delegation-certificate \
  --stake-verification-key-file $WORK_DIR/stake.vkey \
  --cold-verification-key-file $WORK_DIR/node.vkey \
  --out-file $WORK_DIR/deleg.cert
echo -e "${GREEN}Generated delegation certificate.${NC}"

# Get current slot again for pool registration
CURRENT_SLOT=$(run_in_docker cardano-cli query tip --mainnet --socket-path $CARDANO_NODE_SOCKET_PATH | jq -r '.slot')
echo -e "${CYAN}Current Slot: $CURRENT_SLOT${NC}"

# Check payment address balance again
run_in_docker cardano-cli query utxo \
  --address "$(run_in_docker cat $WORK_DIR/payment.addr)" \
  --mainnet \
  --socket-path $CARDANO_NODE_SOCKET_PATH \
  --out-file $WORK_DIR/utxo.json

echo -e "${GREEN}Queried UTXO and saved to $WORK_DIR/utxo.json${NC}"
docker cp $DOCKER_CONTAINER_NAME:$WORK_DIR/utxo.json $HOST_WORK_DIR/utxo-h.json

# Get tx-ins automatically for the second transaction
TX_INS=$(jq -r 'keys[]' $HOST_WORK_DIR/utxo-h.json | awk '{print "--tx-in " $1}' | paste -sd " " -)
echo -e "${CYAN}Using tx-ins: $TX_INS${NC}"

TOTAL_BALANCE=$(jq -r '[.[] | .value.lovelace] | add' $HOST_WORK_DIR/utxo-h.json)
echo -e "${CYAN}Total Balance: $TOTAL_BALANCE DFM${NC}"

POOL_DEPOSIT=5000000

leftoverPool=$(( TOTAL_BALANCE - POOL_DEPOSIT - POOL_PLEDGE_LOVELACE - 200000 ))

# Build raw transaction for pool registration
run_in_docker cardano-cli transaction build-raw \
  $TX_INS \
  --tx-out "$(run_in_docker cat $WORK_DIR/payment.addr)+$leftoverPool" \
  --invalid-hereafter $(( CURRENT_SLOT + 10000 )) \
  --fee 200000 \
  --certificate-file $WORK_DIR/pool.cert \
  --certificate-file $WORK_DIR/deleg.cert \
  --out-file $WORK_DIR/tx-pledge.raw

if ! run_in_docker test -f "$WORK_DIR/tx-pledge.raw"; then
    echo -e "${RED}Failed to create tx-pledge.raw file.${NC}"
    exit 1
fi
echo -e "${GREEN}Built raw transaction.${NC}"

# Sign the pool registration transaction
run_in_docker cardano-cli transaction sign \
  --tx-body-file $WORK_DIR/tx-pledge.raw \
  --signing-key-file $WORK_DIR/payment.skey \
  --signing-key-file $WORK_DIR/node.skey \
  --signing-key-file $WORK_DIR/stake.skey \
  --mainnet \
  --out-file $WORK_DIR/tx-pledge.signed

if ! run_in_docker test -f "$WORK_DIR/tx-pledge.signed"; then
    echo -e "${RED}Failed to create tx-pledge.signed file.${NC}"
    exit 1
fi
echo -e "${GREEN}Signed the transaction.${NC}"

# Submit the pool registration transaction and wait for confirmation
run_in_docker cardano-cli transaction submit \
  --tx-file $WORK_DIR/tx-pledge.signed \
  --mainnet \
  --socket-path $CARDANO_NODE_SOCKET_PATH

echo -e "${CYAN}Submitted the pool registration transaction. Waiting for confirmation...${NC}"
wait_for_confirmation "$(run_in_docker cat $WORK_DIR/payment.addr)"

# Get stake pool ID if not already retrieved
run_in_docker cardano-cli stake-pool id \
  --cold-verification-key-file $WORK_DIR/node.vkey \
  --output-format hex \
  > $HOST_WORK_DIR/sp_id.txt

echo -e "${GREEN}Retrieved hex stake pool ID: $(cat $HOST_WORK_DIR/sp_id.txt)${NC}"

POOL_ID_HEX=$(run_in_docker cat $WORK_DIR/sp_id.txt)
POOL_ID_BASE64=$(echo -n $POOL_ID_HEX | xxd -r -p | base64)
echo -e "${GREEN}Congratulations, this is your new stake pool registered - $POOL_ID_BASE64${NC}"

# Check stake pool registration
run_in_docker cardano-cli query stake-snapshot \
  --stake-pool-id "$(run_in_docker cat $WORK_DIR/sp_id.txt)" \
  --mainnet \
  --socket-path $CARDANO_NODE_SOCKET_PATH

echo -e "${GREEN}Checked stake pool registration.${NC}"

# Generate topology.json for block producer and relay
echo -e "${CYAN}Generating topology.json files...${NC}"

IP_ADDRESS=$(hostname -I | awk '{print $1}')
PORT=5521

# Block Producer Topology
cat <<EOF > $WORK_DIR/topology-block-producer.json
{
  "localRoots": [],
  "publicRoots": [
    {
      "accessPoints": [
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
    {
      "accessPoints": [
        { "address": "$IP_ADDRESS", "port": $PORT }
      ],
      "advertise": false,
      "valency": 1
    }
  ],
  "publicRoots": [
    {
      "accessPoints": [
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
    {
      "accessPoints": [
        { "address": "prime-pub-testnet-relay.cryptoblocks.pro", "port": 5520 }
      ],
      "advertise": true,
      "valency": 2
    },
    {
      "accessPoints": [
        { "address": "prime-pub-testnet-relay.cryptoblocks.pro", "port": 5521 }
      ],
      "advertise": true,
      "valency": 4
    },
    {
      "accessPoints": [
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
