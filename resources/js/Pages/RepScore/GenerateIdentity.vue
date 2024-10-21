<script setup>
import {onMounted, provide, reactive} from 'vue';
import {Head, usePage, router} from '@inertiajs/vue3';
import RepScoreLayout from "@/Layouts/RepScoreLayout.vue";
import {ethers} from 'ethers';
import axios from 'axios';

import {ZkWalletRegistration} from "@/utils/ZkWalletRegistration";
import securityService from '@/utils/securityService';
import backgroundImage from '../../../assets/rep-score/afns-bg.webp';

provide('backgroundImage', backgroundImage);

const props = usePage().props;  //  h0, ssk1, ssk2, and psk come from here

const form = reactive({
    profile_address: ''
});

// To track steps progress
const steps = reactive([
    {title: "Connect MetaMask", description: "Connect to MetaMask for wallet authentication.", completed: false},
    {title: "Deploy Contract", description: "Deploy a contract for your identity on the blockchain.", completed: false},
    {
        title: "Sign Merkle Root",
        description: "Sign the Merkle root (your unique cryptographic identity) using EIP-712.",
        completed: false
    },
    {
        title: "Sign Contract Address",
        description: "Sign the address of your deployed identity contract.",
        completed: false
    },
    {
        title: "Register Identity",
        description: "Submit and register your identity on the decentralized network.",
        completed: false
    },
    {title: "Complete", description: "You have successfully registered your decentralized identity.", completed: false},
]);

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
        provider = new ethers.BrowserProvider(window.ethereum);
        await provider.send('eth_requestAccounts', []);  // Request account access
        signer = await provider.getSigner();
        steps[0].completed = true;  // Mark the first step as complete
    } else {
        alert("Please install MetaMask");
    }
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
            steps[1].completed = true;  // Mark the deploy step as complete
            console.log('Deployed contract address:', deployedContractAddress);

            await getSignature({
                h0: props.h0,
                psk: props.psk,
                scAddress: deployedContractAddress
            });
        } else {
            console.log('Deployed event not found in logs');
        }
    } catch (error) {
        console.error('Error deploying contract:', error);
        alert('There was an error deploying the contract.');
    }
}

async function getSignature({ h0, psk, scAddress }) {
    try {
        const walletAddress = await signer.getAddress();

        // Step 1: Sign the Merkle root (h0) using ECDSA
        const s0 = await signer.signMessage(h0);  // ECDSA signature for h0 (Merkle root)
        steps[2].completed = true;  // Mark the sign Merkle root step as complete

        // Step 2: Sign the deployed contract address using ECDSA
        const cryptSignature = await signer.signMessage(scAddress);  // ECDSA signature for the deployed contract address
        steps[3].completed = true;

        if (s0) {
            // Step 3: Prepare the payload for API registration
            const updatedData = {
                ssk1: props.ssk1,
                ssk2: props.ssk2,
                addresses: [walletAddress],
                verifyResponse: { [walletAddress]: {} }
            };

            const payload = {
                wallet_address: walletAddress,
                psk: psk,
                signature: s0,
                signatureType: 'ECDSA',
                profile_address: scAddress
            };

            // Call your backend API to register the profile (/api/identity/register)
            try {
                const response = await axios.post('/api/identity/register-profile', { payload: payload });

                if (response.status !== 200) {
                    throw new Error(`Error while registering the profile. Status code: ${response.status}`);
                }

                steps[4].completed = true;  // Mark the register identity step as complete

                const verifyResponse = response.data;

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
                const { leaves } = ZkWalletRegistration.getInitialRoot(walletAddress, props.ssk2);

                // Get the leaves of the Merkle tree (already calculated in ZkWalletRegistration)
                updatedData.leaves = leaves;

                const dataEncrypt = securityService.encrypt(cryptSignature, updatedData);

                // Update the user profile by calling (PATCH /api/identity/{wallet_address})
                const updateResponse = await axios.post('/api/identity/update-user', {
                    address: walletAddress,
                    payload: {
                        data: dataEncrypt,
                        cryptSignature: cryptSignature,
                        profile_address: scAddress,
                        status: "ONBOARDING_COMPLETED",
                        isAcceptedTerms: true,
                        role: "EP",
                        wallet_address: walletAddress,
                        handle: props.auth.user.afns
                    },
                });

                if (updateResponse.status !== 200) {
                    throw new Error(`Error while updating the user profile. Status code: ${updateResponse.status}`);
                }

                form.profile_address = scAddress;
                steps[5].completed = true;  // Mark the final step complete
                setTimeout(() => {
                    router.post('/generate-identity', form);
                }, 800);

            } catch (apiError) {
                if (apiError.response) {
                    console.error(`API error: ${apiError.response.data.message || 'Unknown error'}`);
                    alert(`API Error: ${apiError.response.data.message || 'Unknown error'}`);
                } else if (apiError.request) {
                    console.error('No response received from the API');
                    alert('No response from the API.');
                } else {
                    console.error('Error during request setup:', apiError.message);
                    alert(`Request Error: ${apiError.message}`);
                }
            }
        }
    } catch (error) {
        console.error('Error during identity signature and registration:', error);
        alert(error.message);
    }
}
</script>


