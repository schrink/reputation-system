<script setup>
import {onMounted, provide} from 'vue';
import {Head, usePage} from '@inertiajs/vue3';
import RepScoreLayout from "@/Layouts/RepScoreLayout.vue";
import {ethers} from 'ethers';

import {ZkWalletRegistration} from "@/utils/ZkWalletRegistration";
import securityService from '@/utils/securityService';
import backgroundImage from '../../../assets/rep-score/afns-bg.webp';

provide('backgroundImage', backgroundImage);

const props = usePage().props;  // Assuming h0, ssk1, ssk2, and psk come from here

// Minimal ABI for the factory contract
const factoryContractAbi = [
    {
        "inputs": [
            {"internalType": "uint256", "name": "_initTreeRoot", "type": "uint256"}
        ],
        "name": "deployContract",
        "outputs": [
            {"internalType": "address", "name": "contractAddress", "type": "address"}
        ],
        "stateMutability": "nonpayable",
        "type": "function"
    },
    {
        "anonymous": false,
        "inputs": [
            {"indexed": false, "internalType": "address", "name": "contractAddress", "type": "address"},
            {"indexed": false, "internalType": "bytes32", "name": "salt", "type": "bytes32"}
        ],
        "name": "Deployed",
        "type": "event"
    }
];

let provider = null;
let signer = null;

onMounted(async () => {
    if (window.ethereum) {
        // Connect MetaMask
        provider = new ethers.BrowserProvider(window.ethereum);
        await provider.send('eth_requestAccounts', []);  // Request account access
        signer = await provider.getSigner();  // Get signer
    } else {
        alert("Please install MetaMask");
    }

    // Open modal
    window.dispatchEvent(new CustomEvent('open-modal', {
        detail: {
            hasOverlay: false,
            hasClose: false,
        },
    }));
});

async function deployContract() {
    const factoryContractAddress = '0x5E68CB897Cf4589D072eda456c0FB3Cdfe9C44e9';  // Your factory contract address

    try {
        if (!signer) {
            alert('MetaMask is not connected. Please connect MetaMask.');
            return;
        }

        // Ensure Merkle root exists
        if (!props.merkleRootTree || !props.merkleRootTree.root) {
            alert('Merkle root is missing or invalid.');
            return;
        }

        // Extract the root from the object
        const merkleRoot = props.merkleRootTree.root;
        const rootBigInt = BigInt(merkleRoot);

        // Create the contract instance with the factory contract address, ABI, and signer
        const factoryContract = new ethers.Contract(factoryContractAddress, factoryContractAbi, signer);

        // Call the deployContract function with the Merkle root
        const tx = await factoryContract.deployContract(rootBigInt);

        // Wait for the transaction to be mined
        const receipt = await tx.wait();

        // Decode the logs using ethers.Interface for Deployed event
        const iface = new ethers.Interface(factoryContractAbi);
        const logDescription = receipt.logs.map((log) => {
            try {
                return iface.parseLog(log);
            } catch (e) {
                return null;
            }
        }).find(log => log && log.name === 'Deployed');

        if (logDescription) {
            const deployedContractAddress = logDescription.args.contractAddress;
            console.log('Deployed contract address:', deployedContractAddress);

            // After getting the deployed contract address, proceed with the signature process
            await getSignature({
                h0: props.h0,               // Merkle root (h0) already prepared
                psk: props.psk,             // Poseidon secret key
                scAddress: deployedContractAddress  // Newly deployed contract address
            });
        } else {
            console.log('Deployed event not found in logs');
        }

    } catch (error) {
        console.error('Error deploying contract:', error);
        alert('There was an error deploying the contract.');
    }
}

// Flow to get the signature and register user
async function getSignature({h0, psk, scAddress}) {
    try {
        const walletAddress = await signer.getAddress();

        // Step 1: Sign the Merkle root (h0)
        const s0 = await signer.signMessage(h0);  // Sign h0 (Merkle root)

        // Step 2: Sign the deployed contract address
        const cryptSignature = await signer.signMessage(scAddress);  // Sign the deployed contract address

        if (s0) {

            // Step 3: Prepare the payload for API registration
            const updatedData = {
                ssk1: props.ssk1,
                ssk2: props.ssk2,
                addresses: [walletAddress],
                verifyResponse: {[walletAddress]: {}}
            };

            const payload = {
                wallet_address: walletAddress,
                psk: psk,
                signature: s0,
                signatureType: 'ECDSA',
                profile_address: scAddress
            };

            //TODO: ask about data and handle /api/identity/register

            // Call your backend API to register the profile (/api/identity/register)
            const response = await fetch('/api/register-profile', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify(payload),
            });

            const verifyResponse = await response.json();

            // Step 5: Update verify response
            updatedData.verifyResponse = {
                [walletAddress]: {
                    ...verifyResponse,
                    index: 0,
                    ssk1: props.ssk1,
                    ssk2: props.ssk2
                }
            };

            // Get initial leaves and root from ZkWalletRegistration
            const {leaves} = ZkWalletRegistration.getInitialRoot(walletAddress, props.ssk2);

            // Get the leaves of the Merkle tree (already calculated in ZkWalletRegistration)
            updatedData.leaves = leaves;

            // Encrypt the user's private data (assuming encryption service available)
            const dataEncrypt = securityService.encrypt(cryptSignature, updatedData);

            // Update the user profile by calling (PATCH /api/identity/{wallet_address})
            /**
             *
             {
  "wallet_address": "string",
  "profile_address": "string",
  "alias": "string",
  "handle": "string",
  "role": "EP",
  "email": "string",
  "isAcceptedTerms": true,
  "status": "ONBOARDING_PENDING",
  "data": "string",
  "socialNetwork": [
    {
      "socialNetworkType": "twitter",
      "handle": "string"
    }
  ],
  "clientid": "string"
}
             */
            await fetch('/api/update-user', {
                method: 'POST',
                headers: {
                    'Content-Type': 'application/json',
                },
                body: JSON.stringify({
                    address: walletAddress,
                    payload: {
                        data: dataEncrypt,
                        cryptSignature: cryptSignature,
                        profile_address: scAddress,
                        status: "ONBOARDING_COMPLETED",
                        isAcceptedTerms: true,
                        role: "EP",
                        wallet_address: walletAddress,
                    },
                }),
            });

            alert('Identity registration successful!');
        }
    } catch (error) {
        console.error('Error during identity signature and registration:', error);
        alert('There was an error during identity registration.');
    }
}
</script>

<template>
    <rep-score-layout title="Reputation Score">
        <Head>
            <title>Reputation Score</title>
        </Head>

        <!-- Modal content defined here -->
        <template v-slot:modal-content>
            <h2 class="text-3xl font-secondary">Generate Decentralized Identity</h2>
            <button @click="deployContract" class="mt-8">Generate Identity</button>
        </template>
    </rep-score-layout>
</template>
