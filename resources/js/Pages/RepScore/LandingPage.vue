<script setup>
import {ref} from "vue"
import {Head} from '@inertiajs/vue3';
import imageUrl from '../../../assets/rep-score/login.webp';
import heroImageUrl from '../../../assets/landingpage/hero-image.png'
import heroMobileImageUrl from '../../../assets/landingpage/hero-mobile.png'
import macbookDemo from '../../../assets/landingpage/macbook.png'

// role images
import citizenImgUrl from '../../../assets/landingpage/roles/citizen.png'
import masonImgUrl from '../../../assets/landingpage/roles/mason.png'
import senatorImgUrl from '../../../assets/landingpage/roles/senator.png'
import sentinelImgUrl from '../../../assets/landingpage/roles/sentinel.png'

// steps (how it works) images
import connectWallet from '../../../assets/landingpage/steps/connectWallet.png'
import engage from '../../../assets/landingpage/steps/engage.png'
import earnReputation from '../../../assets/landingpage/steps/earnReputation.png'


function toggleAnswer(index){ 
    const questions = document.querySelectorAll('.answerBox')
    questions.forEach((questionBox,boxIndex)=>{
        if(boxIndex !== index) {
            questionBox.style.height = '0px'
        } else {
            questionBox.style.height = questionBox.style.height === '0px' ? questionBox.scrollHeight + 'px' : '0px'
        }
    })
}

const faqs = [
    {
        question:'How does reputation decay work?', 
        answer:'answer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes here'
    },
    {
        question:'How does reputation decay work?', 
        answer:'answer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes hereanswer goes here'
    }
]

const roles = [
    {
        title:'Citizen',
        imgUrl:citizenImgUrl,
        backgroundColor:'#F25041',
        description:'Citizen are individuals who hold or stake AP3X token and actively engage with the Apex Fusion network and its decentralized applications.',
        attributes:['Delegators','Community Members','Artists','Make Transactions','Traders','Using dApps, DeFi','OnChain Activities'],
        commingSoon:false
    },
    {
        title:'Sentinel',
        imgUrl:sentinelImgUrl,
        backgroundColor:'#F5841F',
        description:'Become a technical contributor for Apex Fusion providing technical contributions to drive innovation and advancement.',
        attributes:['Validators','Network developers','SPO','Tooling providers','OnChain Activities'],
        commingSoon:false
    },
    {
        title:'Mason',
        imgUrl:masonImgUrl,
        backgroundColor:'#077368',
        description:'Empower change as an Apex Fusion Ambassador! Share your impactful content through our dashboard and elevate your influence today.',
        attributes:['Ecosystem Partners','Developers','Companies','Entrepeneurs'],
        commingSoon:false
    },
    {
        title:'Senator',
        imgUrl:senatorImgUrl,
        backgroundColor:'#1087C9',
        description:'Citizen are individuals who hold or stake AP3X token and actively engage with the Apex Fusion network and its decentralized applications.',
        attributes:['Participate in decisions','Vote','Governance'],
        commingSoon:true
    }
]

const howItWorks = [
    { title:'Choose Your Role', description:'Choose between Citizen, Sentinel, Mason or Senator',imgUrl: connectWallet},
    { title:'Engage', description:'Participate in activities that build your reputation.',imgUrl: connectWallet},
    { title:'Earn Reputation', description:'Track your progress and access rewards.',imgUrl: connectWallet},
    { title:'Unlock Rewards', description:'Enjoy benefits tied to your reputation status.',imgUrl: connectWallet}
]

</script>

