<script setup>
import {onMounted, provide, reactive, ref, nextTick, watch} from 'vue';
import {Head, usePage, router} from '@inertiajs/vue3';
import RepScoreLayout from "@/Layouts/RepScoreLayout.vue";
import {ethers, getAddress} from 'ethers';
import axios from 'axios';

import {useAppKitProvider, useAppKitAccount} from "@reown/appkit/vue";

const account = useAppKitAccount();


import {ZkWalletRegistration} from "@/utils/ZkWalletRegistration";
import securityService from '@/utils/securityService';
import backgroundImage from '../../../assets/rep-score/afns-bg.webp';

provide('backgroundImage', backgroundImage);

const props = usePage().props;

const form = reactive({
    profile_address: ''
});


// To track steps progress
const steps = reactive([
    {title: "Connect Wallet", description: "Connect to wallet for <br> authentication.", completed: false},
    {
        title: "Deploy Contract",
        description: "Deploy a contract for your<br> identity on the blockchain.",
        completed: false
    },
    {
        title: "Sign Merkle Root",
        description: "Sign the Merkle root (your unique cryptographic identity)<br> using ECDSA signature.",
        completed: false
    },
    {
        title: "Sign Contract Address",
        description: "Sign the address of<br> your deployed identity contract.",
        completed: false
    },
    {
        title: "Register Identity",
        description: "Submit and register your <br> identity on the decentralized network.",
        completed: false
    },
    // {title: "Complete", description: "You have successfully registered your decentralized identity.", completed: false},
]);

const faqs = reactive([
    {
        question: "How do I generate my decentralized identity?",
        answer: "To generate your decentralized identity (DiD) on Apex Fusion, simply connect your wallet, deploy a contract, and register your identity. The process is fully automated and takes less than 30s to complete.",
        expanded: false
    },
    {
        question: "Why a Decentralized Identity?",
        answer: "A Decentralized Identity (DiD) is a self-owned identity that allows you to maintain complete control over your personal data. In Apex Fusion's Reputation System, your DiD allows you to prove your on-chain activities and contributions while keeping your wallet and private data hidden. This enables you to build trust and credibility within the network without compromising your privacy.",
        expanded: false
    },
    {
        question: "How do Zero-Knowledge Proofs ensure my privacy?",
        answer: "Zero-Knowledge Proofs (ZK) allow you to demonstrate ownership of specific actions or credentials without revealing your wallet addresses or personal information. This ensures that while your participation is verified, your identity remains anonymous, providing more privacy and security on the blockchain. Only your operational wallet will be visible for signatures and identity management.",
        expanded: false
    },
    {
        question: "What happens to my identifiable data?",
        answer: "Any identifiable data you connect (such as social media handles or emails) can be hidden from view on Apex Fusion's Reputation System. You can also delete your account at any time, and all personal data linked to your operational wallet and decentralized identity will be removed, ensuring control over your personal information.",
        expanded: false
    }
]);

const loading = ref(false);

let faqToggleTimeout = null;

const toggleFaq = (index) => {
    // Clear any pending toggles
    if (faqToggleTimeout) clearTimeout(faqToggleTimeout);

    faqToggleTimeout = setTimeout(() => {
        faqs.forEach((faq, i) => {
            faq.expanded = i === index ? !faq.expanded : false;
        });
    }, 100);
};
const isConnected = ref(false);
let provider = null;
let signer = null;

onMounted(() => {
    steps[0].completed = true;
});

watch(account, (newValue, oldValue) => {
    if (newValue) {
        steps[0].completed = true;
    } else {
        steps[0].completed = false;
    }
}, {deep: true});

const MAINNET_CONFIG = {
    chainId: '0x236d', // 9069 in hex
    chainName: 'Nexus Mainnet',
    rpcUrls: ['https://rpc.nexus.mainnet.apexfusion.org/'],
    nativeCurrency: { name: 'AP3X', symbol: 'AP3X', decimals: 18 },
    blockExplorerUrls: ['https://explorer.nexus.mainnet.apexfusion.org/']
};

async function ensureMainnet() {
    try {
        const {walletProvider} = useAppKitProvider('eip155');
        const chainId = await walletProvider.request({ method: 'eth_chainId' });
        
        if (chainId !== MAINNET_CONFIG.chainId) {
            try {
                await walletProvider.request({
                    method: 'wallet_switchEthereumChain',
                    params: [{ chainId: MAINNET_CONFIG.chainId }],
                });
            } catch (switchError) {
                if (switchError.code === 4902) {
                    await walletProvider.request({
                        method: 'wallet_addEthereumChain',
                        params: [MAINNET_CONFIG],
                    });
                } else {
                    throw switchError;
                }
            }
        }
    } catch (error) {
        console.error('Error switching to mainnet:', error);
        alert('Please switch to Nexus Mainnet to continue.');
        throw error;
    }
}

