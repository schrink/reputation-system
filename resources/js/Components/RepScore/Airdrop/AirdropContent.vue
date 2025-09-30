<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import airdropApex1 from "../../../../assets/rep-score/airdrop/airdrop-apex-1.webp"
import airdropApex2 from "../../../../assets/rep-score/airdrop/airdrop-2.webp"
import airdrop3 from "../../../../assets/rep-score/airdrop/airdrop-3.webp"
import airdrop4 from "../../../../assets/rep-score/airdrop/airdrop-4.webp"

import { computed, onMounted, onUnmounted, ref } from 'vue';

const props = defineProps({
    backUrl: {
        type: String,
        required: false,
        default: route('rep.dashboard')
    }
});

</script>

<template>
    <!-- section 1 - welcome -->
    <section class="max-w-7xl mx-auto px-6 lg:px-8 pt-[60px]">
        <div class="grid grid-cols-12 pt-40 lg:pt-0">
            <div class="col-span-12 md:col-span-6 order-1 flex flex-col justify-center">
                <h1 class="text-6xl font-[700]">
                    Welcome to the AP3X Airdrop!
                </h1>
                <p class="text-xl mt-[30px]">
                    We introduce the first wave of Apex Fusion Airdrops to celebrate the top contributors and achievers in our community.
                </p>
                <div class="mt-[30px]">
                    <a class="px-4 py-2 inline-block text-white transition-colors border border-transparent appkit-connect-button-styles uppercase inline-block w-full md:w-[unset] text-center"
                        href="https://reputation.apexfusion.org"
                    >
                        Start building your reputation
                    </a>
                </div>
            </div>
            <div class="col-span-12 md:col-span-6 order-2">
                <img :src="airdropApex1" alt="apex fusion airdrop balloon">
            </div>
        </div>
    </section>
    
    <!-- section 2 - beyond excited -->
    <section class="max-w-7xl mx-auto px-6 lg:px-8 mt-[60px]">
        <div class="grid grid-cols-12">
            <div class="col-span-12 md:col-span-6 order-1 md:order-2 flex flex-col justify-center space-y-[32px]">
                <h2 class="text-3xl font-[600]">
                    We're beyond excited to kick off the 
                    <span class="text-[#F25041]">first WAVE</span>
                    of the 
                    <span class="text-[#F25041]">Apex Fusion Airdrop</span>
                </h2>

                <div>
                    <p class="py-[10px] px-[20px] text-center justify-center text-neutral-900 text-sm font-extrabold font-['Geist_Mono'] uppercase tracking-tight bg-[#F25041] inline-block">
                        ⏱️ Starting October 1st
                    </p>
                </div>

                <div>
                    <p>The first wave goes to the Cardano community, a huge thank you for building the technology that makes Apex Fusion possible. This is also our way of honoring the most dedicated early supporters of Apex Fusion.</p>
                    <p class="mt-4">This first wave will be distributed in AP3X tokens available on Cardano (cAP3X).</p>
                </div>


            </div>
            <div class="col-span-12 md:col-span-6 order-2 md:order-1 text-center">
                <img class="inline-block w-[80%]" :src="airdropApex2" alt="apex fusion airdrop balloon">
            </div>
        </div>
    </section>
    
    <!-- section 3 - reward distribution -->
    <section class="max-w-7xl mx-auto px-6 lg:px-8 mt-[80px]">
        <div class="grid grid-cols-12 gap-[20px]">
            <div class="col-span-12 md:col-span-6 flex flex-col justify-center space-y-[32px] lg:pr-20">
                <h2 class="text-3xl font-[600]">
                    💰 Apex Fusion Airdrop distribution
                </h2>
                
                <p>
                    We reward the Top 100 participants each month, with the first wave dedicated to the <span class="text-[#F25041] font-semibold">Citizen</span> category.
                </p>
                
                <div>
                    <p>
                        To qualify, users have multiple ways to meet the eligibility criteria. 
                    </p>
                    <p>
                        You must satisfy at least one of the following:
                    </p>
                </div>
            </div>
            <div class="col-span-12 md:col-span-6 flex justify-center lg:justify-end items-center h-full">
                <img class="max-w-[240px]" :src="airdrop3" alt="apex fusion airdrop balloon">
            </div>
        </div>
    </section>

    <!-- section 4 - cards -->
    <section class="max-w-7xl mx-auto px-6 lg:px-8 mt-[40px]">
        <div class="grid grid-cols-1 md:grid-cols-2 lg:grid-cols-3 xl:grid-cols-4 gap-[40px]">
            
            <!-- card -->
            <div class="bg-[#262626] reward-card py-[20px]">
                <div class="pb-[20px] px-[20px] relative overflow-hidden md:min-h-[136px] flex flex-col justify-between mb-[18px]">
                    <h3 class="text-2xl font-semibold">🌟 4,000 Citizen Points</h3>
                    <div class="pt-[18px] text-end justify-end text-red-500 text-xs font-semibold font-['Geist_Mono'] uppercase tracking-tight relative z-[2]">Threshold Reward</div>
                    <div class="w-full h-44 bg-gradient-to-b from-neutral-800/70 to-red-500/70 rounded-full blur-md absolute top-[50%] left-0 z-1"></div>
                </div>
                
                <p class="px-[20px] pb-[18px] justify-end text-neutral-400 text-xs font-semibold font-['Geist_Mono'] uppercase tracking-tight">Everyone who meets the criteria</p>
                
                <ul class="px-[20px]">
                    <li class="border-b border-[#3B3B3B] last:border-b-0 py-1">
                        <p class="flex justify-between items-center">
                            <span>🏅 Reach 4000 pts</span>
                            <span>
                                <span class="font-semibold">65</span> 
                                <span class="text-[9px]"> cAP3X</span>
                            </span>
                        </p>
                    </li>
                </ul>
            </div>
            
            <!-- card -->
            <div class="bg-[#262626] reward-card py-[20px]">
                <div class="pb-[20px] px-[20px] relative overflow-hidden md:min-h-[136px] flex flex-col justify-between mb-[18px]">
                    <h3 class="text-2xl font-semibold">🗓️ Monthly Top Points*</h3>
                    <div class="pt-[18px] text-end justify-end text-red-500 text-xs font-semibold font-['Geist_Mono'] uppercase tracking-tight relative z-[2]">each month</div>
                    <div class="w-full h-44 bg-gradient-to-b from-neutral-800/70 to-red-500/70 rounded-full blur-md absolute top-[50%] left-0 z-1"></div>
                </div>
                
                <ul class="px-[20px]">
                    <li class="border-b border-[#3B3B3B] last:border-b-0 py-1">
                        <p class="flex justify-between items-center">
                            <span>🏅 1st place</span>
                            <span>
                                <span class="font-semibold">5,000</span> 
                                <span class="text-[9px]"> cAP3X</span>
                            </span>
                        </p>
                    </li>
                    <li class="border-b border-[#3B3B3B] last:border-b-0 py-1">
                        <p class="flex justify-between items-center">
                            <span>🏅 2nd place</span>
                            <span>
                                <span class="font-semibold">3,500</span> 
                                <span class="text-[9px]"> cAP3X</span>
                            </span>
                        </p>
                    </li>
                    <li class="border-b border-[#3B3B3B] last:border-b-0 py-1">
                        <p class="flex justify-between items-center">
                            <span>🏅 3rd place</span>
                            <span>
                                <span class="font-semibold">2,000</span> 
                                <span class="text-[9px]"> cAP3X</span>
                            </span>
                        </p>
                    </li>
                    <li class="border-b border-[#3B3B3B] last:border-b-0 py-1">
                        <p class="flex justify-between items-center">
                            <span>4th-10th places</span>
                            <span>
                                <span class="font-semibold">1,000</span> 
                                <span class="text-[9px]"> cAP3X</span>
                            </span>
                        </p>
                    </li>
                    <li class="border-b border-[#3B3B3B] last:border-b-0 py-1">
                        <p class="flex justify-between items-center">
                            <span>11th-50th places</span>
                            <span>
                                <span class="font-semibold">500</span> 
                                <span class="text-[9px]"> cAP3X</span>
                            </span>
                        </p>
                    </li>
                    <li class="border-b border-[#3B3B3B] last:border-b-0 py-1">
                        <p class="flex justify-between items-center">
                            <span>51th-100th places</span>
                            <span>
                                <span class="font-semibold">250</span> 
                                <span class="text-[9px]"> cAP3X</span>
                            </span>
                        </p>
                    </li>
                </ul>
            </div>

            <!-- card -->
            <div class="bg-[#262626] reward-card py-[20px]">
                <div class="pb-[20px] px-[20px] relative overflow-hidden md:min-h-[136px] flex flex-col justify-between mb-[18px]">
                    <h3 class="text-2xl font-semibold">🏆 All-Time Highest Scores</h3>
                    <div class="pt-[18px] text-end justify-end text-red-500 text-xs font-semibold font-['Geist_Mono'] uppercase tracking-tight relative z-[2]">Each Month</div>
                    <div class="w-full h-44 bg-gradient-to-b from-neutral-800/70 to-red-500/70 rounded-full blur-md absolute top-[50%] left-0 z-1"></div>
                </div>
                
                <ul class="px-[20px]">
                    <li class="border-b border-[#3B3B3B] last:border-b-0 py-1">
                        <p class="flex justify-between items-center">
                            <span>🏅 1st place</span>
                            <span>
                                <span class="font-semibold">5,000</span> 
                                <span class="text-[9px]"> cAP3X</span>
                            </span>
                        </p>
                    </li>
                    <li class="border-b border-[#3B3B3B] last:border-b-0 py-1">
                        <p class="flex justify-between items-center">
                            <span>🏅 2nd place</span>
                            <span>
                                <span class="font-semibold">3,500</span> 
                                <span class="text-[9px]"> cAP3X</span>
                            </span>
                        </p>
                    </li>
                    <li class="border-b border-[#3B3B3B] last:border-b-0 py-1">
                        <p class="flex justify-between items-center">
                            <span>🏅 3rd place</span>
                            <span>
                                <span class="font-semibold">2,000</span> 
                                <span class="text-[9px]"> cAP3X</span>
                            </span>
                        </p>
                    </li>
                    <li class="border-b border-[#3B3B3B] last:border-b-0 py-1">
                        <p class="flex justify-between items-center">
                            <span>4th-10th places</span>
                            <span>
                                <span class="font-semibold">1,000</span> 
                                <span class="text-[9px]"> cAP3X</span>
                            </span>
                        </p>
                    </li>
                    <li class="border-b border-[#3B3B3B] last:border-b-0 py-1">
                        <p class="flex justify-between items-center">
                            <span>11th-50th places</span>
                            <span>
                                <span class="font-semibold">500</span> 
                                <span class="text-[9px]"> cAP3X</span>
                            </span>
                        </p>
                    </li>
                    <li class="border-b border-[#3B3B3B] last:border-b-0 py-1">
                        <p class="flex justify-between items-center">
                            <span>51th-100th places</span>
                            <span>
                                <span class="font-semibold">250</span> 
                                <span class="text-[9px]"> cAP3X</span>
                            </span>
                        </p>
                    </li>
                </ul>
            </div>

            <!-- card -->
            <div class="bg-[#262626] reward-card py-[20px]">
                <div class="pb-[20px] px-[20px] relative overflow-hidden md:min-h-[136px] flex flex-col justify-between mb-[18px]">
                    <h3 class="text-2xl font-semibold">📱 Telegram Mini App</h3>
                    <div class="pt-[18px] text-end justify-end text-sky-600 text-xs font-semibold font-['Geist_Mono'] uppercase tracking-tight relative z-[2]">One-off claim</div>
                    <div class="w-full h-44 bg-gradient-to-b from-neutral-800/70 to-sky-600/70 rounded-full blur-md absolute top-[50%] left-0 z-1"></div>
                </div>
                
                <ul class="px-[20px]">
                    <li class="border-b border-[#3B3B3B] last:border-b-0 py-1">
                        <p class="flex justify-between items-center">
                            <span>🏅 1st place</span>
                            <span>
                                <span class="font-semibold">10,000</span> 
                                <span class="text-[9px]"> cAP3X</span>
                            </span>
                        </p>
                    </li>
                    <li class="border-b border-[#3B3B3B] last:border-b-0 py-1">
                        <p class="flex justify-between items-center">
                            <span>🏅 2nd place</span>
                            <span>
                                <span class="font-semibold">7,000</span> 
                                <span class="text-[9px]"> cAP3X</span>
                            </span>
                        </p>
                    </li>
                    <li class="border-b border-[#3B3B3B] last:border-b-0 py-1">
                        <p class="flex justify-between items-center">
                            <span>🏅 3rd place</span>
                            <span>
                                <span class="font-semibold">4,000</span> 
                                <span class="text-[9px]"> cAP3X</span>
                            </span>
                        </p>
                    </li>
                    <li class="border-b border-[#3B3B3B] last:border-b-0 py-1">
                        <p class="flex justify-between items-center">
                            <span>4th-10th places</span>
                            <span>
                                <span class="font-semibold">2,000</span> 
                                <span class="text-[9px]"> cAP3X</span>
                            </span>
                        </p>
                    </li>
                    <li class="border-b border-[#3B3B3B] last:border-b-0 py-1">
                        <p class="flex justify-between items-center">
                            <span>11th-50th places</span>
                            <span>
                                <span class="font-semibold">1,000</span> 
                                <span class="text-[9px]"> cAP3X</span>
                            </span>
                        </p>
                    </li>
                    <li class="border-b border-[#3B3B3B] last:border-b-0 py-1">
                        <p class="flex justify-between items-center">
                            <span>51th-100th places</span>
                            <span>
                                <span class="font-semibold">500</span> 
                                <span class="text-[9px]"> cAP3X</span>
                            </span>
                        </p>
                    </li>
                </ul>
            </div>

        </div>
    </section>

    <!-- section 5 - what is cAP3X -->
    <section class="max-w-7xl mx-auto px-6 lg:px-8 mt-[80px]">
        <div class="grid grid-cols-12">
            <div class="col-span-12 md:col-span-6 order-1 md:order-2 flex flex-col justify-center space-y-[40px]">
                <h2 class="text-3xl font-[600]">
                    What is <span class="text-sky-600">cAP3X?</span>
                </h2>
                
                <div>
                    <p>
                        The first wave of Apex Fusion Airdrop distribution will be made in cAP3X, AP3X token available on the Cardano network. In order to reach full utility across the Apex Fusion ecosystem, cAP3X can be converted into AP3X tokens available on the Prime network by utilising <a class="text-sky-600 hover:underline" href="https://skylinebridge.tech/landing" target="_blank">Skyline Bridge</a>.
                    </p>
                    <p class="mt-4">
                        <strong><a class="text-sky-600 hover:underline" href="https://skylinebridge.tech/landing" target="_blank">Skyline Bridge</a></strong> enables seamless bridging between Cardano and Apex Fusion.
                    </p>
                    <a class="mt-6 inline-block text-sky-600 hover:underline" href="https://youtu.be/xpKucGAoPxI" target="_blank">
                        👉 Demo video
                    </a>
                </div>
            </div>
            <div class="col-span-12 md:col-span-6 order-2 md:order-1">
                <img :src="airdrop4" alt="apex fusion airdrop balloon">
            </div>
        </div>
    </section>

    <!-- section 6 -->
    <section class="max-w-7xl mx-auto px-6 lg:px-8 mb-8">
        <h2 class="text-3xl font-[600] text-center py-[40px]">
            How to Participate in the cAP3X Airdrop
        </h2>
        <div class="text-center">
            <p>
                Apex Fusion wishes to acknowledge community members and early supporters! This is why Telegram and the Reputation System activities now count toward airdropped cAP3X tokens. 
            </p>
            <p>
                See the Airdrop eligibility Criteria below:
            </p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-[25px] mt-[64px]">
            
            <!-- step card -->
            <div>
                <span class="text-[#F25041] text-[20px] font-[700]">1</span>
                <div class="bg-[#262626] flex flex-col min-h-[296px] flex flex-col justify-between p-[20px] lg:h-full">
                    <h3 class="min-h-[104px] text-[21px] font-bold pb-[20px] leading-normal">
                        Reputation System Account
                    </h3>
                    <p class="text-[#A1B3A0] text-[12px]">
                        To be eligible for the Apex Fusion airdrop, community members must have a Reputation System Account.
                    </p>
                    <div class="pt-[20px] space-x-2">
                        <!-- <a class='text-[#1087C9] text-[12px] hover:underline' href="#">Demo Video</a> -->
                        <a class='text-[#1087C9] text-[12px] hover:underline' href="https://developers.apexfusion.org/documentation/how-to-make-an-account" target="_blank">Guide</a>
                    </div>
                </div>
            </div>
            
            <!-- step card -->
            <div>
                <span class="text-[#F25041] text-[20px] font-[700]">2</span>
                <div class="bg-[#262626] flex flex-col min-h-[296px] flex flex-col justify-between p-[20px] lg:h-full">
                    <h3 class="min-h-[104px] text-[21px] font-bold pb-[20px] leading-normal">
                        Eternl wallet connected to Cardano mainnet
                    </h3>
                    <p class="text-[#A1B3A0] text-[12px]">
                        Community members must have an Eternl wallet connected to the Cardano mainnet. In order to claim the airdrops, members will be required to have a small amount of ADA available to cover transaction fees. 
                    </p>
                    <div class="pt-[20px]">
                        <a class='text-[#1087C9] text-[12px] hover:underline' href="https://developers.apexfusion.org/documentation/how-to-set-up-a-cardano-mainnet-wallet-with-eternl" target="_blank">
                            Guide
                        </a>
                    </div>
                </div>
            </div>

            <!-- step card -->
            <div>
                <span class="text-neutral-400 text-[20px] font-[700]">3</span>
                <div class="bg-[#262626] flex flex-col min-h-[296px] flex flex-col justify-between p-[20px] lg:h-full relative">
                    <div class="text-center justify-center text-neutral-900 text-xs font-extrabold font-['Geist_Mono'] uppercase leading-none tracking-tight w-24 text-center py-2 bg-neutral-400 rounded-sm absolute top-0 left-0">Optional</div>
                    <h3 class="min-h-[104px] text-[21px] font-bold pb-[20px] leading-normal pt-4">
                        Migrate Your Telegram Points
                    </h3>
                    <p class="text-[#A1B3A0] text-[12px]">
                        Use the dedicated Reputation System quest to bring your TG points into the system. (Skip this step if you don't have TG mini app points.)
                    </p>
                    <div class="pt-[20px]">
                        <!-- <a class='text-[#1087C9] text-[12px] hover:underline' href="#">How it works</a> -->
                    </div>
                </div>
            </div>

            <!-- step card -->
            <div>
                <span class="text-[#F25041] text-[20px] font-[700]">4</span>
                <div class="bg-[#262626] flex flex-col min-h-[296px] flex flex-col justify-between p-[20px] lg:h-full">
                    <h3 class="min-h-[104px] text-[21px] font-bold pb-[20px] leading-normal">
                        Connect Your Cardano Wallet to the Reputation System
                    </h3>
                    <p class="text-[#A1B3A0] text-[12px]">
                        Complete the wallet connection quest to link your Cardano wallet with your Reputation System account.
                    </p>

                    <!-- phantom div -->
                    <div class="h-[84px]"></div>
                </div>
            </div>

            <!-- step card -->
            <div>
                <span class="text-[#F25041] text-[20px] font-[700]">5</span>
                <div class="bg-[#262626] flex flex-col min-h-[296px] flex flex-col justify-between p-[20px] lg:h-full">
                    <h3 class="min-h-[104px] text-[21px] font-bold pb-[20px] leading-normal">
                        Claim Your Airdrop Tokens!
                    </h3>
                    <div>
                        <p class="text-[#A1B3A0] text-[12px]">
                            Once everything is set up and eligibility is confirmed, cAP3X Airdrops will be ready for claiming via 
                            <a class="text-sky-600 hover:underline" href="https://dripdropz.io/" target="_blank">
                                DripDropz
                            </a> 
                            platform. 
                        </p>
                        <p class="mt-2 text-[#A1B3A0] text-[12px]">
                            Note: A small ADA fee may be applied when claiming the Apex Fusion Airdrops.
                        </p>
                    </div>
                    <div class="pt-[20px]">
                        <!-- <a class='text-[#1087C9] text-[12px] hover:underline' href="#">Demo Video</a> -->
                    </div>
                </div>
            </div>
        </div>
    </section>

    <!-- section 7 -->
    <section class="max-w-7xl mx-auto px-6 lg:px-8 pt-20 bg-airdrop bg-top bg-contain bg-no-repeat">
        <h2 class="text-3xl font-[600] text-center mt-[100px]">
            🚀️ Distribution Frequency & Requirements
        </h2>
        <div class="text-center">
            <p class="py-[10px] px-[20px] my-[24px] text-center justify-center text-neutral-900 text-sm font-extrabold font-['Geist_Mono'] uppercase tracking-tight bg-[#F25041] inline-block">
                First distribution - November 5th
            </p>
        </div>
        <p class="text-center max-w-[758px] mx-auto">
            Airdrops will be distributed monthly for 3 consecutive months, after which the Airdrop distribution system will be reviewed for performance and fairness.
        </p>
        <div class="text-neutral-400 text-xs font-semibold font-['Geist_Mono'] uppercase tracking-tight text-center mt-[64px]">
            <p>If your Airdropped tokens amount to less than $100, DripDropz may require no login or KYC.</p>
            <p>If the Airdropped tokens amount to more than $100 in value, DripDropz may ask you to complete login, KYC, or AML verification.</p>
        </div>
    </section>
    
    <!-- section 8 -->
    <section class="max-w-7xl mx-auto px-6 lg:px-8 mt-20">
        <div class="border border-dashed border-[#F25041] p-[64px]">            
            <h2 class="text-3xl font-[600] text-center">
                🔗 Where to Follow
            </h2>
            <p class="text-center max-w-[758px] mx-auto mt-[40px] mb-[32px]">
                All official updates, claiming instructions, and announcements will be shared through the Reputation System portal and our official channels.
            </p>

            <div class="flex justify-center items-center gap-2">
                <!-- x -->
                <a href="https://x.com/apexfusion" target="_blank" class="hover:brightness-125 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 32 32" fill="none">
                    <circle cx="16" cy="16" r="15.5" fill="#222222" stroke="url(#paint0_linear_481_1010)"/>
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M13.4931 10.1621H9.22217L14.286 16.8158L9.5461 22.3974H11.7361L15.321 18.1759L18.5042 22.3586H22.7751L17.5642 15.5116L17.5734 15.5234L22.0601 10.2398H19.8701L16.5382 14.1635L13.4931 10.1621ZM11.5796 11.3274H12.9092L20.4177 21.1933H19.0881L11.5796 11.3274Z" fill="white"/>
                    <defs>
                        <linearGradient id="paint0_linear_481_1010" x1="16" y1="0" x2="16" y2="32" gradientUnits="userSpaceOnUse">
                        <stop stop-color="#524D4D"/>
                        <stop offset="1" stop-color="#694344" stop-opacity="0.2"/>
                        </linearGradient>
                    </defs>
                    </svg>
                </a>

                <!-- discord -->
                <a href="https://discord.com/invite/2nSBGyvjpZ" target="_blank" class="hover:brightness-125 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 32 32" fill="none">
                    <circle cx="16" cy="16" r="15.5" fill="#222222" stroke="url(#paint0_linear_481_1013)"/>
                    <path d="M21.554 10.8159C20.5185 10.3314 19.4112 9.9793 18.2537 9.77881C18.1115 10.0358 17.9454 10.3815 17.8309 10.6566C16.6004 10.4715 15.3812 10.4715 14.1732 10.6566C14.0588 10.3815 13.8889 10.0358 13.7455 9.77881C12.5866 9.9793 11.4781 10.3327 10.4426 10.8185C8.35396 13.9747 7.78776 17.0525 8.07086 20.0867C9.45617 21.1212 10.7987 21.7496 12.1186 22.1608C12.4444 21.7123 12.7351 21.2356 12.9855 20.7331C12.5086 20.5519 12.0519 20.3283 11.6203 20.0687C11.7348 19.9839 11.8468 19.8952 11.955 19.8039C14.5872 21.0351 17.4471 21.0351 20.0479 19.8039C20.1574 19.8952 20.2693 19.9839 20.3826 20.0687C19.9497 20.3296 19.4918 20.5532 19.0149 20.7344C19.2653 21.2356 19.5547 21.7136 19.8818 22.1621C21.203 21.7509 22.5467 21.1225 23.932 20.0867C24.2642 16.5693 23.3646 13.5198 21.554 10.8159ZM13.3441 18.2207C12.5539 18.2207 11.9059 17.483 11.9059 16.5848C11.9059 15.6865 12.5401 14.9475 13.3441 14.9475C14.1481 14.9475 14.7961 15.6852 14.7822 16.5848C14.7835 17.483 14.1481 18.2207 13.3441 18.2207ZM18.6588 18.2207C17.8687 18.2207 17.2207 17.483 17.2207 16.5848C17.2207 15.6865 17.8548 14.9475 18.6588 14.9475C19.4628 14.9475 20.1108 15.6852 20.097 16.5848C20.097 17.483 19.4628 18.2207 18.6588 18.2207Z" fill="white"/>
                    <defs>
                        <linearGradient id="paint0_linear_481_1013" x1="16" y1="0" x2="16" y2="32" gradientUnits="userSpaceOnUse">
                        <stop stop-color="#524D4D"/>
                        <stop offset="1" stop-color="#694344" stop-opacity="0.2"/>
                        </linearGradient>
                    </defs>
                    </svg>
                </a>

                <!-- telegram -->
                <a href="https://t.me/apexfusion" target="_blank" class="hover:brightness-125 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 32 32" fill="none">
                    <circle cx="16" cy="16" r="15.5" fill="#222222" stroke="url(#paint0_linear_481_1019)"/>
                    <path fill-rule="evenodd" clip-rule="evenodd" d="M21.0113 10.0783C21.176 10.009 21.3563 9.98506 21.5335 10.0091C21.7106 10.0331 21.878 10.1041 22.0184 10.2148C22.1587 10.3254 22.2669 10.4717 22.3315 10.6384C22.3961 10.805 22.4149 10.9859 22.3859 11.1623L20.8739 20.3336C20.7273 21.2183 19.7566 21.7256 18.9453 21.285C18.2666 20.9163 17.2586 20.3483 16.3519 19.7556C15.8986 19.459 14.5099 18.509 14.6806 17.833C14.8273 17.255 17.1606 15.083 18.4939 13.7916C19.0173 13.2843 18.7786 12.9916 18.1606 13.4583C16.6259 14.617 14.1619 16.379 13.3473 16.875C12.6286 17.3123 12.2539 17.387 11.8059 17.3123C10.9886 17.1763 10.2306 16.9656 9.61193 16.709C8.77593 16.3623 8.81659 15.213 9.61126 14.8783L21.0113 10.0783Z" fill="white"/>
                    <defs>
                        <linearGradient id="paint0_linear_481_1019" x1="16" y1="0" x2="16" y2="32" gradientUnits="userSpaceOnUse">
                        <stop stop-color="#524D4D"/>
                        <stop offset="1" stop-color="#694344" stop-opacity="0.2"/>
                        </linearGradient>
                    </defs>
                    </svg>
                </a>

                <!-- linkedin -->
                <a href="https://www.linkedin.com/company/apexfusioncore" target="_blank" class="hover:brightness-125 transition">
                    <svg xmlns="http://www.w3.org/2000/svg" width="40" height="40" viewBox="0 0 32 32" fill="none">
                    <circle cx="16" cy="16" r="15.5" fill="#222222" stroke="url(#paint0_linear_481_1023)"/>
                    <path d="M20.6667 10C21.0203 10 21.3594 10.1405 21.6095 10.3905C21.8595 10.6406 22 10.9797 22 11.3333V20.6667C22 21.0203 21.8595 21.3594 21.6095 21.6095C21.3594 21.8595 21.0203 22 20.6667 22H11.3333C10.9797 22 10.6406 21.8595 10.3905 21.6095C10.1405 21.3594 10 21.0203 10 20.6667V11.3333C10 10.9797 10.1405 10.6406 10.3905 10.3905C10.6406 10.1405 10.9797 10 11.3333 10H20.6667ZM20.3333 20.3333V16.8C20.3333 16.2236 20.1044 15.6708 19.6968 15.2632C19.2892 14.8556 18.7364 14.6267 18.16 14.6267C17.5933 14.6267 16.9333 14.9733 16.6133 15.4933V14.7533H14.7533V20.3333H16.6133V17.0467C16.6133 16.5333 17.0267 16.1133 17.54 16.1133C17.7875 16.1133 18.0249 16.2117 18.2 16.3867C18.375 16.5617 18.4733 16.7991 18.4733 17.0467V20.3333H20.3333ZM12.5867 13.7067C12.8837 13.7067 13.1686 13.5887 13.3786 13.3786C13.5887 13.1686 13.7067 12.8837 13.7067 12.5867C13.7067 11.9667 13.2067 11.46 12.5867 11.46C12.2879 11.46 12.0013 11.5787 11.79 11.79C11.5787 12.0013 11.46 12.2879 11.46 12.5867C11.46 13.2067 11.9667 13.7067 12.5867 13.7067ZM13.5133 20.3333V14.7533H11.6667V20.3333H13.5133Z" fill="white"/>
                    <defs>
                        <linearGradient id="paint0_linear_481_1023" x1="16" y1="0" x2="16" y2="32" gradientUnits="userSpaceOnUse">
                        <stop stop-color="#524D4D"/>
                        <stop offset="1" stop-color="#694344" stop-opacity="0.2"/>
                        </linearGradient>
                    </defs>
                    </svg>
                </a>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer class="pt-24 pb-12 lg:pb-3">
      <div
        class="max-w-7xl mx-auto flex flex-col lg:flex-row gap-y-6 lg:gap-y-0 justify-between items-center px-4"
      >
        <a
          href="https://reputation.apexfusion.org"
          class="flex-1 text-white hover:text-rep_primary transition-colors"
        >
          <!-- Smaller logo -->
          <svg
            width="24"
            height="24"
            viewBox="0 0 24 24"
            fill="currentColor"
            xmlns="http://www.w3.org/2000/svg"
          >
            <path
              d="M23.9571 11.7284C23.885 11.5147 23.731 11.3384 23.529 11.2382C23.3269 11.138 23.0933 11.1221 22.8796 11.1941L12.8497 14.5751V8.89216L17.8402 7.2269L17.8605 7.21936C17.8771 7.21333 17.8929 7.2073 17.908 7.20052L17.9419 7.1847C17.9556 7.17868 17.9689 7.17188 17.9818 7.16435L18.0195 7.1425L18.0512 7.12142L18.0926 7.09129L18.1175 7.07167C18.1318 7.05962 18.1453 7.04681 18.1589 7.034L18.1725 7.02197L18.1792 7.01365C18.1921 7.00084 18.2041 6.9873 18.2162 6.97373L18.2373 6.94886C18.2471 6.93681 18.2554 6.92402 18.2644 6.91196C18.2734 6.8999 18.2802 6.89007 18.287 6.87877C18.2938 6.86747 18.2998 6.85768 18.3058 6.84713C18.3119 6.83658 18.3217 6.82002 18.3292 6.8057L18.3428 6.77708C18.3495 6.76201 18.3563 6.74691 18.3624 6.73109C18.3684 6.71526 18.3699 6.70926 18.3737 6.69871C18.3774 6.68816 18.3842 6.66932 18.3887 6.655C18.3932 6.64068 18.3955 6.6271 18.3985 6.61354C18.4015 6.59997 18.4045 6.58869 18.4068 6.57663C18.4091 6.56458 18.4121 6.54273 18.4143 6.52615C18.4166 6.50958 18.4143 6.50655 18.4143 6.49676C18.4143 6.48696 18.4143 6.46061 18.4143 6.44252C18.4143 6.42444 18.4143 6.42368 18.4143 6.41464C18.4143 6.40559 18.4143 6.38073 18.4143 6.36416C18.4143 6.34758 18.4143 6.34152 18.4143 6.33097C18.4143 6.32042 18.4143 6.30237 18.4083 6.28881C18.4023 6.27524 18.4038 6.26015 18.4008 6.24583C18.3978 6.23152 18.3955 6.22325 18.3932 6.21195C18.391 6.20064 18.3842 6.17801 18.3789 6.16143C18.3786 6.15792 18.3786 6.15442 18.3789 6.15091L18.3714 6.13281C18.3654 6.11548 18.3593 6.09892 18.3518 6.08159L18.3382 6.05219L18.3156 6.00775L18.2953 5.97383L18.2719 5.9384C18.2636 5.92561 18.2545 5.9133 18.2448 5.90149C18.2379 5.89145 18.2304 5.88189 18.2222 5.87287C18.2116 5.86006 18.1996 5.84725 18.1883 5.83519L18.1732 5.8186L12.6018 0.247166C12.5822 0.228328 12.5611 0.209492 12.54 0.192161C12.5189 0.17483 12.5204 0.177105 12.5106 0.16957C12.5008 0.162035 12.4858 0.150706 12.473 0.142418L12.4368 0.120563L12.4014 0.0994809C12.3893 0.0926993 12.3773 0.0874071 12.3645 0.081379L12.326 0.0640498C12.314 0.0587752 12.3019 0.0550313 12.2899 0.0505102L12.2477 0.0354253L12.2115 0.0263744L12.167 0.0158518C12.1535 0.0158518 12.1399 0.0113057 12.1264 0.00904519C12.1128 0.00678466 12.0985 0.00453738 12.0842 0.00378388C12.0607 0.00102611 12.037 -0.000217564 12.0133 3.10521e-05H11.9885C11.9648 -0.000217564 11.9411 0.00102611 11.9176 0.00378388C11.9033 0.00378388 11.8898 0.00377063 11.8754 0.00904519C11.8611 0.0143197 11.8483 0.0128377 11.8347 0.0158518L11.7903 0.0263744L11.7541 0.0354253L11.7119 0.0505102C11.6999 0.0550313 11.6878 0.0587752 11.6758 0.0640498C11.6637 0.0693244 11.6501 0.075351 11.6373 0.081379C11.6245 0.0874071 11.6125 0.0926993 11.6004 0.0994809L11.565 0.120563L11.5288 0.142418C11.516 0.150706 11.504 0.160528 11.4911 0.16957C11.4783 0.178612 11.4716 0.183872 11.4618 0.192161C11.452 0.200449 11.4196 0.228328 11.4 0.247166C11.3804 0.266757 11.3623 0.287842 11.345 0.30894C11.3276 0.330038 11.3299 0.329314 11.3224 0.33911C11.3148 0.348905 11.3035 0.363203 11.2952 0.376012C11.2869 0.388822 11.2802 0.400142 11.2726 0.412952C11.2651 0.425762 11.2583 0.435554 11.2523 0.44761C11.2463 0.459667 11.2402 0.472476 11.2342 0.485286C11.2282 0.498095 11.2221 0.510152 11.2169 0.522961C11.2116 0.535771 11.2071 0.547827 11.2026 0.560637L11.1882 0.601329C11.1882 0.614139 11.1822 0.626931 11.1784 0.63974C11.1747 0.65255 11.1709 0.667624 11.1686 0.681941C11.1664 0.696258 11.1634 0.711334 11.1619 0.72565C11.1604 0.739967 11.1573 0.751252 11.1558 0.764062C11.1558 0.791188 11.1521 0.81832 11.1521 0.845446V7.6662L0.581161 11.1934C0.475198 11.2287 0.377236 11.2846 0.292876 11.3578C0.208516 11.431 0.139412 11.5201 0.0895161 11.62C0.0396203 11.72 0.00991373 11.8287 0.00208866 11.9402C-0.00573641 12.0516 0.00847358 12.1634 0.0439122 12.2694C0.100229 12.4387 0.20841 12.586 0.353118 12.6904C0.497827 12.7948 0.671722 12.851 0.850162 12.8511C0.939901 12.8514 1.02913 12.8376 1.11464 12.8104L11.1468 9.46255V15.1463L6.19627 16.8146L6.18196 16.8206L6.1262 16.8424L6.10133 16.8545C6.08475 16.862 6.06818 16.8703 6.05236 16.8793L6.02372 16.8967L5.98303 16.9223L5.95063 16.9464L5.91823 16.9728L5.88432 17.0029L5.86624 17.0195L5.85644 17.0308C5.84589 17.0413 5.83685 17.0519 5.82706 17.0632C5.81726 17.0745 5.80822 17.085 5.79918 17.0963L5.77883 17.1242C5.76829 17.1378 5.75849 17.1521 5.74945 17.1657L5.73664 17.1883C5.72684 17.2049 5.71704 17.2214 5.70876 17.2388C5.70529 17.2451 5.70227 17.2516 5.69971 17.2583C5.6906 17.2762 5.68255 17.2946 5.67561 17.3134L5.66731 17.336C5.66128 17.3533 5.65526 17.3714 5.64998 17.3895C5.64471 17.4076 5.64471 17.4106 5.64245 17.4204C5.64019 17.4302 5.63491 17.452 5.6319 17.4678C5.6291 17.481 5.62709 17.4943 5.62587 17.5078C5.62587 17.5213 5.62587 17.5341 5.6206 17.5469C5.61532 17.5598 5.6206 17.5779 5.6206 17.5929C5.6206 17.608 5.6206 17.617 5.6206 17.6291V17.6743C5.6206 17.6871 5.6206 17.6999 5.6206 17.7127C5.6206 17.7255 5.6206 17.7391 5.62663 17.7519C5.63265 17.7647 5.63114 17.7821 5.63416 17.7971C5.63717 17.8122 5.63944 17.819 5.64245 17.8295C5.64546 17.8401 5.65149 17.8642 5.65677 17.8815C5.65643 17.8853 5.65643 17.8891 5.65677 17.8928L5.66581 17.9162C5.67033 17.9275 5.6741 17.9396 5.67937 17.9509C5.68465 17.9622 5.69293 17.9817 5.70047 17.9968C5.708 18.0119 5.70725 18.0119 5.71102 18.0187C5.72307 18.0413 5.73588 18.0631 5.74945 18.0842L5.76 18.0993C5.7717 18.1167 5.78428 18.1336 5.79767 18.1498L5.80897 18.1648C5.82404 18.1829 5.83987 18.2002 5.85644 18.2168L5.86096 18.2221L5.86775 18.2289L5.87227 18.2326L11.3902 23.7514C11.4098 23.7709 11.4309 23.789 11.452 23.8071L11.4821 23.829C11.4939 23.8387 11.5062 23.8477 11.519 23.8561L11.5552 23.8787C11.5673 23.8855 11.5786 23.893 11.5906 23.899C11.6027 23.9051 11.6155 23.9119 11.6283 23.9179L11.666 23.9352L11.7036 23.9487L11.7443 23.9631L11.782 23.9729L11.825 23.9834L11.8694 23.9902L11.9071 23.9955C11.9349 23.9985 11.9628 24 11.9907 24C12.0189 24 12.0471 23.9985 12.0751 23.9955L12.1128 23.9902L12.1572 23.9834L12.2002 23.9729L12.2379 23.9631L12.2786 23.9487L12.3162 23.9352L12.3539 23.9179C12.3667 23.9119 12.3795 23.9058 12.3916 23.899C12.4036 23.8923 12.4149 23.8855 12.427 23.8787L12.4632 23.8561C12.476 23.8477 12.4883 23.8387 12.5001 23.829L12.5302 23.8071C12.5513 23.789 12.5724 23.7709 12.592 23.7514C12.6109 23.7318 12.6297 23.7114 12.647 23.6895C12.6553 23.6798 12.6621 23.67 12.6696 23.6594C12.6772 23.6489 12.6885 23.6353 12.6968 23.6225C12.705 23.6097 12.7118 23.5984 12.7194 23.5863C12.7269 23.5742 12.7337 23.563 12.7397 23.5516C12.7457 23.5403 12.7518 23.526 12.7578 23.5132C12.7638 23.5004 12.7698 23.4884 12.7751 23.4763C12.7804 23.4642 12.7849 23.4507 12.7894 23.4386C12.794 23.4266 12.7992 23.4115 12.8038 23.3972C12.8083 23.3829 12.8098 23.3723 12.8135 23.3595C12.8173 23.3467 12.8211 23.3309 12.8233 23.3166C12.8263 23.3021 12.8286 23.2875 12.8301 23.2729C12.8301 23.2601 12.8346 23.2472 12.8362 23.2344C12.8362 23.2073 12.8362 23.1809 12.8362 23.1538V16.3685L23.4093 12.8044C23.5162 12.7701 23.6153 12.715 23.7008 12.6423C23.7863 12.5696 23.8566 12.4806 23.9075 12.3806C23.9584 12.2805 23.989 12.1714 23.9975 12.0594C24.0061 11.9475 23.9923 11.835 23.9571 11.7284ZM12.8497 2.90177L15.9971 6.0484L12.8497 7.09883V2.90177ZM11.1491 21.099L8.0416 17.9915L11.1491 16.9434V21.099Z"
              fill="currentColor"
            />
          </svg>
        </a>

        <p class="flex-2 text-center font-secondary">
          &copy;{{(new Date().getFullYear())}} Apex Fusion. All Rights Reserved.
        </p>

        <!-- mobile links -->
        <ul class="font-secondary text-[14px] lg:hidden flex flex-col items-center sm:flex-row">
          <li>
            <a
              class="px-4 py-2 inline-block text-white hover:text-[#F25041] transition-colors border border-transparent"
              href="/privacy-policy"
              >Privacy Policy</a
            >
          </li>
          <li>
            <a
              class="px-4 py-2 inline-block text-white hover:text-[#F25041] transition-colors border border-transparent"
              href="/terms-of-service"
              >Terms of Service</a
            >
          </li>
        </ul>

        <div class="flex flex-1 justify-end items-center gap-x-2">
          <a href="https://x.com/apexfusion" target="_blank">
            <svg
              width="32"
              height="32"
              viewBox="0 0 32 32"
              fill="none"
              xmlns="http://www.w3.org/2000/svg"
            >
              <circle
                cx="16"
                cy="16"
                r="15.5"
                fill="#222222"
                stroke="url(#paint0_linear_4644_773)"
              />
              <path
                fill-rule="evenodd"
                clip-rule="evenodd"
                d="M13.4931 10.1621H9.22217L14.286 16.8158L9.5461 22.3974H11.7361L15.321 18.1759L18.5042 22.3586H22.7751L17.5642 15.5116L17.5734 15.5234L22.0601 10.2398H19.8701L16.5382 14.1635L13.4931 10.1621ZM11.5796 11.3274H12.9092L20.4177 21.1933H19.0881L11.5796 11.3274Z"
                fill="white"
              />
              <defs>
                <linearGradient
                  id="paint0_linear_4644_773"
                  x1="16"
                  y1="0"
                  x2="16"
                  y2="32"
                  gradientUnits="userSpaceOnUse"
                >
                  <stop stop-color="#524D4D" />
                  <stop
                    offset="1"
                    stop-color="#694344"
                    stop-opacity="0.2"
                  />
                </linearGradient>
              </defs>
            </svg>
          </a>
          <a href="https://discord.com/invite/2nSBGyvjpZ" target="_blank">
            <svg
              width="32"
              height="32"
              viewBox="0 0 32 32"
              fill="none"
              xmlns="http://www.w3.org/2000/svg"
            >
              <circle
                cx="16"
                cy="16"
                r="15.5"
                fill="#222222"
                stroke="url(#paint0_linear_4644_776)"
              />
              <path
                d="M21.554 10.8159C20.5185 10.3314 19.4112 9.9793 18.2537 9.77881C18.1115 10.0358 17.9454 10.3815 17.8309 10.6566C16.6004 10.4715 15.3812 10.4715 14.1732 10.6566C14.0588 10.3815 13.8889 10.0358 13.7455 9.77881C12.5866 9.9793 11.4781 10.3327 10.4426 10.8185C8.35396 13.9747 7.78776 17.0525 8.07086 20.0867C9.45617 21.1212 10.7987 21.7496 12.1186 22.1608C12.4444 21.7123 12.7351 21.2356 12.9855 20.7331C12.5086 20.5519 12.0519 20.3283 11.6203 20.0687C11.7348 19.9839 11.8468 19.8952 11.955 19.8039C14.5872 21.0351 17.4471 21.0351 20.0479 19.8039C20.1574 19.8952 20.2693 19.9839 20.3826 20.0687C19.9497 20.3296 19.4918 20.5532 19.0149 20.7344C19.2653 21.2356 19.5547 21.7136 19.8818 22.1621C21.203 21.7509 22.5467 21.1225 23.932 20.0867C24.2642 16.5693 23.3646 13.5198 21.554 10.8159ZM13.3441 18.2207C12.5539 18.2207 11.9059 17.483 11.9059 16.5848C11.9059 15.6865 12.5401 14.9475 13.3441 14.9475C14.1481 14.9475 14.7961 15.6852 14.7822 16.5848C14.7835 17.483 14.1481 18.2207 13.3441 18.2207ZM18.6588 18.2207C17.8687 18.2207 17.2207 17.483 17.2207 16.5848C17.2207 15.6865 17.8548 14.9475 18.6588 14.9475C19.4628 14.9475 20.1108 15.6852 20.097 16.5848C20.097 17.483 19.4628 18.2207 18.6588 18.2207Z"
                fill="white"
              />
              <defs>
                <linearGradient
                  id="paint0_linear_4644_776"
                  x1="16"
                  y1="0"
                  x2="16"
                  y2="32"
                  gradientUnits="userSpaceOnUse"
                >
                  <stop stop-color="#524D4D" />
                  <stop
                    offset="1"
                    stop-color="#694344"
                    stop-opacity="0.2"
                  />
                </linearGradient>
              </defs>
            </svg>
          </a>
          <a href="https://t.me/apexfusion" target="_blank">
            <svg
              width="32"
              height="32"
              viewBox="0 0 32 32"
              fill="none"
              xmlns="http://www.w3.org/2000/svg"
            >
              <circle
                cx="16"
                cy="16"
                r="15.5"
                fill="#222222"
                stroke="url(#paint0_linear_4644_782)"
              />
              <path
                fill-rule="evenodd"
                clip-rule="evenodd"
                d="M21.0113 10.0783C21.176 10.009 21.3563 9.98506 21.5335 10.0091C21.7106 10.0331 21.878 10.1041 22.0184 10.2148C22.1587 10.3254 22.2669 10.4717 22.3315 10.6384C22.3961 10.805 22.4149 10.9859 22.3859 11.1623L20.8739 20.3336C20.7273 21.2183 19.7566 21.7256 18.9453 21.285C18.2666 20.9163 17.2586 20.3483 16.3519 19.7556C15.8986 19.459 14.5099 18.509 14.6806 17.833C14.8273 17.255 17.1606 15.083 18.4939 13.7916C19.0173 13.2843 18.7786 12.9916 18.1606 13.4583C16.6259 14.617 14.1619 16.379 13.3473 16.875C12.6286 17.3123 12.2539 17.387 11.8059 17.3123C10.9886 17.1763 10.2306 16.9656 9.61193 16.709C8.77593 16.3623 8.81659 15.213 9.61126 14.8783L21.0113 10.0783Z"
                fill="white"
              />
              <defs>
                <linearGradient
                  id="paint0_linear_4644_782"
                  x1="16"
                  y1="0"
                  x2="16"
                  y2="32"
                  gradientUnits="userSpaceOnUse"
                >
                  <stop stop-color="#524D4D" />
                  <stop
                    offset="1"
                    stop-color="#694344"
                    stop-opacity="0.2"
                  />
                </linearGradient>
              </defs>
            </svg>
          </a>
          <a
            href="https://www.linkedin.com/company/apexfusioncore"
            target="_blank"
          >
            <svg
              width="32"
              height="32"
              viewBox="0 0 32 32"
              fill="none"
              xmlns="http://www.w3.org/2000/svg"
            >
              <circle
                cx="16"
                cy="16"
                r="15.5"
                fill="#222222"
                stroke="url(#paint0_linear_4644_786)"
              />
              <path
                d="M20.6667 10C21.0203 10 21.3594 10.1405 21.6095 10.3905C21.8595 10.6406 22 10.9797 22 11.3333V20.6667C22 21.0203 21.8595 21.3594 21.6095 21.6095C21.3594 21.8595 21.0203 22 20.6667 22H11.3333C10.9797 22 10.6406 21.8595 10.3905 21.6095C10.1405 21.3594 10 21.0203 10 20.6667V11.3333C10 10.9797 10.1405 10.6406 10.3905 10.3905C10.6406 10.1405 10.9797 10 11.3333 10H20.6667ZM20.3333 20.3333V16.8C20.3333 16.2236 20.1044 15.6708 19.6968 15.2632C19.2892 14.8556 18.7364 14.6267 18.16 14.6267C17.5933 14.6267 16.9333 14.9733 16.6133 15.4933V14.7533H14.7533V20.3333H16.6133V17.0467C16.6133 16.5333 17.0267 16.1133 17.54 16.1133C17.7875 16.1133 18.0249 16.2117 18.2 16.3867C18.375 16.5617 18.4733 16.7991 18.4733 17.0467V20.3333H20.3333ZM12.5867 13.7067C12.8837 13.7067 13.1686 13.5887 13.3786 13.3786C13.5887 13.1686 13.7067 12.8837 13.7067 12.5867C13.7067 11.9667 13.2067 11.46 12.5867 11.46C12.2879 11.46 12.0013 11.5787 11.79 11.79C11.5787 12.0013 11.46 12.2879 11.46 12.5867C11.46 13.2067 11.9667 13.7067 12.5867 13.7067ZM13.5133 20.3333V14.7533H11.6667V20.3333H13.5133Z"
                fill="white"
              />
              <defs>
                <linearGradient
                  id="paint0_linear_4644_786"
                  x1="16"
                  y1="0"
                  x2="16"
                  y2="32"
                  gradientUnits="userSpaceOnUse"
                >
                  <stop stop-color="#524D4D" />
                  <stop
                    offset="1"
                    stop-color="#694344"
                    stop-opacity="0.2"
                  />
                </linearGradient>
              </defs>
            </svg>
          </a>
        </div>
      </div>
      <ul
        class="font-secondary text-[14px] hidden lg:flex justify-center mt-6"
      >
        <li>
          <a
            class="px-4 py-2 inline-block text-white hover:text-[#F25041] transition-colors border border-transparent"
            href="/privacy-policy"
            >Privacy Policy</a
          >
        </li>
        <li>
          <a
            class="px-4 py-2 inline-block text-white hover:text-[#F25041] transition-colors border border-transparent"
            href="/terms-of-service"
            >Terms of Service</a
          >
        </li>
      </ul>
    </footer>

</template>

<style scoped>
/* linear gradient top box border */
.back-btn-container {
    position: sticky;
    top: 0;
    z-index: 100;
    max-width: theme('maxWidth.7xl');
    transition: all 0.4s ease;
    margin: 0 auto;
    padding-left: 1.5rem; /* sm:px-6 */
    padding-right: 1.5rem; /* sm:px-6 */
}

@media (min-width: 1024px) {
    .back-btn-container {
        padding-left: 2rem; /* lg:px-8 */
        padding-right: 2rem; /* lg:px-8 */
    }
}

@media (min-width: 1415px) {
    .back-btn-container {
        background-color: unset;
    }
}

.back-btn-container.apply-sticky {
    max-width: 100%;
    width: 100%;
    padding-left: 1rem;
}

.back-btn-container.apply-sticky #back-btn {
    transform: scale(0.9);
    transition: all 0.4s ease;
}

