import { poseidon1, poseidon2 } from 'poseidon-lite'; // Assuming you're using a library like poseidon-lite for Poseidon hash

const numberOfLeaves = 16;
const EMPTY_LEAF = poseidon1([BigInt(0)]);
const power = 4; // 2^4 = 16 leaves

export class ZkWalletRegistration {
    constructor(walletAddress, signerResponse, ssks, op = 0, indexLeaf = 0, existingLeafData = undefined) {
        this.walletAddress = walletAddress;
        this.signerResponse = signerResponse;
        this.ssk1 = ssks[0];
        this.ssk2 = ssks[1];
        this.op = op;
        this.indexLeaf = indexLeaf;
        this.existingLeafData = existingLeafData;

        this.psk = this.generatePskPoseidonHash(this.ssk1, this.ssk2);
        this.h0 = this.generateH0PoseidonHash(this.walletAddress, this.psk);
        this.wh = poseidon1([BigInt(this.walletAddress)]);
        this.h1 = this.generateH1();
    }

    /**
     * Generate the Poseidon hash for ssk1 and ssk2 (psk).
     */
    generatePskPoseidonHash(ssk1, ssk2) {
        return poseidon2([BigInt(ssk1), BigInt(ssk2)]);
    }

    /**
     * Generate the Poseidon hash for walletAddress and psk (h0).
     */
    generateH0PoseidonHash(walletAddress, psk) {
        const poseidonWalletHash = poseidon1([BigInt(walletAddress)]);
        return poseidon2([poseidonWalletHash, BigInt(psk)]);
    }

    /**
     * Generate the H1 value (either ADD_OR_UPDATE or DELETE operation).
     */
    generateH1() {
        let h1 = BigInt(0);
        if (this.op === 0) {  // ADD_OR_UPDATE operation
            h1 = poseidon2([this.wh, this.ssk2]);
        } else if (this.op === 1) {  // DELETE operation
            h1 = EMPTY_LEAF;
        } else {
            throw Error('Invalid option for op');
        }
        return h1;
    }

    /**
     * Generates the initial Merkle root and leaves based on walletAddress and ssk2.
     */
    static getInitialRoot(walletAddress, ssk2) {
        const leaves = [];
        const leavesRaw = [];

        // Initialize the first leaf with a combination of address and ssk2
        const initialLeafRaw = poseidon2([poseidon1([BigInt(walletAddress)]), BigInt(ssk2)]);
        leavesRaw.push(initialLeafRaw);

        // Initial leaf is combined with index 0
        const initialLeaf = poseidon2([initialLeafRaw, BigInt(0)]);
        leaves.push(initialLeaf);

        // Generate the remaining leaves
        for (let i = 1; i < numberOfLeaves; i++) {
            const emptyLeafRaw = poseidon2([BigInt(0), BigInt(0)]);
            leavesRaw.push(emptyLeafRaw);

            // Each leaf is combined with its index
            const emptyLeaf = poseidon2([emptyLeafRaw, BigInt(i)]);
            leaves.push(emptyLeaf);
        }

        // Simulate Incremental Merkle Tree (IMT)
        const root = ZkWalletRegistration.computeMerkleRoot(leaves);

        return { root: String(root), leaves: leavesRaw.map(el => String(el)) };
    }

    /**
     * Compute the Merkle root from the given leaves.
     */
    static computeMerkleRoot(leaves) {
        while (leaves.length > 1) {
            const newLevel = [];
            for (let i = 0; i < leaves.length; i += 2) {
                if (i + 1 < leaves.length) {
                    newLevel.push(poseidon2([leaves[i], leaves[i + 1]]));
                } else {
                    newLevel.push(leaves[i]);  // Handle odd number of leaves
                }
            }
            leaves = newLevel;
        }
        return leaves[0];
    }

    /**
     * Generate Solidity call data for the proof.
     * (For simplicity, this method is a stub since we are not generating actual proofs here.)
     */
    async getSolidityCallData(oldLeaves) {
        // Placeholder logic to demonstrate handling of old leaves, proving, and returning the result
        const newLeaves = ZkWalletRegistration.computeMerkleRoot(oldLeaves);

        const callData = {
            pi_a: [],  // Replace with actual proof data
            pi_b: [[], []],
            pi_c: [],
            publicSignals: []  // Replace with actual public signals
        };

        return { ...callData, leaves: oldLeaves };
    }
}