async function deployContract() {

    try {
        loading.value = true;
        await nextTick()

        // Ensure user is on mainnet before deploying
        await ensureMainnet();

        const {walletProvider} = useAppKitProvider('eip155');

        const ethersProvider = new ethers.BrowserProvider(walletProvider);
        signer = await ethersProvider.getSigner();

        if (!signer) {
            alert('Wallet is not connected. Please connect Wallet.');
            return;
        }


        if (!isConnected) {
            alert('User not connected');
            return;
        }

        // Ensure Merkle root exists
        if (!props.merkleRootTree || !props.merkleRootTree.root) {
            alert('Merkle root is missing or invalid.');
            return;
        }

        const merkleRoot = props.merkleRootTree.root;
        const rootBigInt = BigInt(merkleRoot);

        const walletAddress = await signer.getAddress();
        const checksumAddress = getAddress(walletAddress);
        const signature = await signer.signMessage(merkleRoot);

        const payload = {
            wallet_address: checksumAddress,
            merkle_root: rootBigInt.toString(),
            signature: signature,
        };

        const response = await axios.post('/api/identity/verify-and-deploy', payload);

        if (response.status === 200) {
            const {contractAddress} = response.data;
            steps[1].completed = true;
            loading.value = false;

            // Continue with signature and registration steps
            await getSignature({
                h0: props.h0,
                psk: props.psk,
                scAddress: contractAddress
            });
        } else {
            steps[1].completed = true;
            console.error('Deployment failed on the backend');
            alert('Deployment failed.');
        }
    } catch (error) {
        console.error('Error deploying contract:', error);
        loading.value = false;
        alert('There was an error deploying the contract.');
    }
}