/* bullet point styling for the formula description unordered list */
.styled-list li {
    position: relative;
}

.styled-list li::after {
    content: '';
    position: absolute;
    top: 8px;
    left: -12px;
    width: 6px;
    height: 6px;
    border-radius: 100%;
}

.styled-list li::after {
    background-color: #D9D9D9;
}

/* Coloring bulet points */
.styled-list.colored-list li:nth-child(1)::after {background-color: #F25041;}
.styled-list.colored-list li:nth-child(2)::after {background-color: #D9D9D9;;}
.styled-list.colored-list li:nth-child(3)::after {background-color: #A1B3A0;}
.styled-list.colored-list li:nth-child(4)::after {background-color: #077368;}

/* styling for formule */
.formula {
    border-radius: 4px;
    background-color: #313131;
    display: inline-block;
    padding: 6px 10px;
    font-family: 'Geist Mono', sans-serif;
}

.step {
    color: #F25041;
    font-weight: 500;
}

.appkit-connect-button-styles {
    background: var(--wui-color-accent-100);
    border: 1px solid var(--wui-color-gray-glass-010);
    border-radius: var(--wui-border-radius-m);
    gap: var(--wui-spacing-xs);
    padding: 9px 16px;
    font-size: 15px;
    font-family: Inter, Segoe UI, Roboto, Oxygen, Ubuntu, Cantarell, Fira Sans, Droid Sans, Helvetica Neue, sans-serif;
    box-sizing: border-box;
    font-style: normal;
    -webkit-font-smoothing: antialiased;
    font-weight: 600;
}

@media (max-width: 767px) {
    .appkit-connect-button-styles.mobileFullScreen { 
        width: 100%;
        min-height: 64px;
    }

    .appkit-connect-button-styles.mobileFullScreenWithShadow { 
        width: 100%;
        min-height: 64px;
        box-shadow: 0 16px 64px 0 rgba(0,0,0,1), 0 3px 12px 0 rgba(0,0,0,1);
    }
}
</style>