<template>
    <rep-score-layout title="Reputation Score">
        <Head>
            <title>Reputation Score</title>
        </Head>

        <div class="container mx-auto py-6">
            <div class="flex justify-center font-secondary">
                <div class="w-full max-w-3xl bg-dark-900 rounded-lg p-8 text-white shadow-md">
                    <!-- Main Title -->
                    <div class="flex items-center justify-between mb-4">
                        <h2 class="text-2xl font-semibold">Generate Your Reputation Identity</h2>
                    </div>

                    <!-- Introductory Paragraph -->
                    <p class="text-sm mb-4">
                        Your decentralized identity (DiD) is essential for participating in Apex Fusion's Reputation
                        System.
                        With this identity, you can securely prove your on-chain activities without revealing your
                        wallets—even to us.
                        This ensures your privacy while allowing you to build your reputation in the ecosystem. Using
                        Zero-Knowledge Proofs,
                        you can validate your achievements and participation while keeping your personal information and
                        wallet details private.
                        The entire process is <span class="font-bold">fully automated</span> and will take less than a
                        minute to complete.
                    </p>

                    <!-- Steps to register identity -->
                    <div class="steps-container">
                        <h3 class="text-lg font-semibold mb-2">Steps to register your identity:</h3>
                        <ul class="space-y-4">
                            <li v-for="step in steps" :key="step.title" class="flex items-start space-x-3">
                                <input type="checkbox" :checked="step.completed" disabled class="mt-1">
                                <div>
                                    <span class="font-medium text-sm">{{ step.title }}</span>
                                    <p class="text-xs text-gray-400">{{ step.description }}</p>
                                </div>
                            </li>
                        </ul>
                    </div>

                    <div class="flex justify-center mt-8">
                        <button @click="deployContract"
                                class="w-full px-6 py-3 bg-blue-600 text-white text-lg font-semibold rounded-lg hover:bg-blue-700 transition duration-300">
                            Generate My Identity
                        </button>
                    </div>

                    <!-- Explanation Section -->
                    <div class="mt-6">
                        <h3 class="text-xl font-medium mb-3">Why a Decentralized Identity?</h3>
                        <p class="text-sm leading-relaxed mb-4">
                            A Decentralized Identity (DiD) is a self-owned identity that allows you to maintain complete
                            control over your personal data. In Apex Fusion's Reputation System, your DiD allows you to
                            prove your on-chain activities and contributions while keeping your wallet and private data
                            hidden. With this approach, you can build trust, credibility, and influence within the
                            network without compromising your privacy.
                        </p>

                        <h3 class="text-xl font-medium mb-3">Zero-Knowledge Proofs for Privacy</h3>
                        <p class="text-sm leading-relaxed mb-4">
                            Zero-Knowledge Proofs (ZK) enable you to demonstrate ownership of specific actions or
                            credentials without disclosing your wallet addresses. This ensures that while your
                            participation is verified, your identity remains anonymous, giving you more privacy and
                            security on the blockchain.
                        </p>

                        <p class="text-sm leading-relaxed mb-4">
                            Only your <span class="font-bold">Operational Wallet</span> will be visible, so we recommend
                            using a new wallet with no
                            previous activity. This wallet will only be used for signatures and managing your identity.
                            Any other wallets you connect to your identity will not be visible to us or the public.
                        </p>

                        <p class="text-sm leading-relaxed mb-4">
                            Additionally, any identifiable data you connect (such as social media handles, emails, etc.)
                            can be hidden from view. You can also delete your account at any time, and all personal data
                            linked to your operational wallet and DiD will be removed.
                        </p>
                    </div>
                </div>
            </div>
        </div>

    </rep-score-layout>
</template>