<template>
    <Head>
        <title>Reputation Score</title>
    </Head>
    <div class="bg-[#161616]">

        <!-- hero -->
        <section class='bg-landing bg-cover bg-center relative'>
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 text-white">
                <div class="flex items-center min-h-screen">
                    <div class="md:w-1/2">
                        <div class='relative z-10'>
                            <h1 class="text-6xl text-left mb-[40px] mt-[120px] md:mt-0 px-4 md:px-0">
                                Activity brings credibility
                            </h1>
                            <p class="mt-8 text-white font-secondary md:max-w-[450px] text-2xl mb-[56px] px-4 md:px-0">
                                Enhance your blockchain experience with a dynamic, privacy-focused reputation system.
                            </p>

                            <img class='block md:hidden' :src="heroMobileImageUrl" alt="">

                            <div class='md:block flex justify-center translate-y-[-140%] px-4 md:px-0'>
                                <button class="px-8 py-4 bg-rep_primary text-white text-lg rounded-lg hover:bg-rep_primary hover:saturate-150 transition uppercase"
                                >
                                    Start Building Your Reputation
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
                <div class="absolute w-full h-full inset-0 overflow-hidden">
                    <img :src="heroImageUrl" alt="Cyberpunk Scene" class="object-contain relative w-full h-full pt-[80px] md:right-[-160px] bottom-0 hidden md:block"/>
                </div>
            </div>
        </section>
        
        <!-- section 2 -->
        <section class='bg-lines bg-cover bg-center pt-[100px]'>
            <div class="sm:px-6 lg:px-8 text-white">
                <div class="min-h-screen flex flex-col lg:flex-row lg:items-center">
                    <div class="lg:w-1/2 lg:order-1 order-2 lg:mt-0 mt-[60px]">
                        <img class="lg:float-right lg:max-w-[900px] mr-[0px] px-4 md:px-0" :src="macbookDemo" alt="Apex Fusion Repusation System Demo">
                    </div>
                    <div class="lg:w-1/2 lg:order-2 order-1">
                        <div class='lg:max-w-[454px] md:ml-[30px]'>
                            <h3 class="text-4xl text-left px-4 md:px-0">
                                Maximize Your Potential with the Reputation Score
                            </h3>
                            <p class="mt-8 text-white font-secondary mt-[32px] px-4 md:px-0">
                                The Reputation Score measures your contributions and influence within the Apex Fusion community. By participating in quests and engaging with others, you can build a profile that showcases your expertise and commitment, highlighting your achievements and value to the community.
                            </p>
                            <div class='px-4 md:px-0'>
                                <ul class="list-disc pl-5 mt-[40px]">
                                    <li>Build trust across platforms</li>
                                    <li>Unlock exclusive benefits</li>
                                    <li>Protect your privacy</li>
                                </ul>
                            </div>
                            <div class='text-center lg:text-left px-4 md:px-0'>
                                <button class="px-8 py-4 mt-[40px] bg-rep_primary text-white text-lg rounded-lg hover:bg-rep_primary hover:saturate-150 transition uppercase"
                                >
                                    Start Building Your Reputation
                                </button>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        
        <!-- section 3 -->
        <section>
            <div class="max-w-7xl mx-auto sm:px-6 lg:px-8 text-white pt-[100px] pb-[110px] min-h-screen">
                <h3 class="text-4xl text-center">How it works?</h3>
                <div class="grid grid-cols-12 gap-[24px]">
                    <!-- element 1 -->
                    <div class="col-span-12 md:col-span-6 lg:col-span-3 mt-[136px]">
                        <h4 class="relative">
                            <span class="text-2xl font-bold">Choose Your Role</span>
                            <span class="step-number absolute bottom-[-20px] font-secondary leading-none left-[-50px] text-[120px] text-semibold leading-[100px]">01</span>
                        </h4>
                        <p class='min-h-[50px]'>Choose between Citizen, Sentinel, Mason or Senator.</p>
                        <div class='mt-[40px] flex justify-end'>
                            <svg xmlns="http://www.w3.org/2000/svg" width="132" height="21" viewBox="0 0 132 21" fill="none">
                                <path d="M0 10.357L131.001 10.357" stroke="white" stroke-opacity="0.1" stroke-width="0.863095"/>
                                <path d="M114.714 10.3572L99.1782 1.38761L99.1782 19.3267L114.714 10.3572Z" fill="white" fill-opacity="0.1"/>
                                <path d="M131.117 10.3572L115.581 1.38761L115.581 19.3267L131.117 10.3572Z" fill="white" fill-opacity="0.6"/>
                            </svg>
                        </div>
                        <div class='mt-[64px] rounded-md bg-[#262626] bg-opacity-70 w-full px-6 py-7'>
                            <img class='w-full h-[238px] object-contain' :src="connectWallet" alt="Apex Res System Wallet Connect">
                        </div>
                    </div>
                    <!-- element 2 -->
                    <div class="col-span-12 md:col-span-6 lg:col-span-3 mt-[136px]">
                        <h4 class="relative">
                            <span class="text-2xl font-bold">Engage</span>
                            <span class="step-number absolute bottom-[-20px] font-secondary leading-none left-[-50px] text-[120px] text-semibold leading-[100px]">02</span>
                        </h4>
                        <p class='min-h-[50px]'>Participate in activities that build your reputation.</p>
                        <div class='mt-[40px] flex justify-end'>
                            <svg xmlns="http://www.w3.org/2000/svg" width="132" height="21" viewBox="0 0 132 21" fill="none">
                                <path d="M0 10.357L131.001 10.357" stroke="white" stroke-opacity="0.1" stroke-width="0.863095"/>
                                <path d="M114.714 10.3572L99.1782 1.38761L99.1782 19.3267L114.714 10.3572Z" fill="white" fill-opacity="0.1"/>
                                <path d="M131.117 10.3572L115.581 1.38761L115.581 19.3267L131.117 10.3572Z" fill="white" fill-opacity="0.6"/>
                            </svg>
                        </div>
                        <div class='mt-[64px] rounded-md bg-[#262626] bg-opacity-70 w-full px-6 py-7'>
                            <img class='w-full h-[238px] object-contain' :src="connectWallet" alt="Apex Res System Wallet Connect">
                        </div>
                    </div>
                    <!-- element 3 -->
                    <div class="col-span-12 md:col-span-6 lg:col-span-3 mt-[136px]">
                        <h4 class="relative">
                            <span class="text-2xl font-bold">Earn Reputation</span>
                            <span class="step-number absolute bottom-[-20px] font-secondary leading-none left-[-50px] text-[120px] text-semibold leading-[100px]">03</span>
                        </h4>
                        <p class='min-h-[50px]'>Track your progress and access rewards.</p>
                        <div class='mt-[40px] flex justify-end'>
                            <svg xmlns="http://www.w3.org/2000/svg" width="132" height="21" viewBox="0 0 132 21" fill="none">
                                <path d="M0 10.357L131.001 10.357" stroke="white" stroke-opacity="0.1" stroke-width="0.863095"/>
                                <path d="M114.714 10.3572L99.1782 1.38761L99.1782 19.3267L114.714 10.3572Z" fill="white" fill-opacity="0.1"/>
                                <path d="M131.117 10.3572L115.581 1.38761L115.581 19.3267L131.117 10.3572Z" fill="white" fill-opacity="0.6"/>
                            </svg>
                        </div>
                        <div class='mt-[64px] rounded-md bg-[#262626] bg-opacity-70 w-full px-6 py-7'>
                            <img class='w-full h-[238px] object-contain' :src="earnReputation" alt="Apex Res System Wallet Connect">
                        </div>
                    </div>
                    <!-- element 1 -->
                    <div class="col-span-12 md:col-span-6 lg:col-span-3 mt-[136px]">
                        <h4 class="relative">
                            <span class="text-2xl font-bold">Unlock Rewards</span>
                            <span class="step-number absolute bottom-[-20px] font-secondary leading-none left-[-50px] text-[120px] text-semibold leading-[100px]">04</span>
                        </h4>
                        <p class='min-h-[50px]'>Enjoy benefits tied to your reputation status.</p>
                        <div class='mt-[40px] flex justify-end'>
                            <svg xmlns="http://www.w3.org/2000/svg" width="132" height="21" viewBox="0 0 132 21" fill="none">
                                <path d="M0 10.357L131.001 10.357" stroke="white" stroke-opacity="0.1" stroke-width="0.863095"/>
                                <path d="M114.714 10.3572L99.1782 1.38761L99.1782 19.3267L114.714 10.3572Z" fill="white" fill-opacity="0.1"/>
                                <path d="M131.117 10.3572L115.581 1.38761L115.581 19.3267L131.117 10.3572Z" fill="white" fill-opacity="0.6"/>
                            </svg>
                        </div>
                        <div class='mt-[64px] rounded-md bg-[#262626] bg-opacity-70 w-full px-6 py-7'>
                            <img class='w-full h-[238px] object-contain' :src="connectWallet" alt="Apex Res System Wallet Connect">
                        </div>
                    </div>
                </div>
                <div class='text-center'>
                    <button class="px-8 py-4 mt-[64px] bg-rep_primary text-white text-lg rounded-lg hover:bg-rep_primary hover:saturate-150 transition uppercase">
                            Start Building Your Reputation
                    </button>
                </div>
            </div>
        </section>
        
        <!-- section 4 -->
        <section class='bg-landing bg-cover bg-center'>
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-white">
                <div class="min-h-screen pt-[100px] pb-[180px]">
                    <h3 class="text-4xl text-center pb-[80px]">
                        Key Features
                    </h3>

                    <div class="grid grid-cols-12 gap-[24px] text-center">
                        <div class="col-span-12 md:col-span-6 lg:col-span-4 p-[32px] pb-[56px] rounded-md border border-[#2E2E2E] bg-[#161616]">
                            <svg class="mx-auto md:mx-0" width="44" height="44" viewBox="0 0 44 44" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <g id="api_24dp_5F6368_FILL1_wght400_GRAD0_opsz24">
                                    <path id="Vector" d="M21.9997 25.6667L18.333 22L21.9997 18.3334L25.6663 22L21.9997 25.6667ZM18.1038 14.8959L13.5205 10.3125L21.9997 1.83337L30.4788 10.3125L25.8955 14.8959L21.9997 11L18.1038 14.8959ZM10.3122 30.4792L1.83301 22L10.3122 13.5209L14.8955 18.1042L10.9997 22L14.8955 25.8959L10.3122 30.4792ZM33.6872 30.4792L29.1038 25.8959L32.9997 22L29.1038 18.1042L33.6872 13.5209L42.1663 22L33.6872 30.4792ZM21.9997 42.1667L13.5205 33.6875L18.1038 29.1042L21.9997 33L25.8955 29.1042L30.4788 33.6875L21.9997 42.1667Z" fill="#F25041"/>
                                </g>
                            </svg>
                            <h4 class="my-[32px] text-2xl font-semibold md:text-left">Cross-Platform Integration via API</h4>
                            <p class='text-base md:text-left'>Universal Reputation System. Seamless integration and consistent trust metrics.</p>
                        </div>
                        <div class="col-span-12 md:col-span-6 lg:col-span-4 p-[32px] pb-[56px] rounded-md border border-[#2E2E2E] bg-[#161616]">
                            <svg class="mx-auto md:mx-0" width="44" height="44" viewBox="0 0 44 44" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <g id="award_star_24dp_5F6368_FILL1_wght400_GRAD0_opsz24 1">
                                    <path id="Vector" d="M16.6376 29.7917L22.0001 26.5375L27.3626 29.7917L25.9418 23.6958L30.7084 19.5708L24.4293 19.0667L22.0001 13.2917L19.5709 19.0667L13.2918 19.5708L18.0584 23.6958L16.6376 29.7917ZM22.0001 42.7167L15.8584 36.6667H7.33345V28.1417L1.28345 22L7.33345 15.8583V7.33333H15.8584L22.0001 1.28333L28.1418 7.33333H36.6668V15.8583L42.7168 22L36.6668 28.1417V36.6667H28.1418L22.0001 42.7167Z" fill="#F5841F"/>
                                </g>
                            </svg>

                            <h4 class="my-[32px] text-2xl font-semibold md:text-left">Dynamic Reputation and Conditional Perks</h4>
                            <p class='text-base md:text-left'>Reputation decay and real-time benefits.</p>
                        </div>
                        <div class="col-span-12 md:col-span-6 lg:col-span-4 p-[32px] pb-[56px] rounded-md border border-[#2E2E2E] bg-[#161616]">
                            <svg class="mx-auto md:mx-0" width="44" height="44" viewBox="0 0 44 44" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <g id="verified_user_24dp_5F6368_FILL1_wght400_GRAD0_opsz24 1">
                                    <path id="Vector" d="M20.0747 28.5083L30.433 18.15L27.8205 15.5375L20.0747 23.2833L16.2247 19.4333L13.6122 22.0458L20.0747 28.5083ZM21.9997 40.3333C17.7525 39.2638 14.2462 36.827 11.4809 33.0229C8.71565 29.2187 7.33301 24.9944 7.33301 20.35V9.16663L21.9997 3.66663L36.6663 9.16663V20.35C36.6663 24.9944 35.2837 29.2187 32.5184 33.0229C29.7531 36.827 26.2469 39.2638 21.9997 40.3333Z" fill="#A1B3A0"/>
                                </g>
                            </svg>
                            <h4 class="my-[32px] text-2xl font-semibold md:text-left">Privacy-Focused Solutions</h4>
                            <p class='text-base md:text-left'>Zero-knowledge proofs for secure interactions.</p>
                        </div>
                        <div class="col-span-12 md:col-span-6 lg:col-span-4 p-[32px] pb-[56px] rounded-md border border-[#2E2E2E] bg-[#161616]">
                            <svg class="mx-auto md:mx-0" width="44" height="44" viewBox="0 0 44 44" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <g id="view_in_ar_24dp_5F6368_FILL1_wght400_GRAD0_opsz24">
                                    <path id="Vector" d="M20.167 35.7041L11.0003 30.4333C10.4198 30.0972 9.96908 29.6465 9.64824 29.0812C9.32741 28.5159 9.16699 27.9125 9.16699 27.2708V16.7291C9.16699 16.0875 9.32741 15.484 9.64824 14.9187C9.96908 14.3534 10.4198 13.9027 11.0003 13.5666L20.167 8.29579C20.7475 7.95968 21.3587 7.79163 22.0003 7.79163C22.642 7.79163 23.2531 7.95968 23.8337 8.29579L33.0003 13.5666C33.5809 13.9027 34.0316 14.3534 34.3524 14.9187C34.6732 15.484 34.8337 16.0875 34.8337 16.7291V27.2708C34.8337 27.9125 34.6732 28.5159 34.3524 29.0812C34.0316 29.6465 33.5809 30.0972 33.0003 30.4333L23.8337 35.7041C23.2531 36.0402 22.642 36.2083 22.0003 36.2083C21.3587 36.2083 20.7475 36.0402 20.167 35.7041ZM3.66699 12.8333V7.33329C3.66699 6.32496 4.02602 5.46176 4.74408 4.74371C5.46213 4.02565 6.32533 3.66663 7.33366 3.66663H12.8337V7.33329H7.33366V12.8333H3.66699ZM12.8337 40.3333H7.33366C6.32533 40.3333 5.46213 39.9743 4.74408 39.2562C4.02602 38.5382 3.66699 37.675 3.66699 36.6666V31.1666H7.33366V36.6666H12.8337V40.3333ZM31.167 40.3333V36.6666H36.667V31.1666H40.3337V36.6666C40.3337 37.675 39.9746 38.5382 39.2566 39.2562C38.5385 39.9743 37.6753 40.3333 36.667 40.3333H31.167ZM36.667 12.8333V7.33329H31.167V3.66663H36.667C37.6753 3.66663 38.5385 4.02565 39.2566 4.74371C39.9746 5.46176 40.3337 6.32496 40.3337 7.33329V12.8333H36.667ZM14.7587 15.6291L12.8337 16.7291V18.7916L20.167 23.0541V31.4875L22.0003 32.5416L23.8337 31.4875V23.0541L31.167 18.7916V16.7291L29.242 15.6291L22.0003 19.8916L14.7587 15.6291Z" fill="#1087C9"/>
                                </g>
                            </svg>

                            <h4 class="my-[32px] text-2xl font-semibold md:text-left">NFT and SBT-Backed Reputation</h4>
                            <p class='text-base md:text-left'>Earn digital badges and showcase achievements.</p>
                        </div>
                        <div class="col-span-12 md:col-span-6 lg:col-span-4 p-[32px] pb-[56px] rounded-md border border-[#2E2E2E] bg-[#161616]">
                            <svg class="mx-auto md:mx-0" width="44" height="44" viewBox="0 0 44 44" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <g id="emoji_events_24dp_5F6368_FILL1_wght400_GRAD0_opsz24 1">
                                    <path id="Vector" d="M12.8333 38.5V34.8333H20.1667V29.15C18.6694 28.8139 17.3326 28.1799 16.1562 27.2479C14.9799 26.316 14.1167 25.1472 13.5667 23.7417C11.275 23.4667 9.35764 22.466 7.81458 20.7396C6.27153 19.0132 5.5 16.9889 5.5 14.6667V12.8333C5.5 11.825 5.85903 10.9618 6.57708 10.2438C7.29514 9.52569 8.15833 9.16667 9.16667 9.16667H12.8333V5.5H31.1667V9.16667H34.8333C35.8417 9.16667 36.7049 9.52569 37.4229 10.2438C38.141 10.9618 38.5 11.825 38.5 12.8333V14.6667C38.5 16.9889 37.7285 19.0132 36.1854 20.7396C34.6424 22.466 32.725 23.4667 30.4333 23.7417C29.8833 25.1472 29.0201 26.316 27.8438 27.2479C26.6674 28.1799 25.3306 28.8139 23.8333 29.15V34.8333H31.1667V38.5H12.8333ZM12.8333 19.8V12.8333H9.16667V14.6667C9.16667 15.8278 9.50278 16.8743 10.175 17.8063C10.8472 18.7382 11.7333 19.4028 12.8333 19.8ZM31.1667 19.8C32.2667 19.4028 33.1528 18.7382 33.825 17.8063C34.4972 16.8743 34.8333 15.8278 34.8333 14.6667V12.8333H31.1667V19.8Z" fill="#077368"/>
                                </g>
                            </svg>
                            <h4 class="my-[32px] text-2xl font-semibold md:text-left">Seasonal Challenges and AI Insights</h4>
                            <p class='text-base md:text-left'>Participate in competitions and leverage analytics for growth.</p>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        
        <!-- section 5 -->
        <section>
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-white">
                <div class="min-h-screen">
                    <div class="text-center pt-[100px] pb-[80px]">
                        <h3 class="text-4xl">
                            Categories & Roles
                        </h3>
                        <p class="mt-[40px] max-w-[686px] mx-auto">Choosing your role helps customize your experience, ensuring you receive quests that are more relevant to your interests and skills.</p>
                    </div>
                    

                    <div class="grid grid-cols-12">
                        <div v-for="(role,index) in roles" :key="index" class="col-span-12 md:col-span-6 lg:col-span-3 xl:col-span-3 p-[10px] xl:p-[32px] pb-[56px] bg-[#161616]">
                            <!-- h4 always rendered, but shown for index 1 and 3 only below md size. For 0 and 2 always shown -->
                            <h4
                                class="text-2xl font-medium rounded-sm font-mono uppercase py-[36px] mb-[24px] text-center"
                                :class="index%2 === 1 && 'block md:hidden'"    
                                :style="`background-color:${role.backgroundColor}`">{{ role.title }}
                            </h4>

                                <div class="rounded-sm border border-[#2E2E2E] bg-[#1B1B1B] relative min-h-[320px]">
                                    
                                    <img class='mx-auto w-full h-full min-h-[320px] object-cover inline-block' :src="role.imgUrl" :alt="`Apex Rep System ${role.title}`">
                                    
                                    <div class='absolute inset-0 hover:opacity-100 opacity-0 transition-opacity bg-[#1B1B1B] bg-opacity-90 p-4 font-secondary text-[12px] flex flex-col justify-between'>
                                        <p>{{ role.description }}</p>
                                        
                                        <div class='flex gap-1 flex-wrap justify-start mt-3'>
                                            <span v-for="(attribute,index) in role.attributes" :key="index" class='bg-black text-white p-2 opacity-100 rounded-md'>{{ attribute }}</span>
                                        </div>
                                    </div>
                                </div>
                            
                            <!-- bottom heading shown for index 1 and 3, but shown only from md size and above. Below it will use the h4 from above. -->
                            <h4 v-if="index%2 === 1"
                                class="text-2xl font-medium rounded-sm font-mono uppercase py-[36px] mt-[24px] text-center hidden md:block"     
                                :style="`background-color:${role.backgroundColor}`">{{ role.title }}
                            </h4>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        
        <!-- section 6 - FAQ -->
        <section>
            <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-white">
                <div class="min-h-screen font-secondary">
                    <div class="text-center pt-[100px] pb-[80px]">
                        <h3 class="text-4xl">
                            Frequently Asked Questions
                        </h3>
                    </div>
                    
                    <div class="max-w-[800px] mx-auto p-4">
                        <div
                            v-for="(faq, index) in faqs"
                            :key="index"
                            class="last:border-b border-t border-gray-300 pt-3"
                        >
                            <button
                                @click="toggleAnswer(index)"
                                class="flex justify-between items-center w-full text-left font-extrabold text-[18px]"
                            >
                                <span class="text-lg font-semibold">{{ faq.question }}</span>
                                <svg
                                    :class="{ 'transform rotate-180': activeIndex === index }"
                                    class="w-5 h-5 transition-transform duration-200"
                                    fill="none"
                                    viewBox="0 0 24 24"
                                    stroke="currentColor"
                                >
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 9l-7 7-7-7" />
                                </svg>
                            </button>
                            <div
                                class="answerBox overflow-hidden mt-3 font-regular transition-height duration-200 px-3"
                                style="height:0px"
                            >
                                {{ faq.answer }}
                                <div class='h-4'></div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </section>
        
        <!-- section final -->
        <section class='bg-cover bg-center pt-[100px]'>
            <div class="text-white">
                <div class="min-h-screen flex items-center">
                    <div class="w-1/2">
                        <div class='float-right max-w-[454px] mr-[30px]'>
                            <h3 class="text-6xl text-left">
                                Activity brings credibility
                            </h3>
                            <p class="mt-8 text-white font-secondary mt-[32px] text-2xl">
                                Enhance your blockchain experience with a dynamic, privacy-focused reputation system.
                            </p>
                            <button class="px-8 py-4 mt-[40px] bg-rep_primary text-white text-lg rounded-lg hover:bg-rep_primary hover:saturate-150 transition uppercase"
                            >
                                Start Building Your Reputation
                            </button>
                        </div>
                    </div>
                    <div class="w-1/2 overflow-hidden">
                        <img class='min-w-[900px]' :src="macbookDemo" alt="Apex Fusion Repusation System Demo">
                    </div>
                </div>
            </div>
        </section>
    </div>

    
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
    background: linear-gradient(to right, transparent, rgb(22, 22, 22) 85%);
}

.step-number {
    color: transparent;
    font-weight: 500;
    -webkit-text-stroke: 1px rgba(161, 179, 160, 0.10);
}
</style>
