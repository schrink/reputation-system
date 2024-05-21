
Prime Stake Pool Operator (SPO) Technical Guide
=====================================

Introduction
------------

This guide provides comprehensive instructions for setting up, configuring, and maintaining a stake pool on the Prime blockchain network. While the core steps remain consistent with Cardano, ensure you have the correct `genesis.json` file for the Prime network. Let's get started!

## References

This guide re-uses previous guides created by a large and thriving Cardano SPO community and we wish to thank them for their efforts. There are many dependencies referenced in this documentation and we apologize for not listing all of them. If you find an open-source guide or tool used here and not referenced, let us know and we will add it to the list. Please check out original guides if you need more details:

1. [Coin Cashew](https://www.coincashew.com/coins/overview-ada)
2. [Stakepool 24/7 EU](https://cardano-node-installation.stakepool247.eu/)
3. [Cardano Foundation](https://developers.cardano.org/docs/operate-a-stake-pool/)
4. [IOHK](https://docs.cardano.org/about-cardano/learn/pledging-rewards/)

Table of Contents
-----------------

1.  [Setting Up Your Environment](#setting-up-your-environment)
2.  [Starting the Nodes](#starting-the-nodes)
3.  [Accessing Built-in Help](#accessing-built-in-help)
4.  [Generating Keys for the Block-producing Node](#generating-keys-for-the-block-producing-node)
5.  [Setting Up Payment and Stake Keys](#setting-up-payment-and-stake-keys)
6.  [Registering Your Stake Address](#registering-your-stake-address)
7.  [Registering Your Stake Pool](#registering-your-stake-pool)
8.  [Verifying Stake Pool Operation](#verifying-stake-pool-operation)
9.  [Configuring Legacy Network Topology](#configuring-legacy-network-topology)
10.  [Setting Up Dashboards](#setting-up-dashboards)
11.  [Configuring Slot Leader Calculations](#configuring-slot-leader-calculations)
12.  [Securing Your Stake Pool Using a Hardware Wallet](#securing-your-stake-pool-using-a-hardware-wallet)
13.  [Checking Stake Pool Rewards](#checking-stake-pool-rewards)
14.  [Claiming Stake Pool Rewards](#claiming-stake-pool-rewards)
15.  [Delegating to a Stake Pool](#delegating-to-a-stake-pool)
16.  [Issuing a New Operational Certificate](#issuing-a-new-operational-certificate)
17.  [Updating Stake Pool Information](#updating-stake-pool-information)
18.  [Upgrading a Node](#upgrading-a-node)
19.  [Retiring Your Stake Pool](#retiring-your-stake-pool)
20.  [Auditing Your Nodes Configuration](#auditing-your-nodes-configuration)
21.  [KES Key Rotation / Operational Certificate Companion Script](#kes-key-rotation-operational-certificate-companion-script)

Setting Up Your Environment
---------------------------

Ensure you have the required tools and libraries installed, such as GHC, Cabal, Libsodium, and the Cardano CLI. Follow the detailed steps in the Prime documentation or the respective installation guides.

Starting the Nodes
------------------

### Block Producer Node and Relay Node


`sudo systemctl start cardano-node`

Ensure your nodes are running and begin syncing the blockchain.

### Monitoring Node Status with gLiveView

Install and set up gLiveView to monitor your node status.

```
cd $NODE_HOME
sudo apt install bc tcptraceroute -y
curl -s -o gLiveView.sh https://raw.githubusercontent.com/cardano-community/guild-operators/master/scripts/cnode-helper-scripts/gLiveView.sh
curl -s -o env https://raw.githubusercontent.com/cardano-community/guild-operators/master/scripts/cnode-helper-scripts/env
chmod 755 gLiveView.sh
sed -i env -e "s/\#CONFIG=\"\${CNODE_HOME}\/files\/config.json\"/CONFIG=\"\${NODE_HOME}\/config.json\"/g" -e "s/\#SOCKET=\"\${CNODE_HOME}\/sockets\/node0.socket\"/SOCKET=\"\${NODE_HOME}\/db\/socket\"/g"
./gLiveView.sh
```

Generating Keys for the Block-producing Node
--------------------------------------------

### Create KES Key Pair

```
cd $NODE_HOME cardano-cli node key-gen-KES --verification-key-file kes.vkey --signing-key-file kes.skey
```

### Create Cold Keys

On an air-gapped offline machine:

```
mkdir $HOME/cold-keys cd $HOME/cold-keys cardano-cli node key-gen --cold-verification-key-file node.vkey --cold-signing-key-file node.skey --operational-certificate-issue-counter node.counter
```

Setting Up Payment and Stake Keys
---------------------------------

### Create Payment Key Pair

On an air-gapped offline machine:

```
cd $NODE_HOME cardano-cli address key-gen --verification-key-file payment.vkey --signing-key-file payment.skey
```

### Create Stake Address Key Pair

On an air-gapped offline machine:

```
cardano-cli stake-address key-gen --verification-key-file stake.vkey --signing-key-file stake.skey
```

### Build Stake Address

```
cardano-cli stake-address build --stake-verification-key-file stake.vkey --out-file stake.addr --mainnet
```

### Build Payment Address

```
cardano-cli address build --payment-verification-key-file payment.vkey --stake-verification-key-file stake.vkey --out-file payment.addr --mainnet
```

Registering Your Stake Address
------------------------------

### Create Stake Address Registration Certificate

On an air-gapped offline machine:

```
cardano-cli stake-address registration-certificate --stake-verification-key-file stake.vkey --out-file stake.cert
```

### Build and Submit Transaction

Follow similar steps as outlined in "Setting Up Payment and Stake Keys" to build and submit the transaction, ensuring to include the `stake.cert`.

Registering Your Stake Pool
---------------------------

### Step 1: Create Pool Metadata

```
cat > $NODE_HOME/poolMetaData.json << EOF {   "name": "MyPoolName",   "description": "My pool description",   "ticker": "MPN",   "homepage": "https://mypoolwebsite.com" } EOF cardano-cli stake-pool metadata-hash --pool-metadata-file poolMetaData.json > poolMetaDataHash.txt
```

### Step 2: Upload Metadata

Upload `poolMetaData.json` to a web server.

### Step 3: Create Registration Certificate

On the air-gapped computer:

```
cardano-cli stake-pool registration-certificate --cold-verification-key-file node.vkey --vrf-verification-key-file vrf.vkey --pool-pledge 1000000000 --pool-cost 340000000 --pool-margin 0.05 --pool-reward-account-verification-key-file stake.vkey --pool-owner-stake-verification-key-file stake.vkey --mainnet --metadata-url <URL where poolMetaData.json is uploaded> --metadata-hash $(cat poolMetaDataHash.txt) --out-file pool.cert
```

### Step 4: Submit the Registration Certificate

Follow similar steps as outlined in "Setting Up Payment and Stake Keys" to build and submit the transaction, ensuring to include the `pool.cert`.

Verifying Stake Pool Operation
------------------------------

### Step 1: Compute Stake Pool ID

On the air-gapped computer:

```
cardano-cli stake-pool id --cold-verification-key-file node.vkey --output-format hex > stakepoolid.txt
```

### Step 2: Verify Registration

On the block producer node:

```
cardano-cli query stake-snapshot --stake-pool-id $(cat stakepoolid.txt) --mainnet
```

Configuring Legacy Network Topology
-----------------------------------

### Step 1: Create Topology Updater Script

On `relaynode1`:

```
cat > $NODE_HOME/topologyUpdater.sh << EOF #!/bin/bash USERNAME=$(whoami) CNODE_PORT=6000 CNODE_HOSTNAME="CHANGE ME" CNODE_BIN="/usr/local/bin" CNODE_HOME=$NODE_HOME CNODE_LOG_DIR="\${CNODE_HOME}/logs" GENESIS_JSON="\${CNODE_HOME}/genesis.json" NETWORKID=\$(jq -r .networkId \$GENESIS_JSON) CNODE_VALENCY=1 NWMAGIC=\$(jq -r .networkMagic < \$GENESIS_JSON) [[ "\${NETWORKID}" = "Mainnet" ]] && HASH_IDENTIFIER="--mainnet" || HASH_IDENTIFIER="--testnet-magic \${NWMAGIC}" [[ "\${NWMAGIC}" = "764824073" ]] && NETWORK_IDENTIFIER="--mainnet" || NETWORK_IDENTIFIER="--testnet-magic \${NWMAGIC}" export PATH="\${CNODE_BIN}:\${PATH}" export CARDANO_NODE_SOCKET_PATH="\${CNODE_HOME}/db/socket" blockNo=\$(cardano-cli query tip \${NETWORK_IDENTIFIER} | jq -r .block ) if [ "\${CNODE_HOSTNAME}" != "CHANGE ME" ]; then   T_HOSTNAME="&hostname=\${CNODE_HOSTNAME}" else   T_HOSTNAME='' fi if [ ! -d \${CNODE_LOG_DIR} ]; then   mkdir -p \${CNODE_LOG_DIR}; fi curl -s "https://api.clio.one/htopology/v1/?port=\${CNODE_PORT}&blockNo=\${blockNo}&valency=\${CNODE_VALENCY}&magic=\${NWMAGIC}\${T_HOSTNAME}" | tee -a \$CNODE_LOG_DIR/topologyUpdater_lastresult.json EOF chmod +x $NODE_HOME/topologyUpdater.sh
```

### Step 2: Set Up Cron Job

```
crontab -l | { cat; echo "33 * * * * ${NODE_HOME}/topologyUpdater.sh"; } | crontab -
```

Setting Up Dashboards
---------------------

### Step 1: Install Prometheus and Grafana

```
sudo apt-get install -y prometheus prometheus-node-exporter grafana sudo systemctl enable grafana-server.service prometheus.service prometheus-node-exporter.service
```

### Step 2: Configure Prometheus

Edit `/etc/prometheus/prometheus.yml`:

```
global:   scrape_interval: 15s  scrape_configs:   - job_name: 'prometheus'     static_configs:       - targets: ['localhost:9100']         labels:           alias: 'relaynode1'           type: 'prometheus-node-exporter'       - targets: ['<block producer ip address>:9100']         labels:           alias: 'block-producer-node'           type: 'prometheus-node-exporter'       - targets: ['<block producer ip address>:12798']         labels:           alias: 'block-producer-node'           type: 'cardano-node'       - targets: ['localhost:12798']         labels:           alias: 'relaynode1'           type: 'cardano-node'
```

Restart the services:

```
sudo systemctl restart grafana-server.service prometheus.service prometheus-node-exporter.service
```

Configuring Slot Leader Calculations
------------------------------------

### Cardano-CLI Query

```
cardano-cli query leadership-schedule --mainnet --genesis $NODE_HOME/genesis.json --stake-pool-id $(cat $NODE_HOME/stakepoolid.txt) --vrf-signing-key-file $NODE_HOME/vrf.skey --next
```

Securing Your Stake Pool Using a Hardware Wallet
------------------------------------------------

### Step 1: Install cardano-hw-cli

```
cd $NODE_HOME wget https://github.com/vacuumlabs/cardano-hw-cli/releases/download/v1.13.0/cardano-hw-cli_1.13.0-1.deb sudo dpkg --install ./cardano-hw-cli_1.13.0-1.deb
```

### Step 2: Generate Hardware Wallet Keys

```
cardano-hw-cli address key-gen --path 1852H/1815H/0H/2/0 --verification-key-file hw-stake.vkey --hw-signing-file hw-stake.hwsfile
```

### Step 3: Update Stake Pool Registration

Update the registration certificate to include the new hardware wallet keys.

Checking Stake Pool Rewards
---------------------------

```
cardano-cli query stake-address-info --address $(cat stake.addr) --mainnet
```

Claiming Stake Pool Rewards
---------------------------

### Step 1: Find Current Slot

```
currentSlot=$(cardano-cli query tip --mainnet | jq -r '.slot') echo Current Slot: $currentSlot
```

### Step 2: Set Reward Balance

```
rewardBalance=$(cardano-cli query stake-address-info --mainnet --address $(cat stake.addr) | jq -r ".[0].rewardAccountBalance") echo rewardBalance: $rewardBalance
```

### Step 3: Set Destination Address

```
destinationAddress=$(cat payment.addr) echo destinationAddress: $destinationAddress
```

### Step 4: Find Payment Address Balance

```
cardano-cli query utxo --address $(cat payment.addr) --mainnet > fullUtxo.out tail -n +3 fullUtxo.out | sort -k3 -nr > balance.out cat balance.out
```

### Step 5: Build and Submit Transaction

Follow similar steps as outlined in "Setting Up Payment and Stake Keys" to build and submit the transaction.

Delegating to a Stake Pool
--------------------------

### Step 1: Create Stake Address Registration Certificate

```
cardano-cli stake-address registration-certificate --stake-verification-key-file stake.vkey --out-file stake.cert
```

### Step 2: Build and Submit Transaction

Follow similar steps as outlined in "Setting Up Payment and Stake Keys" to build and submit the transaction, ensuring to include the `stake.cert`.

### Step 3: Create Delegation Certificate

```
cardano-cli stake-address delegation-certificate --stake-verification-key-file stake.vkey --stake-pool-id <stake pool ID> --out-file deleg.cert
```

### Step 4: Build and Submit Transaction

Follow similar steps as outlined in "Setting Up Payment and Stake Keys" to build and submit the transaction, ensuring to include the 
```
deleg.cert
```

Issuing a New Operational Certificate
-------------------------------------

### Step 1: Determine Counter Value

```
cardano-cli query kes-period-info --mainnet --op-cert-file node.cert
```

### Step 2: Set Counter Value

On an air-gapped offline machine:

```
cd $HOME/cold-keys cardano-cli node new-counter --cold-verification-key-file $HOME/cold-keys/node.vkey --counter-value $((<NodeCertificateNumber> + 1)) --operational-certificate-issue-counter-file node.counter
```

### Step 3: Generate KES Key Pair

On the block producer node:

```
cardano-cli node key-gen-KES --verification-key-file kes.vkey --signing-key-file kes.skey
```

### Step 4: Calculate Starting KES Period

```
slotNo=$(cardano-cli query tip --mainnet | jq -r '.slot') slotsPerKESPeriod=$(cat $NODE_HOME/shelley-genesis.json | jq -r '.slotsPerKESPeriod') kesPeriod=$((${slotNo} / ${slotsPerKESPeriod})) StartingKESPeriod=${kesPeriod} echo StartingKESPeriod: ${StartingKESPeriod}
```

### Step 5: Issue New Operational Certificate

On an air-gapped offline machine:

```
cardano-cli node issue-op-cert --kes-verification-key-file kes.vkey --cold-signing-key-file $HOME/cold-keys/node.skey --operational-certificate-issue-counter $HOME/cold-keys/node.counter --kes-period ${StartingKESPeriod} --out-file node.cert
```

### Step 6: Restart Node

On the block producer node:

```
sudo systemctl restart cardano-node
```

Updating Stake Pool Information
-------------------------------

### Step 1: Generate Protocol Parameters

```
cardano-cli query protocol-parameters --mainnet --out-file $NODE_HOME/params.json
```

### Step 2: Create Updated Registration Certificate

On an air-gapped offline machine:

```
cardano-cli stake-pool registration-certificate --cold-verification-key-file $HOME/cold-keys/node.vkey --vrf-verification-key-file vrf.vkey --pool-pledge 1000000000 --pool-cost 170000000 --pool-margin 0.20 --pool-reward-account-verification-key-file stake.vkey --pool-owner-stake-verification-key-file stake.vkey --mainnet --single-host-pool-relay <dns based relay> --pool-relay-port 6000 --metadata-url <url where you uploaded poolMetaData.json> --metadata-hash $(cat poolMetaDataHash.txt) --out-file pool.cert
```

### Step 3: Submit the Updated Certificate

Follow similar steps as outlined in "Setting Up Payment and Stake Keys" to build and submit the transaction, ensuring to include the updated `pool.cert`.

Upgrading a Node
----------------

### Step 1: Upgrade CNCLI and Guild LiveView

Follow the detailed instructions in the respective sections to upgrade CNCLI and Guild LiveView.

### Step 2: Set GHC and Cabal Versions

Ensure you have the required versions of GHC and Cabal installed for the latest Cardano node release.

### Step 3: Update Libsodium and secp256k1

Follow the detailed instructions in the respective sections to update Libsodium and secp256k1.

### Step 4: Install New Binaries and Configuration Files

Follow the detailed instructions in the respective sections to install the latest binaries and configuration files.

### Step 5: Restart Node

```
sudo systemctl restart cardano-node
```

Retiring Your Stake Pool
------------------------

### Step 1: Generate Protocol Parameters

```
cardano-cli query protocol-parameters --mainnet --out-file $NODE_HOME/params.json
```

### Step 2: Calculate Current Epoch

```
startTimeGenesis=$(cat $NODE_HOME/shelley-genesis.json | jq -r .systemStart) startTimeSec=$(date --date=${startTimeGenesis} +%s) currentTimeSec=$(date -u +%s) epochLength=$(cat $NODE_HOME/shelley-genesis.json | jq -r .epochLength) epoch=$(( (${currentTimeSec}-${startTimeSec}) / ${epochLength} )) echo current epoch: ${epoch}
```

### Step 3: Find Retirement Epoch

```
poolRetireMaxEpoch=$(cat $NODE_HOME/params.json | jq -r '.poolRetireMaxEpoch') minRetirementEpoch=$(( ${epoch} + 1 )) maxRetirementEpoch=$(( ${epoch} + ${poolRetireMaxEpoch} )) echo earliest epoch for retirement is: ${minRetirementEpoch} echo latest epoch for retirement is: ${maxRetirementEpoch}
```

### Step 4: Create Deregistration Certificate

On an air-gapped offline machine:

```
cardano-cli stake-pool deregistration-certificate --cold-verification-key-file $HOME/cold-keys/node.vkey --epoch <retirementEpoch> --out-file pool.dereg
```

### Step 5: Submit Deregistration Certificate

Follow similar steps as outlined in "Setting Up Payment and Stake Keys" to build and submit the transaction, ensuring to include the `pool.dereg`.

Auditing Your Nodes Configuration
---------------------------------

### Step 1: Download Audit Script

```
cd $HOME/git git clone https://github.com/Kirael12/Cardano-Audit-Coincashew
```

### Step 2: Make Script Executable

```
cd $HOME/git/Cardano-Audit-Coincashew chmod +x audit-coincashew.sh
```

### Step 3: Run the Script

```
sudo -E ./audit-coincashew.sh
```

KES Key Rotation / Operational Certificate Companion Script
-----------------------------------------------------------

### Step 1: Download Companion Script

```
cd $HOME/git git clone https://github.com/Kirael12/Cardano-KES-Rotate-Companion/
```

### Step 2: Make Script Executable


```
cd $HOME/git/Cardano-KES-Rotate-Companion/ chmod +x rotateKES.sh
```

### Step 3: Run the Script

```
sudo -E ./rotateKES.sh
```

* * *

This guide provides detailed instructions for aspiring stake pool operators on the Prime network, leveraging the same codebase and tools as Cardano. Ensure you have the correct configuration files and always follow best practices for security and maintenance. Happy staking!

