<script setup>
import {Head} from '@inertiajs/vue3';
import RepScoreLayout from "@/Layouts/RepScoreLayout.vue";
import imageUrl from '../../../assets/rep-score/login.webp';


import {ethers} from "ethers";

const connectWallet = async () => {
    try {
        let ethereum;

        if (window.ethereum?.providers) {
            ethereum = window.ethereum.providers.find(provider => provider.isMetaMask);
        } else if (window.ethereum?.isMetaMask) {
            ethereum = window.ethereum;
        }

        if (ethereum) {
            const provider = new ethers.BrowserProvider(ethereum);
            await provider.send('eth_requestAccounts', []);  // Request account access
            const signer = await provider.getSigner();  // Get signer
            const address = await signer.getAddress();  // Get the connected address

            // Generiši poruku za potpisivanje
            const message = "Login request at " + new Date().toISOString();
            const signature = await signer.signMessage(message);  // Sign message

            // Pošalji adresu i potpis serveru
            const response = await axios.post('/login/wallet', {
                wallet_address: address,
                signature: signature,
                message: message,
            });

            if (response.data.success) {
                window.location.href = '/name-service';  // Redirektuj korisnika nakon uspešnog logina
            }
        } else {
            alert('MetaMask is not installed. Please install MetaMask to use this feature.');
        }
    } catch (error) {
        console.error('Failed to connect wallet:', error);
    }
};
</script>

<template>
    <rep-score-layout title="Reputation Score">
        <Head>
            <title>Reputation Score</title>
        </Head>
        <div class="min-h-screen text-white flex items-center justify-center">
            <div class="flex justify-center items-center ">
                <div class="w-1/2 flex justify-center image-container">
                    <img :src="imageUrl" alt="Cyberpunk Scene" class="object-cover"/>
                </div>
                <div class="w-1/2">
                    <div class="">
                        <h1 class="text-6xl text-left font-brand ml-[-4px]">Activity brings credibility</h1>
                        <p class="mt-8 text-white font-secondary">Don't let yours go unnoticed.</p>
                    </div>
                    <div class="mt-8">
                        <button
                            @click="connectWallet"
                            class="px-8 py-4 bg-rep_primary text-white text-lg rounded-lg hover:bg-rep_primary hover:saturate-150 transition"
                        >
                            Connect Nexus Wallet
                        </button>
                    </div>
                    <p class="text-white mt-4">
                        Don't have a Nexus wallet?
                        <a href="#" class="text-rep_primary hover:underline">Create one</a>
                    </p>
                </div>
            </div>
        </div>
    </rep-score-layout>
</template>

<style scoped>
.image-container {
    position: relative;
}

.image-container::after {
    content: "";
    position: absolute;
    top: 0;
    left: 0;
    width: 100%;
    height: 100%;
    background: linear-gradient(to right, transparent, rgba(5, 29, 38, 1) 99%);
}
</style>
