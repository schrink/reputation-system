
# Apex Vector Testnet 

## What is Vector?
Vector is a layer 2 blockchain based on Ouroborous consensus protocol. Vector's parameters are tuned in such a way to achieve fast finality and low cost of use at the expense of hardware requirements for node operators. Vector is the eUTXO application layer of Apex Fusion ecosystem. It supports any smart contract written in Plutus or Aiken and it supports the main tools from the Cardano ecosystem, such as Demeter. 

```
Prime Testnet Magic Number: 1177
$ export TESTNET_MAGIC="1177"
```

## Docker Relay

This docker compose file is starting following containers:

* apex-relay (standalone, prerequisite for dbsync and wallet-api)
* postgres (standalone, prerequisite for dbsync and blockfrost)
* dbsync (requires apex-relay and postgres)
* blockfrost (requires postgres and consequently dbsync to keep it up to date)
* wallet-api (requires apex-relay)
* icarus (requires wallet-api)
* ogmios (requires apex-relay)

The docker compose file is envisioned as example of available tooling and will start all of them in sequence. It is safe to start this compose setup alongside of existing testnet compose files in local settings. They will not collide as they are started on different ports and use different docker volumes as long as they are started from separate folders (as they target the same genesis/config/node-ipc subfolders).

Feel free to exclude/modify listed services as per your requirements, following the dependency comments.

For details, please consult the docker compose file but at the time of writing, the followinge versions apply:

| Component  | Version      | Docker registry                      |
|------------|--------------|--------------------------------------|
| apex-relay |        8.7.3 | ghcr.io/intersectmbo/cardano-node    |
| postgres   | 14.10-alpine | postgres                             |
| dbsync     |     13.2.0.1 | ghcr.io/intersectmbo/cardano-db-sync |
| blockfrost |       v1.7.0 | blockfrost/backend-ryo               |
| wallet-api |   2023.12.18 | cardanofoundation/cardano-wallet     |
| icarus     |  v2023-04-14 | piotrstachyra/icarus                 |
| ogmios     |       v6.1.0 | cardanosolutions/ogmios              |

## Prerequisites:

* intel based linux system (this was tested on)
* docker with compose
* network

## Start procedure

Run:

```
docker compose up -d
```

## Apex node relay

This is a relay node connected to a running `vector2-testnet` network. All `cardano-cli` commands apply as usual. For example:

To check the tip (at the moment it is about 10 min to sync, will definitely vary over time):

```
docker exec -it vector2-testnet-tools-v3-apex-relay-1 cardano-cli query tip --testnet-magic $TESTNET_MAGIC --socket-path /ipc/node.socket
```

## DbSync

DbSync is indexer created as ETL tool coprised of three components:

* running node relay (to track blockchain state)
* dbsync etl tool (to react to block events, parse them and store them to postgres database)
* postgres database

Credentials to access the postgres database are in `secrets/dbsync/` folder.

## Blockfrost

Blockfrost is an instant, highly optimized and accessible API as a Service that serves as an alternative access
to the Cardano blockchain and related networks, with extra features.

For blockfrost api consult the [online documentation](https://docs.blockfrost.io/).
To check the blockfrost point a browser to `localhost` port `3000`, for example:

```
http://localhost:3000
http://localhost:3000/epochs/latest
```

## Wallet API and Icarus

Wallet API provides an HTTP Application Programming Interface (API) and command-line interface (CLI) for
working with wallets. It also featuers a lightweight frontend web interface called Icarus.

For wallet-api consult the [online documentation](https://cardano-foundation.github.io/cardano-wallet/api/edge/).
To check the wallet-api point a browser to `localhost` port `8090`, for example:

```
http://localhost:8090/v2/network/information
http://localhost:8090/v2/network/clock
```

To check the icarus wallet-api ui point a browser to `localhost` port `4444` and then click `Connect` button, for example:

```
http://localhost:4444/
http://localhost:4444/network-info
```

## Ogmios API

For ogmios api consult the [online documentation](https://ogmios.dev/api/v5.6/).
To check ogmios http api point a browser to `localhost` port `1337`, for example:

```
http://localhost:1337/
```

## Remove procedure

To remove containers and volumes, images will be left for fast restart:

```
docker compose down
docker volume rm \
  vector2-testnet-tools-v3_db-sync-data \
  vector2-testnet-tools-v3_node-db \
  vector2-testnet-tools-v3_node-ipc \
  vector2-testnet-tools-v3_postgres \
  vector2-testnet-tools-v3_wallet-api-data
```