async function getSignature({h0, psk, scAddress, walletAddress}) {
    try {

        const walAddress = await signer.getAddress();
        const walletAddress = getAddress(walAddress);

        const s0 = await signer.signMessage(h0); // ECDSA signature for h0 (Merkle root)
        steps[2].completed = true;

        const cryptSignature = await signer.signMessage(scAddress); // ECDSA signature for the deployed contract address
        steps[3].completed = true;

        if (s0) {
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

            try {
                loading.value = true;
                await nextTick();

                const response = await axios.post('/api/identity/register-profile', {payload: payload});

                if (response.status !== 200) {
                    throw new Error(`Error while registering the profile. Status code: ${response.status}`);
                }

                steps[4].completed = true;

                loading.value = false;

                const verifyResponse = response.data;

                updatedData.verifyResponse = {
                    [walletAddress]: {
                        ...verifyResponse,
                        index: 0,
                        ssk1: props.ssk1,
                        ssk2: props.ssk2
                    }
                };

                const {leaves} = ZkWalletRegistration.getInitialRoot(walletAddress, props.ssk2);
                updatedData.leaves = leaves;

                const dataEncrypt = securityService.encrypt(cryptSignature, updatedData);

                loading.value = true;
                await nextTick();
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
                        handle: props.auth.user.afns,
                        identity_network: 'mainnet'
                    },
                });

                if (updateResponse.status !== 200) {
                    throw new Error(`Error while updating the user profile. Status code: ${updateResponse.status}`);
                }

                form.profile_address = scAddress;
                //steps[5].completed = true;
                router.visit('/select-role');

            } catch (e) {
                loading.value = false;
                if (e.response) {
                    // The request was made and the server responded with a status code
                    // that falls out of the range of 2xx
                    console.error("API error response:", e.response.data);
                    alert(`API error: ${e.response.data.error} - ${e.response.data.details || ''}`);
                } else if (e.request) {
                    // The request was made but no response was received
                    console.error("API no response:", e.request);
                    alert('API error: No response from server.');
                } else {
                    // Something happened in setting up the request that triggered an Error
                    console.error('API request setup error:', e.message);
                    alert(`API error: ${e.message}`);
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
    <rep-score-layout>
        <Head>
            <title>Reputation Score</title>
        </Head>

        <div class="mx-auto py-6 font-secondary">
            <div class="flex justify-center font-secondary">
                <div class="w-full bg-dark-900 rounded-lg text-white shadow-md">
                    <!-- Main Title -->
                    <div class="flex flex-col md:flex-row md:items-center justify-between mb-4">
                        <h2 class="order-1 md:order-0 text-3xl font-semibold">Generate Your Reputation Identity</h2>
                        <div class="order-0 md:order-1 flex md:justify-center items-center">
                            <svg width="12" height="12" viewBox="0 0 12 12" fill="none"
                                 xmlns="http://www.w3.org/2000/svg">
                                <g clip-path="url(#clip0_709_888)">
                                    <path fill-rule="evenodd" clip-rule="evenodd"
                                          d="M6 12C9.3137 12 12 9.3137 12 6C12 2.68629 9.3137 0 6 0C2.68629 0 0 2.68629 0 6C0 9.3137 2.68629 12 6 12ZM5.25 2V6C5.25 6.4142 5.5858 6.75 6 6.75H9.5V5.25H6.75V2H5.25Z"
                                          fill="#A1B3A0"/>
                                </g>
                                <defs>
                                    <clipPath id="clip0_709_888">
                                        <rect width="12" height="12" fill="white"/>
                                    </clipPath>
                                </defs>
                            </svg>

                            <span class="text-sm text-gray-300 ml-2">~ Less than 30 seconds</span>

                        </div>
                    </div>

                    <!-- Subheading -->
                    <p class=" text-base mb-4">The whole process is fully automated. <br></br>Here's how it works:</p>

                    <!-- Step Progress Bar -->
                    <ul class="flex flex-col justify-center lg:flex-row text-center mb-20 mt-[112px] gap-y-4 lg:gap-y-[unset]">
                        <li v-for="(step, index) in steps" :key="index" class="text-sm">
                            <div class="flex items-center flex-col">
                                <!-- Check if it's the first, last, or an in-between step -->
                                <div :class="[
                                    index === 0 ? 'clip-arrow-first' :
                                    index === steps.length - 1 ? 'clip-arrow-last' :
                                    'clip-arrow-full',
                                    step.completed ? 'bg-white text-black' :
                                    (steps[index - 1] && steps[index - 1].completed ? 'bg-rep_primary text-white' : 'bg-black text-gray-400'),
                                    'w-full lg:w-[210px] xl:w-[250px] h-[64px] flex items-center justify-between p-6'
                                ]"
                                >
                                    <span class="">{{ step.title }}</span>
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="currentColor"
                                            v-tooltip="{content: step.description, html: true, theme: 'my-theme'}"
                                            class="w-6 h-6 cursor-pointer">
                                        xmlns="http://www.w3.org/2000/svg">
                                        <path
                                            d="M11 17H13V11H11V17ZM12 9C12.2833 9 12.5208 8.90417 12.7125 8.7125C12.9042 8.52083 13 8.28333 13 8C13 7.71667 12.9042 7.47917 12.7125 7.2875C12.5208 7.09583 12.2833 7 12 7C11.7167 7 11.4792 7.09583 11.2875 7.2875C11.0958 7.47917 11 7.71667 11 8C11 8.28333 11.0958 8.52083 11.2875 8.7125C11.4792 8.90417 11.7167 9 12 9ZM12 22C10.6167 22 9.31667 21.7375 8.1 21.2125C6.88333 20.6875 5.825 19.975 4.925 19.075C4.025 18.175 3.3125 17.1167 2.7875 15.9C2.2625 14.6833 2 13.3833 2 12C2 10.6167 2.2625 9.31667 2.7875 8.1C3.3125 6.88333 4.025 5.825 4.925 4.925C5.825 4.025 6.88333 3.3125 8.1 2.7875C9.31667 2.2625 10.6167 2 12 2C13.3833 2 14.6833 2.2625 15.9 2.7875C17.1167 3.3125 18.175 4.025 19.075 4.925C19.975 5.825 20.6875 6.88333 21.2125 8.1C21.7375 9.31667 22 10.6167 22 12C22 13.3833 21.7375 14.6833 21.2125 15.9C20.6875 17.1167 19.975 18.175 19.075 19.075C18.175 19.975 17.1167 20.6875 15.9 21.2125C14.6833 21.7375 13.3833 22 12 22ZM12 20C14.2333 20 16.125 19.225 17.675 17.675C19.225 16.125 20 14.2333 20 12C20 9.76667 19.225 7.875 17.675 6.325C16.125 4.775 14.2333 4 12 4C9.76667 4 7.875 4.775 6.325 6.325C4.775 7.875 4 9.76667 4 12C4 14.2333 4.775 16.125 6.325 17.675C7.875 19.225 9.76667 20 12 20Z"
                                        />
                                    </svg>

                                </div>
                            </div>
                        </li>
                    </ul>
                    

                    <!-- Register Button -->
                    <div class="flex justify-center mb-8">
                        <button @click="deployContract"
                                :disabled="loading"
                                class="max-w-xs px-10 py-3 bg-rep_primary text-white text-sm font-mono rounded-lg hover:bg-red-700 transition duration-300"
                                :class="{ 'opacity-80 cursor-not-allowed': loading }">
                            <span v-if="loading" class="loader mr-2"></span>
                            Register My Identity
                        </button>
                    </div>

                    <!-- FAQ Section -->

                    <h2 class="mb-8 ml-2 mt-20 lg:mt-0">Things you need to know</h2>
                    <div class="grid grid-cols-2 gap-4 text-sm mb-10">

                        <div v-for="(faq, index) in faqs" :key="faq.question" class="bg-dark-800  rounded-lg col-span-2 lg:col-span-1">
                            <div class="flex justify-between items-center bg-[#262626] px-4 py-4 cursor-pointer"
                                 @click="toggleFaq(index)">
                                <h3 class="font-medium text-white">{{ faq.question }}</h3>
                                <button class="text-white" @click="toggleFaq(index)">
                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" v-if="!faq.expanded"
                                         xmlns="http://www.w3.org/2000/svg">
                                        <circle cx="12" cy="12" r="12" fill="#A1B3A0"/>
                                        <path
                                            d="M6.81623 12.8162H11.1838V17.1838C11.1838 17.6277 11.5489 18 12 18C12.4511 18 12.8162 17.6277 12.8162 17.1838V12.8162H17.1838C17.6277 12.8162 18 12.4511 18 12C18 11.5489 17.6277 11.1838 17.1838 11.1838H12.8162V6.81623C12.8162 6.37232 12.4511 6 12 6C11.5489 6 11.1838 6.37232 11.1838 6.81623V11.1838H6.81623C6.37232 11.1838 6 11.5489 6 12C6 12.4511 6.37232 12.8162 6.81623 12.8162Z"
                                            fill="#161616"/>
                                    </svg>

                                    <svg width="24" height="24" viewBox="0 0 24 24" fill="none" v-else
                                         xmlns="http://www.w3.org/2000/svg">
                                        <circle cx="12" cy="12" r="12" fill="#A1B3A0"/>
                                        <rect x="6" y="11" width="12" height="2" rx="1" fill="#161616"/>
                                    </svg>


                                </button>
                            </div>
                            <!-- Expandable content -->
                            <transition name="faq-slide">
                                <p v-if="faq.expanded" class="mt-2 p-4 bg-[#262626]">{{ faq.answer }}</p>
                            </transition>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </rep-score-layout>
</template>

<style>
/* tailwind lg: */
@media (width >= 64rem) {
    .clip-arrow-full {
        clip-path: polygon(0% 0%, 87% 0%, 100% 50%, 87% 100%, 0% 100%, 13% 50%);
        border-radius: 3px;
        margin-left: -15px;
    }
    
    .clip-arrow-full span, .clip-arrow-last span {
        margin-left: 20px;
    }
    
    .clip-arrow-first {
        clip-path: polygon(0 0, 87% 0, 100% 50%, 87% 100%, 0 100%);
        border-radius: 3px;
    }
    
    .clip-arrow-last {
        clip-path: polygon(0% 0%, 87% 0%, 87% 100%, 0% 100%, 13% 50%);
        border-radius: 3px;
        margin-left: -15px;
        padding-right: 45px;
    }
}

/* tailwind xl: */
@media (width >= 80rem) {
    .clip-arrow-full {
        margin-left: -20px;
    }
    
    .clip-arrow-full span, .clip-arrow-last span {
        margin-left: 20px;
    }
    
    .clip-arrow-last {
        margin-left: -20px;
        padding-right: 45px;
    }
}

.faq-slide-enter-active,
.faq-slide-leave-active {
    transition: max-height 0.5s ease-in-out, opacity 0.5s ease-in-out;
    overflow: hidden;
}

.faq-slide-enter-from,
.faq-slide-leave-to {
    max-height: 0;
    opacity: 0;
}

.faq-slide-enter-to,
.faq-slide-leave-from {
    max-height: 500px; /* Adjust as needed */
    opacity: 1;
}


.loader {
    border: 2px solid #f3f3f3;
    border-top: 2px solid #f1036e;
    border-radius: 50%;
    width: 12px;
    height: 12px;
    animation: spin 1s linear infinite;
    display: inline-block;
}

@keyframes spin {
    0% {
        transform: rotate(0deg);
    }
    100% {
        transform: rotate(360deg);
    }
}

</style>
