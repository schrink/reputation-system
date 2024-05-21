
# Architecture
Apex Fusion Architecture

[TO-DO] marketing, not-so-tech intro material, feel free to add a lot of text here, it can be re-used or moved around later, inspiration in Litepaper and other non-dev materials.

Describe blockchain basics a bit, terms not widely known, like eUTXO and account based, explain what is a wallet, what is a transaction, native token, FT and NFT, smart contract etc. Create links for tutorials from different ecosystems.

Prime

Vector

Nexus (Coming soon!)

eUTXO based

eUTXO based

Account based

---
---
---
work in progress underneath:

# Architecture

## Components 
Apex Fusion seamlessly integrates the extended UTXO and account-based (EVM) models, combining the staking robustness of the Ouroboros Consensus Protocol with the flexibility of EVM-based smart contracts. This integration is facilitated through a 3-chain architecture, harnessing the strengths of each component:

### 1. Prime Network (eUTXO L1):
   - Functions as a decentralized backbone securing the base layer, leveraging the advantages of the UTXO model within a liquid staking consensus framework.

### 2. Vector Network (eUTXO L2):
   - An optimized high-speed sidechain tailored for processing transactions rapidly, especially suited for DeFi swaps and gaming interactions.

### 3. Nexus Network (EVM L2):
   - Provides an EVM-compatible execution environment via L2 scaling technology, enabling seamless integration with Ethereum's tools and ecosystems.

### 4. Reactor Router:
   - Facilitates the bridging of Apex tokens across chains within the ecosystem. While initially supporting the three original chains, it allows for the inclusion of additional chains as the ecosystem expands.

--- 

## Interaction with External Networks:

To ensure smooth interoperability with external networks, Fusion blockchains powered by the Apex token and other supported tokens (e.g., ERC20 tokens) are linked with other networks through designated bridges. These bridges, employing protocols like Axelar, Chainport, or Chainlink’s CCIP, facilitate seamless communication and asset transfers across diverse blockchains.

---

### Apex Token

APEX Characteristics:
- Minted exclusively on the Prime network.
- Inflation rate, minting schedule, and tokenomics governed by Prime validators/stakers and decentralized governance.
- Smallest unit: DFM.
- Due to differences in decimal support (6 decimals for Cardano-based chains and 18 for EVM-based chains), APEX tokens are rounded down when bridged, with rounding differences factored into bridging fees.

---

### Prime Network

Role and Features:
- Serves as the security and decentralization layer for the Fusion network.
- Exclusive issuer of APEX tokens.
- Implements liquid staking consensus mechanism for the multi-chain architecture.
- Maintained by a decentralized network of validators utilizing Ouroboros PoS consensus protocol.
- Transaction fees set relatively high for enhanced security, primarily supporting liquid staking operations.

InFusion Mechanism:
- Utilized for project funding through ISPOs (initial stake pool offerings) on the Prime chain.
- InFusion-generated funding dedicated to ecosystem development projects, alongside primary token generation.

---

### Vector Network

Key Features:
- Performance-optimized e-UTXO chain with low fees and high speed.
- Supports dApps based on the Cardano ecosystem and use-cases requiring rapid transactions (e.g., DeFi settlements, gaming interactions).
- Operates as an L2 chain of the Prime network, with smaller block times to increase throughput.

---

### Nexus Network

Main Characteristics:
- EVM chain enabling integration of EVM-based dApps and services with low transaction fees.
- Utilizes efficient EVM L2 scaling infrastructure, such as Polygon EVM.
- Maintained by a permissioned set of validators.
- The APEX token is represented as a native ETH equivalent token, aligning with the EVM chain's account-based system.

---

### Reactor Router

Bridging Functionality:
- Facilitates quick and seamless transfers of APEX tokens between chains within the ecosystem.
- Designed to bridge APEX tokens minted exclusively on the Prime Chain.
- Implements a unique architecture for bridging L2 chains with the L1 chain, ensuring native APEX token usage across all chains.