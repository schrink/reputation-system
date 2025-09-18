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
    <section class="max-w-7xl mx-auto px-6 lg:px-8">
        <div class="grid grid-cols-12 pt-40 lg:pt-0">
            <div class="col-span-12 md:col-span-6 order-1 flex flex-col justify-center">
                <h1 class="text-6xl font-[700]">
                    Welcome to the AP3X Reward System!
                </h1>
                <p class="text-xl">
                    We introduce Rewards to celebrate the top contributors and achievers in our community.
                </p>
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
                    <p class="mt-4">This first wave will be distributed in AP3X tokens, launched on Cardano (cAP3X).</p>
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
                    💰 Reward distribution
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
            <div class="bg-[#262626] reward-card p-[20px]">
                <div class="pb-[20px]">
                    <h3 class="text-2xl font-semibold">🌟 4,000 Citizen Points</h3>
                    <div class="py-[18px] text-end justify-end text-red-500 text-xs font-semibold font-['Geist_Mono'] uppercase tracking-tight">Threshold Reward</div>
                </div>
                <p class="pb-[20px] justify-end text-neutral-400 text-xs font-semibold font-['Geist_Mono'] uppercase tracking-tight">Everyone who meets criteria</p>
                <ul>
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
            <div class="bg-[#262626] reward-card p-[20px]">
                <div class="pb-[20px]">
                    <h3 class="text-2xl font-semibold">🗓️ Monthly Top Scores*</h3>
                    <div class="py-[18px] text-end justify-end text-red-500 text-xs font-semibold font-['Geist_Mono'] uppercase tracking-tight">each month</div>
                </div>
                <p class="pb-[20px] justify-end text-neutral-400 text-xs font-semibold font-['Geist_Mono'] uppercase tracking-tight">Everyone who meets criteria</p>
                <ul>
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

            <!-- card -->
            <div class="bg-[#262626] reward-card p-[20px]">
                <div class="pb-[20px]">
                    <h3 class="text-2xl font-semibold">🏆 All-Time Highest Scores</h3>
                    <div class="py-[18px] text-end justify-end text-red-500 text-xs font-semibold font-['Geist_Mono'] uppercase tracking-tight">Threshold Reward</div>
                </div>
                <p class="pb-[20px] justify-end text-neutral-400 text-xs font-semibold font-['Geist_Mono'] uppercase tracking-tight">Everyone who meets criteria</p>
                <ul>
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
            <div class="bg-[#262626] reward-card p-[20px]">
                <div class="pb-[20px]">
                    <h3 class="text-2xl font-semibold">🌟 4,000 Citizen Points</h3>
                    <div class="py-[18px] text-end justify-end text-red-500 text-xs font-semibold font-['Geist_Mono'] uppercase tracking-tight">Threshold Reward</div>
                </div>
                <p class="pb-[20px] justify-end text-neutral-400 text-xs font-semibold font-['Geist_Mono'] uppercase tracking-tight">Everyone who meets criteria</p>
                <ul>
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
                        The airdrop distribution will be made in cAP3X, AP3X token launched on Cardano network. Once you receive cAP3X, you can use the Skyline Bridge to convert it into AP3X tokens and back, unlocking full utility across the Apex Fusion ecosystem.
                    </p>
                    <p class="mt-4">
                        <strong>Skyline Bridge</strong> enables seamless bridging between Cardano and Apex Fusion.
                    </p>
                </div>
                <a class="text-sky-600 hover:underline" href="#">👉 Demo video</a>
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
                Your activity in Telegram and the Reputation System now counts toward claiming your cAP3X tokens. 
            </p>
            <p>
                Follow these simple steps to make sure you don't miss out:
            </p>
        </div>
        <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 lg:grid-cols-5 gap-[25px] mt-[64px]">
            
            <!-- step card -->
            <div>
                <span class="text-[#F25041] text-[20px] font-[700]">1</span>
                <div class="bg-[#262626] flex flex-col min-h-[296px] flex flex-col justify-between p-[20px] lg:h-full">
                    <h3 class="min-h-[104px] text-[21px] font-bold pb-[20px] leading-normal">
                        Create a Reputation System Account
                    </h3>
                    <p class="text-[#A1B3A0] text-[12px]">
                        Sign up and complete the available quests. (Skip this step if you already have an account.)
                    </p>
                    <div class="pt-[20px] space-x-2">
                        <a class='text-[#1087C9] text-[12px] hover:underline' href="#">Demo Video</a>
                        <a class='text-[#1087C9] text-[12px] hover:underline' href="#">Guidelines</a>
                    </div>
                </div>
            </div>
            
            <!-- step card -->
            <div>
                <span class="text-[#F25041] text-[20px] font-[700]">2</span>
                <div class="bg-[#262626] flex flex-col min-h-[296px] flex flex-col justify-between p-[20px] lg:h-full">
                    <h3 class="min-h-[104px] text-[21px] font-bold pb-[20px] leading-normal">
                        Set Up a Cardano mainnet wallet using Eternl
                    </h3>
                    <p class="text-[#A1B3A0] text-[12px]">
                        Create an Eternl wallet on the Cardano mainnet and add some ADA to cover small transaction fees.
                    </p>
                    <div class="pt-[20px]">
                        <a class='text-[#1087C9] text-[12px] hover:underline' href="#">Demo Video</a>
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
                        Use the dedicated Reputation System quest to bring your TG points into the system. (Skip this step if you don’t have TG mini app points.)
                    </p>
                    <div class="pt-[20px]">
                        <a class='text-[#1087C9] text-[12px] hover:underline' href="#">How it works</a>
                    </div>
                </div>
            </div>

            <!-- step card -->
            <div>
                <span class="text-[#F25041] text-[20px] font-[700]">4</span>
                <div class="bg-[#262626] flex flex-col min-h-[296px] flex flex-col justify-between p-[20px] lg:h-full">
                    <h3 class="min-h-[104px] text-[21px] font-bold pb-[20px] leading-normal">
                        Connect Your Wallet to Reputation System
                    </h3>
                    <p class="text-[#A1B3A0] text-[12px]">
                        Complete the wallet connection quest to link your Cardano wallet with your Reputation System account. (Skip this step if you already have an account.)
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
                        Claim Your Tokens!
                    </h3>
                    <p class="text-[#A1B3A0] text-[12px]">
                        Once everything is set up, claim your cAP3X rewards via DripDropz. A small ADA fee applies.
                    </p>
                    <div class="pt-[20px]">
                        <a class='text-[#1087C9] text-[12px] hover:underline' href="#">Demo Video</a>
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
            Tokens will be distributed monthly until the Airdrop bucket is emptied. This process will continue for 3 months, after which the rewarding system will be reviewed for performance and fairness.
        </p>
        <div class="text-neutral-400 text-xs font-semibold font-['Geist_Mono'] uppercase tracking-tight text-center mt-[64px]">
            <p>On DripDropz airdrop distribution platform, if your reward amount is less than $100, no login or KYC is required.</p>
            <p>For amounts above $100, DripDropz may ask you to complete login, KYC, or AML verification.</p>
        </div>
    </section>
    
    <!-- section 8 -->
    <section class="max-w-7xl mx-auto px-6 lg:px-8 mt-20 pb-60">
        <div class="border border-dashed border-[#F25041] p-[64px]">            
            <h2 class="text-3xl font-[600] text-center">
                🔗 Where to Follow
            </h2>
            <p class="text-center max-w-[758px] mx-auto mt-[40px] mb-[32px]">
                All official updates, claiming instructions, and announcements will be shared through the Reputation System portal and our official channels.
            </p>

            <div class="flex justify-center items-center">
                <div>socials</div>
            </div>
        </div>
    </section>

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
</style>
