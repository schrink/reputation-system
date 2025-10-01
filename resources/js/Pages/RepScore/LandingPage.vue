<script setup>

import {onMounted, onUnmounted, ref} from "vue"
// import {Head} from '@inertiajs/vue3';

// Import necessary hooks/functions from AppKit
import { useAppKit, useAppKitAccount } from "@reown/appkit/vue"; 

import heroImageUrl from '../../../assets/landingpage/hero-image.webp'
import heroMobileImageUrl from '../../../assets/landingpage/hero-mobile.png'
import macbookDemo from '../../../assets/landingpage/macbook.webp'

// role images
import citizenImgUrl from '../../../assets/landingpage/roles/citizen.png'
import masonImgUrl from '../../../assets/landingpage/roles/mason.png'
import senatorImgUrl from '../../../assets/landingpage/roles/senator.png'
import sentinelImgUrl from '../../../assets/landingpage/roles/sentinel.png'

// steps images
import step1 from '../../../assets/landingpage/steps/step1.png'
import step2 from '../../../assets/landingpage/steps/step2.png'
import step3 from '../../../assets/landingpage/steps/step3.png'
import step4 from '../../../assets/landingpage/steps/step4.png'
import step5 from '../../../assets/landingpage/steps/step5.png'

import ApplicationMark from "@/Components/ApplicationMark.vue";

//import {useAppKit, useAppKitAccount, useDisconnect} from "@reown/appkit/vue"
import PrimaryButton from "@/Components/PrimaryButton.vue";
import RepNavLink from "@/Components/RepNavLink.vue";
import RepButton from "@/Components/RepButton.vue";
import Loader from '@/Components/RepScore/Widgets/Loader.vue';
import { isNonMetamaskMobileBrowser } from "@/Composables/RepScore/isNonMetamaskMobileBrowser";
import AppkitConnectButton from "@/Components/RepScore/Buttons/AppkitConnectButton.vue";
import MetamaskMobileBugPopup from "@/Components/RepScore/Widgets/MetamaskMobileBugPopup.vue";
import AirdropPopup from "@/Components/RepScore/Widgets/AirdropPopup.vue";

const {isConnected} = useAppKitAccount()

const shouldShowMobileBugBox = isNonMetamaskMobileBrowser() // tells us if we will need to show the metamask bug warning upon first click of "sign up"

const hasShowMobileBugBoxOnce = ref(false); // false if we have not shown the metamask mobile bug. As soon as we do, this is fixed to true
const renderMobileBugBox = ref(false)

const triggerShowMetamaskBugBox = () => {
  document.body.style.overflow = 'hidden';
  if(hasShowMobileBugBoxOnce.value === false){
    hasShowMobileBugBoxOnce.value = true
    renderMobileBugBox.value = true;
  }
}

const closeMetamaskBugPopup = () =>{
  document.body.style.overflow = 'auto';
  renderMobileBugBox.value = false
}

const appKit = useAppKit(); 

const props = defineProps({
    repSysFAQ: {
        type: Array
    },
});

// Fixed header hide/show on scroll (with near-top threshold)
const isNavHidden = ref(false)
const isNearTop = ref(true)
const isNavHover = ref(false)
let lastScrollY = 0

const handleScroll = () => {
  const currentY = window.scrollY || window.pageYOffset
  // set near-top background state
  isNearTop.value = currentY <= 80

  if (currentY <= 80) {
    if (isNavHidden.value) isNavHidden.value = false
  } else if (currentY > lastScrollY) {
    if (!isNavHidden.value) isNavHidden.value = true
  } else {
    if (isNavHidden.value) isNavHidden.value = false
  }
  lastScrollY = currentY
}

onMounted(() => {
  window.addEventListener('scroll', handleScroll, { passive: true })
})

onUnmounted(() => {
  window.removeEventListener('scroll', handleScroll)
})

const repSysFAQ = props.repSysFAQ

const userSignupReady = true; // set to true when the button "sign up" or "start" should be accessible to users. Until then it says "coming soon"
const startBuildingLink = '#' // the link the "sign up" or "start" button with lead users, when enabled - AKA userSignupReady const is "true" only).

const isMobile = ref(false)

onMounted(() => {
    /* if (window.innerWidth < 1200) {
        isMobile.value = true
    }

    if(/Mobi|Android/i.test(navigator.userAgent)) {
        isMobile.value = true
    } */

    // swiper element
    const stepsSliderEl = document.querySelector('swiper-container');
    const rolesSliderEl = document.querySelector('#role-slider-container');

    // swiper parameters
    const swiperParamsSteps = {
        slidesPerView: 1.1,
        breakpoints: {
          580: {
            spaceBetween:0,
            slidesPerView: 1.1
          },
          640: {
            slidesPerView: 2,
            spaceBetween:30,
          },
          1024: {
            spaceBetween:15,
            slidesPerView: 4.1,
          },
          1120:{
              slidesPerView: 5
            }
        },
        pagination:true,
        navigation:true,
        injectStyles:[`
          .swiper-pagination-bullet {background-color:rgb(79,78,78)}
          .swiper-button-prev {color: #fff; left:0;}
          .swiper-button-next {color: #fff; right:0;}
        `]
        // This could be used to have slider scroll as user scrolls down, and release when all slides end
        /* mousewheel: { enabled: true, releaseOnEdges: true }, */
    };
    
    const swiperParamsRoles = {
        slidesPerView: 1.3,
        breakpoints: {
            580: {
                slidesPerView: 1.3
            },
            640: {
                slidesPerView: 2.3,
            },
            1024: {
                slidesPerView: 4,
            },
        },
        pagination:true,
        injectStyles:[`.swiper-pagination-bullet {background-color:rgb(79,78,78)}`]
        // This could be used to have slider scroll as user scrolls down, and release when all slides end
        /* mousewheel: { enabled: true, releaseOnEdges: true }, */
    };

    Object.assign(stepsSliderEl, swiperParamsSteps);
    Object.assign(rolesSliderEl, swiperParamsRoles);
    stepsSliderEl.initialize();
    rolesSliderEl.initialize();


    const urlParams = new URLSearchParams(window.location.search);
    const shouldConnect = urlParams.get('connect');

    if (shouldConnect === 'true' && !isConnected) { // Check if not already connected
        console.log('Opening AppKit connect modal due to query parameter...');
        
        // Wait for AppKit to be ready before opening
        const waitForAppKitAndOpen = async () => {
            let attempts = 0;
            const maxAttempts = 50; // 5 seconds max
            
            while (attempts < maxAttempts) {
                if (appKit && typeof appKit.open === 'function') {
                    try {
                        console.log('✅ AppKit is ready, opening modal');
                        // Add a small delay to ensure components are fully rendered
                        await new Promise(resolve => setTimeout(resolve, 300));
                        appKit.open();
                        break;
                    } catch (error) {
                        console.log('AppKit not ready yet, waiting...', error);
                    }
                }
                
                attempts++;
                await new Promise(resolve => setTimeout(resolve, 100));
            }
            
            if (attempts >= maxAttempts) {
                console.warn('⚠️ AppKit initialization timeout');
            }
        };
        
        waitForAppKitAndOpen();

        // Clean up the URL by removing the query parameter without reloading the page
        const newUrl = window.location.pathname;
        window.history.replaceState({}, '', newUrl);
    }
})

function hexToRgba(hex, opacity) {
    // Remove the '#' if it's there
    hex = hex.replace('#', '');

    // Parse the r, g, b values from the hex string
    const r = parseInt(hex.substring(0, 2), 16);
    const g = parseInt(hex.substring(2, 4), 16);
    const b = parseInt(hex.substring(4, 6), 16);

    // Return the rgba string with the specified opacity
    return `rgba(${r}, ${g}, ${b}, ${opacity})`;
}


// Used to open and close FAQ section answers
function toggleAnswer(index) {
    const questions = document.querySelectorAll('.answerBox')
    questions.forEach((questionBox, boxIndex) => {
        const svgIcon = questionBox.parentElement.querySelector('svg')
        if (boxIndex === index) {
            if (questionBox.style.height === '0px') {
                svgIcon.classList.add('rotate-180')
                questionBox.style.height = questionBox.scrollHeight + 13 + 'px'
            } else {
                questionBox.style.height = '0px'
                svgIcon.classList.remove('rotate-180')
            }
        }
    })
}

const roles = [
    {
        title: 'Citizen',
        imgUrl: citizenImgUrl,
        backgroundColor: '#F25041',
        description: 'The foundational category representing the core of our community.',
        attributes: ['Delegators', 'Community Members', 'Artists', 'Make Transactions', 'Traders', 'Using dApps, DeFi', 'OnChain Activities'],
        commingSoon: false
    },
    {
        title: 'Sentinel',
        imgUrl: sentinelImgUrl,
        backgroundColor: '#F5841F',
        description: 'Guardians of our infrastructure, ensuring that the blockchain operates safely and efficiently, such as Stake Pool Operators (SPOs).',
        attributes: ['Validators', 'Network developers', 'SPO', 'Tooling providers', 'OnChain Activities'],
        commingSoon: false
    },
    {
        title: 'Mason',
        imgUrl: masonImgUrl,
        backgroundColor: '#077368',
        description: 'Builders and innovators, including foundation partners, (dApp) developers, and entrepreneurs.',
        attributes: ['Ecosystem Partners', 'Developers', 'Companies', 'Entrepeneurs'],
        commingSoon: false
    },
    {
        title: 'Senator',
        imgUrl: senatorImgUrl,
        backgroundColor: '#1087C9',
        description: 'Heralds of the ecosystem, social media influencers representing our beliefs, writing and promoting our cause, and supporting the governance of the ecosystem.',
        attributes: ['Participate in decisions', 'Vote', 'Governance'],
        commingSoon: true
    }
]

const howItWorksSteps = [
    { 
      title: 'Connect to Nexus', 
      description: 'You\'ll need an EVM-compatible connected to Nexus. We recommend MetaMask', 
      imgUrl: step1, 
      // optional - if 'link' attribute is included like this, it's automatically added
      link: {
        url: 'https://developers.apexfusion.org/documentation/l2-nexus-wallet-integration', 
        text:"How to Connect",
        openInNewTab: true // optional
      }
    },
    {title: 'Choose Your Role', description: 'Choose between Citizen, Sentinel, Mason or Senator', imgUrl: step2},
    {title: 'Engage', description: 'Participate in activities that build your reputation.', imgUrl: step3},
    {title: 'Earn Reputation', description: 'Track your progress and access rewards.', imgUrl: step4},
    {title: 'Unlock Rewards', description: 'Enjoy benefits tied to your reputation status.', imgUrl: step5}
]

</script>

<template>
  <Loader/>
  
  <div class="bg-[#161616]">

    <!-- The popup for the mobile browser login bug. -->
    <MetamaskMobileBugPopup v-if="renderMobileBugBox" @closeMetamaskBugPopup="closeMetamaskBugPopup"/>

    <!-- Hero section -->
    <section class="bg-landing bg-cover bg-center relative">
      <!-- navigation -->
      <nav class="fixed-header" :class="{ 'nav-hidden': isNavHidden, 'near-top': !isNearTop }" style="z-index:22">
        <div class="max-w-7xl mx-auto flex justify-between items-center px-4 sm:px-6 lg:px-8 py-3">
          <a href="/" class="text-white hover:text-rep_primary transition-colors flex items-center pr-4 py-2">
            <ApplicationMark class="block h-5 w-auto"/>
            <span class="ml-3 text-sm font-mono">Reputation System</span>
          </a>
          <!-- Main nav links -->
          <ul class="flex font-secondary text-[14px]">
            <li>
              <a
                class="px-4 py-2 inline-block text-white hover:text-[#F25041] transition-colors border border-transparent hidden md:block"
                href="#how-it-works"
              >
                How it works
              </a>
            </li>
            <li>
              <a
                class="px-4 py-2 inline-block text-white hover:text-[#F25041] transition-colors border border-transparent hidden md:block"
                href="#features"
              >
                Features
              </a>
            </li>
            <li>
              <a
                class="px-4 py-2 inline-block text-white hover:text-[#F25041] transition-colors border border-transparent hidden md:block"
                href="#categories"
              >
                Categories
              </a>
            </li>
            <li>
              <a
                class="px-4 py-2 inline-block text-white hover:text-[#F25041] transition-colors border border-transparent hidden md:block"
                href="#faq"
              >
                FAQ
              </a>
            </li>

            <!-- If NOT mobile, and userSignupReady is true, show sign up button.
                 If mobile => hidden.
            -->
            <li v-if="userSignupReady && !isMobile" >
                <RepButton href="/dashboard" v-if="isConnected" >
                    Dashboard
                </RepButton>

               <AppkitConnectButton v-else 
                  label="Sign Up" 
                  @triggerShowMetamaskBugBox="triggerShowMetamaskBugBox"
                  :shouldShowMobileBugBox="shouldShowMobileBugBox" 
                  :hasShownMobileBugBoxOnce="hasShowMobileBugBoxOnce"/>
            </li>

            <!-- If userSignupReady is NOT true => show Apex Fusion link -->
            <li v-else-if="!userSignupReady">
              <a
                class="px-4 py-2 ml-3 inline-block text-white rounded-md border border-rep_primary hover:bg-rep_primary hover:saturate-150 transition-colors"
                href="https://apexfusion.org"
                target="_blank"
              >
                Apex Fusion
              </a>
            </li>
          </ul>
        </div>
      </nav>
      <!-- spacer to offset fixed nav height -->
      <div class="h-[58px]"></div>

      <!-- Hero content -->
      <div class="max-w-7xl mx-auto text-white">
        <div class="flex items-center custom-section-height">
          <div class="md:w-1/2">
            <div class="relative z-10">
              <!-- If mobile => show "desktop-only" text, else show original hero text -->
              <template v-if="isMobile">
                <!-- Mobile text -->
                <h1 class="text-3xl mt-[-200px] text-center mb-[40px] leading-[40px] px-4 sm:px-6 lg:px-8 font-semibold">
                  🌟 Desktop-Only<br>for Now 🌟
                </h1>
                <p
                  class="mt-8 text-white text-center font-secondary md:max-w-[450px] text-xl mb-[56px] px-4 sm:px-6 lg:px-8"
                >
                  Our Reputation Score app is currently available only on desktop.
                  Please visit us from your computer to start building your score.
                  <br><br>
                  Stay tuned—we're working on bringing it to mobile soon!
                </p>
              </template>
              <template v-else>
                <!-- Desktop text -->
                <div
                  v-if="userSignupReady === false"
                  class="px-4 sm:px-6 lg:px-8 mt-[120px] md:mt-0 mb-8"
                >
                  <span
                    :href="startBuildingLink"
                    class="uppercase px-8 py-[13px] bg-[#F25041] border border-rep_primary bg-opacity-60 text-white text-lg rounded-lg inline-block"
                  >
                    Coming soon!
                  </span>
                </div>
                <h1
                  class="text-6xl text-left mb-[40px] leading-[69px] px-4 sm:px-6 lg:px-8 font-semibold"
                >
                  Activity brings credibility
                </h1>
                <p
                  class="mt-8 text-white font-secondary md:max-w-[450px] text-2xl mb-[56px] px-4 sm:px-6 lg:px-8"
                >
                  Enhance your blockchain experience with a dynamic, privacy-focused reputation system.
                </p>

                            <img class='block md:hidden' :src="heroMobileImageUrl" alt="">

                <!-- Sign Up button shown if userSignupReady is true
                     (and we're on desktop due to outer v-else block)
                -->
                <div
                  v-if="userSignupReady"
                  class="md:block flex justify-center translate-y-[-140%] md:translate-y-0 px-4 sm:px-6 lg:px-8"
                >
                   <AppkitConnectButton 
                    label="START BUILDING YOUR REPUTATION"
                    variant="mobileFullScreenWithShadow"
                    class="bg-rep_primary text-white text-lg rounded-lg hover:bg-rep_primary hover:saturate-150 transition uppercase"
                    @triggerShowMetamaskBugBox="triggerShowMetamaskBugBox"
                    :showMobileBugBox="shouldShowMobileBugBox" 
                    :hasShownMobileBugBoxOnce="hasShowMobileBugBoxOnce"/>
                </div>
              </template>
            </div>
          </div>
        </div>

        <!-- Hero image (desktop only) -->
        <div class="absolute w-full h-full inset-0 overflow-hidden">
          <img
            :src="heroImageUrl"
            alt="Cyberpunk Scene"
            class="object-contain relative w-full h-full pt-[80px] md:right-[-160px] bottom-0 hidden md:block"
          />
        </div>
      </div>
    </section>

    <!-- Section 2 -->
    <section class="bg-lines bg-cover bg-center pt-[100px] gradient-red">
      <div class="sm:px-6 lg:px-8 text-white">
        <div class="custom-section-height flex flex-col lg:flex-row lg:items-center">
          <div class="lg:w-1/2 lg:order-1 order-2 lg:mt-0 mt-[60px]">
            <img
              class="lg:float-right lg:max-w-[900px] mr-[0px] px-4 md:px-0"
              :src="macbookDemo"
              loading="lazy"
              alt="Apex Fusion Repusation System Demo"
            />
          </div>
          <div class="lg:w-1/2 lg:order-2 order-1 z-10">
            <div class="lg:max-w-[454px] lg:ml-[30px]">
              <h2 class="text-4xl text-left px-4 md:px-0">
                Maximize Your Potential with the Reputation System
              </h2>
              <p class="mt-8 text-white font-secondary mt-[32px] px-4 md:px-0">
                The Reputation System measures your contributions and influence within
                the Apex Fusion community. By participating in quests and engaging
                with others, you can build a profile that showcases your expertise and
                commitment, highlighting your achievements and value to the community.
              </p>
              <div class="px-4 md:px-0">
                <ul class="list-disc pl-5 mt-[40px]">
                  <li>Build trust across platforms</li>
                  <li>Unlock exclusive benefits</li>
                  <li>Protect your privacy</li>
                </ul>
              </div>
              <div class="text-center lg:text-left px-4 md:px-0">


                  <AppkitConnectButton 
                    class="px-8 py-[6px] mt-[40px] bg-rep_primary text-white text-lg rounded-lg hover:bg-rep_primary hover:saturate-150 transition uppercase inline-block" v-if="userSignupReady && !isMobile" label="START BUILDING YOUR REPUTATION"
                    variant="mobileFullScreen"
                    @triggerShowMetamaskBugBox="triggerShowMetamaskBugBox"
                    :showMobileBugBox="shouldShowMobileBugBox" 
                    :hasShownMobileBugBoxOnce="hasShowMobileBugBoxOnce"/>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Section 3: How it works -->
    <section id="how-it-works">
      <div
        class="max-w-8xl mx-auto px-4 sm:px-6 lg:px-8 text-white pt-[100px] pb-[110px] custom-section-height"
      >
        <h2 class="text-4xl text-center">How it works?</h2>
        <!-- Using Swiper -->
        <swiper-container init="false" class="mt-16">
          <swiper-slide
            v-for="(step, index) in howItWorksSteps"
            :key="index"
            class="px-4 pt-20 h-auto flex flex-col justify-between pb-10"
          >
            <!-- top section of swiper slide -->
            <div class="relative">
              <span class="step-number absolute top-[-90px] font-secondary leading-none left-0 text-[120px] text-semibold leading-[100px]">
                0{{ index + 1 }}
              </span>
              <h3 class="text-2xl font-bold">{{ step.title }}</h3>
              <p class="min-h-[50px]">{{ step.description }}</p>
            </div>
            
            <!-- bottom section of swiper slide -->
            <div class="mt-[30px]">

              <!-- arrow -->
              <div class="mb-[30px] flex items-center justify-end relative">
                <a v-if="step.link" 
                  :href="step.link.url" 
                  :target="step.link.openInNewTab ? '_blank' : '_self'" 
                  class="underline text-[#F25041] hover:text-[#f26d61] absolute left-0">{{ step.link.text }}
                </a> <!-- custom url div -->
                <div v-else><!-- phantom div --></div>
                <svg
                  xmlns="http://www.w3.org/2000/svg"
                  width="132"
                  height="21"
                  viewBox="0 0 132 21"
                  fill="none"
                >
                  <path
                    d="M0 10.357L131.001 10.357"
                    stroke="white"
                    stroke-opacity="0.1"
                    stroke-width="0.863095"
                  />
                  <path
                    d="M114.714 10.3572L99.1782 1.38761L99.1782 19.3267L114.714 10.3572Z"
                    fill="white"
                    fill-opacity="0.1"
                  />
                  <path
                    d="M131.117 10.3572L115.581 1.38761L115.581 19.3267L131.117 10.3572Z"
                    fill="white"
                    fill-opacity="0.6"
                  />
                </svg>
              </div>

              <!-- slide image -->
              <div>
                <img
                class="w-full h-full inline-block object-contain"
                :src="step.imgUrl"
                loading="lazy"
                :alt="`Apex Res System ${step.title}`"
                />
              </div>
            </div>
          </swiper-slide>
        </swiper-container>

        <div class="text-center">

                  <AppkitConnectButton
                    class="px-8 py-[6px] mt-[40px] bg-rep_primary text-white text-lg rounded-lg hover:bg-rep_primary hover:saturate-150 transition uppercase inline-block" 
                    v-if="userSignupReady && !isMobile" 
                    label="START BUILDING YOUR REPUTATION"
                    variant="mobileFullScreen"
                    @triggerShowMetamaskBugBox="triggerShowMetamaskBugBox"
                    :showMobileBugBox="shouldShowMobileBugBox" 
                    :hasShownMobileBugBoxOnce="hasShowMobileBugBoxOnce"/>
        </div>

        
        <p class="text-center mt-8 text-[16px]">
          Don't have Nexus network?
          <a href="https://developers.apexfusion.org/documentation/l2-nexus-wallet-integration"
            target="_blank"
            class="block sm:inline underline text-[#F25041] hover:text-[#f26d61]">Here's how to connect.
          </a>
        </p>
        
      </div>
    </section>

    <!-- Section 4: Key Features -->
    <section class="bg-landing bg-cover bg-center gradient-red" id="features">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-white">
        <div class="custom-section-height pt-[100px] pb-[180px] relative z-10">
          <h2 class="text-4xl text-center pb-[80px]">Key Features</h2>

          <div class="grid grid-cols-12 gap-[24px] text-center">
            <div
              class="col-span-12 md:col-span-6 lg:col-span-4 p-[32px] pb-[56px] rounded-md border border-[#2E2E2E] bg-[#161616]"
            >
              <svg
                class="mx-auto md:mx-0"
                width="44"
                height="44"
                viewBox="0 0 44 44"
                fill="none"
                xmlns="http://www.w3.org/2000/svg"
              >
                <g id="api_24dp_5F6368_FILL1_wght400_GRAD0_opsz24">
                  <path
                    id="Vector"
                    d="M21.9997 25.6667L18.333 22L21.9997 18.3334L25.6663 22L21.9997 25.6667ZM18.1038 14.8959L13.5205 10.3125L21.9997 1.83337L30.4788 10.3125L25.8955 14.8959L21.9997 11L18.1038 14.8959ZM10.3122 30.4792L1.83301 22L10.3122 13.5209L14.8955 18.1042L10.9997 22L14.8955 25.8959L10.3122 30.4792ZM33.6872 30.4792L29.1038 25.8959L32.9997 22L29.1038 18.1042L33.6872 13.5209L42.1663 22L33.6872 30.4792ZM21.9997 42.1667L13.5205 33.6875L18.1038 29.1042L21.9997 33L25.8955 29.1042L30.4788 33.6875L21.9997 42.1667Z"
                    fill="#F25041"
                  />
                </g>
              </svg>
              <h3 class="my-[32px] text-2xl font-semibold md:text-left">
                Cross-Platform Integration via API
              </h3>
              <p class="text-base md:text-left">
                Universal Reputation System. Seamless integration and consistent
                trust metrics.
              </p>
            </div>

            <div
              class="col-span-12 md:col-span-6 lg:col-span-4 p-[32px] pb-[56px] rounded-md border border-[#2E2E2E] bg-[#161616]"
            >
              <svg
                class="mx-auto md:mx-0"
                width="44"
                height="44"
                viewBox="0 0 44 44"
                fill="none"
                xmlns="http://www.w3.org/2000/svg"
              >
                <g id="award_star_24dp_5F6368_FILL1_wght400_GRAD0_opsz24 1">
                  <path
                    id="Vector"
                    d="M16.6376 29.7917L22.0001 26.5375L27.3626 29.7917L25.9418 23.6958L30.7084 19.5708L24.4293 19.0667L22.0001 13.2917L19.5709 19.0667L13.2918 19.5708L18.0584 23.6958L16.6376 29.7917ZM22.0001 42.7167L15.8584 36.6667H7.33345V28.1417L1.28345 22L7.33345 15.8583V7.33333H15.8584L22.0001 1.28333L28.1418 7.33333H36.6668V15.8583L42.7168 22L36.6668 28.1417V36.6667H28.1418L22.0001 42.7167Z"
                    fill="#F5841F"
                  />
                </g>
              </svg>
              <h3 class="my-[32px] text-2xl font-semibold md:text-left">
                Dynamic Reputation and Conditional Perks
              </h3>
              <p class="text-base md:text-left">
                Reputation decay and real-time benefits.
              </p>
            </div>

            <div
              class="col-span-12 md:col-span-6 lg:col-span-4 p-[32px] pb-[56px] rounded-md border border-[#2E2E2E] bg-[#161616]"
            >
              <svg
                class="mx-auto md:mx-0"
                width="44"
                height="44"
                viewBox="0 0 44 44"
                fill="none"
                xmlns="http://www.w3.org/2000/svg"
              >
                <g id="verified_user_24dp_5F6368_FILL1_wght400_GRAD0_opsz24 1">
                  <path
                    id="Vector"
                    d="M20.0747 28.5083L30.433 18.15L27.8205 15.5375L20.0747 23.2833L16.2247 19.4333L13.6122 22.0458L20.0747 28.5083ZM21.9997 40.3333C17.7525 39.2638 14.2462 36.827 11.4809 33.0229C8.71565 29.2187 7.33301 24.9944 7.33301 20.35V9.16663L21.9997 3.66663L36.6663 9.16663V20.35C36.6663 24.9944 35.2837 29.2187 32.5184 33.0229C29.7531 36.827 26.2469 39.2638 21.9997 40.3333Z"
                    fill="#A1B3A0"
                  />
                </g>
              </svg>
              <h3 class="my-[32px] text-2xl font-semibold md:text-left">
                Privacy-Focused Solutions
              </h3>
              <p class="text-base md:text-left">
                Zero-knowledge proofs for secure interactions.
              </p>
            </div>

            <div
              class="col-span-12 md:col-span-6 lg:col-span-4 p-[32px] pb-[56px] rounded-md border border-[#2E2E2E] bg-[#161616]"
            >
              <svg
                class="mx-auto md:mx-0"
                width="44"
                height="44"
                viewBox="0 0 44 44"
                fill="none"
                xmlns="http://www.w3.org/2000/svg"
              >
                <g id="view_in_ar_24dp_5F6368_FILL1_wght400_GRAD0_opsz24">
                  <path
                    id="Vector"
                    d="M20.167 35.7041L11.0003 30.4333C10.4198 30.0972 9.96908 29.6465 9.64824 29.0812C9.32741 28.5159 9.16699 27.9125 9.16699 27.2708V16.7291C9.16699 16.0875 9.32741 15.484 9.64824 14.9187C9.96908 14.3534 10.4198 13.9027 11.0003 13.5666L20.167 8.29579C20.7475 7.95968 21.3587 7.79163 22.0003 7.79163C22.642 7.79163 23.2531 7.95968 23.8337 8.29579L33.0003 13.5666C33.5809 13.9027 34.0316 14.3534 34.3524 14.9187C34.6732 15.484 34.8337 16.0875 34.8337 16.7291V27.2708C34.8337 27.9125 34.6732 28.5159 34.3524 29.0812C34.0316 29.6465 33.5809 30.0972 33.0003 30.4333L23.8337 35.7041C23.2531 36.0402 22.642 36.2083 22.0003 36.2083C21.3587 36.2083 20.7475 36.0402 20.167 35.7041ZM3.66699 12.8333V7.33329C3.66699 6.32496 4.02602 5.46176 4.74408 4.74371C5.46213 4.02565 6.32533 3.66663 7.33366 3.66663H12.8337V7.33329H7.33366V12.8333H3.66699ZM12.8337 40.3333H7.33366C6.32533 40.3333 5.46213 39.9743 4.74408 39.2562C4.02602 38.5382 3.66699 37.675 3.66699 36.6666V31.1666H7.33366V36.6666H12.8337V40.3333ZM31.167 40.3333V36.6666H36.667V31.1666H40.3337V36.6666C40.3337 37.675 39.9746 38.5382 39.2566 39.2562C38.5385 39.9743 37.6753 40.3333 36.667 40.3333H31.167ZM36.667 12.8333V7.33329H31.167V3.66663H36.667C37.6753 3.66663 38.5385 4.02565 39.2566 4.74371C39.9746 5.46176 40.3337 6.32496 40.3337 7.33329V12.8333H36.667ZM14.7587 15.6291L12.8337 16.7291V18.7916L20.167 23.0541V31.4875L22.0003 32.5416L23.8337 31.4875V23.0541L31.167 18.7916V16.7291L29.242 15.6291L22.0003 19.8916L14.7587 15.6291Z"
                    fill="#1087C9"
                  />
                </g>
              </svg>
              <h3 class="my-[32px] text-2xl font-semibold md:text-left">
                NFT and SBT-Backed Reputation
              </h3>
              <p class="text-base md:text-left">
                Earn digital badges and showcase achievements.
              </p>
            </div>

            <div
              class="col-span-12 md:col-span-6 lg:col-span-4 p-[32px] pb-[56px] rounded-md border border-[#2E2E2E] bg-[#161616]"
            >
              <svg
                class="mx-auto md:mx-0"
                width="44"
                height="44"
                viewBox="0 0 44 44"
                fill="none"
                xmlns="http://www.w3.org/2000/svg"
              >
                <g id="emoji_events_24dp_5F6368_FILL1_wght400_GRAD0_opsz24 1">
                  <path
                    id="Vector"
                    d="M12.8333 38.5V34.8333H20.1667V29.15C18.6694 28.8139 17.3326 28.1799 16.1562 27.2479C14.9799 26.316 14.1167 25.1472 13.5667 23.7417C11.275 23.4667 9.35764 22.466 7.81458 20.7396C6.27153 19.0132 5.5 16.9889 5.5 14.6667V12.8333C5.5 11.825 5.85903 10.9618 6.57708 10.2438C7.29514 9.52569 8.15833 9.16667 9.16667 9.16667H12.8333V5.5H31.1667V9.16667H34.8333C35.8417 9.16667 36.7049 9.52569 37.4229 10.2438C38.141 10.9618 38.5 11.825 38.5 12.8333V14.6667C38.5 16.9889 37.7285 19.0132 36.1854 20.7396C34.6424 22.466 32.725 23.4667 30.4333 23.7417C29.8833 25.1472 29.0201 26.316 27.8438 27.2479C26.6674 28.1799 25.3306 28.8139 23.8333 29.15V34.8333H31.1667V38.5H12.8333ZM12.8333 19.8V12.8333H9.16667V14.6667C9.16667 15.8278 9.50278 16.8743 10.175 17.8063C10.8472 18.7382 11.7333 19.4028 12.8333 19.8ZM31.1667 19.8C32.2667 19.4028 33.1528 18.7382 33.825 17.8063C34.4972 16.8743 34.8333 15.8278 34.8333 14.6667V12.8333H31.1667V19.8Z"
                    fill="#077368"
                  />
                </g>
              </svg>
              <h3 class="my-[32px] text-2xl font-semibold md:text-left">
                Seasonal Challenges and AI Insights
              </h3>
              <p class="text-base md:text-left">
                Participate in competitions and leverage analytics for growth.
              </p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Section 5: Categories & Roles -->
    <section id="categories" class="pb-20 gradient-red">
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-white">
        <div>
          <div class="text-center pt-[100px] pb-[80px]">
            <h2 class="text-4xl">Categories & Roles</h2>
            <p class="mt-[40px] max-w-[686px] mx-auto">
              Choosing your role helps customize your experience, ensuring you receive
              quests that are more relevant to your interests and skills.
            </p>
          </div>

          <!-- Using Swiper -->
          <swiper-container init="false" id="role-slider-container">
            <swiper-slide
              v-for="(role,index) in roles"
              :key="index"
              class="p-[10px] xl:p-[32px] pb-10"
            >
              <!-- Shown from lg size and above -->
              <div class="desktop-role hidden lg:block">
                <!-- If index is odd, we hide the top title on desktop, etc.
                     (Your original code logic remains the same)
                -->
                <h3
                  class="text-2xl font-medium rounded-sm font-mono uppercase py-[36px] mb-[24px] text-center"
                  :class="index % 2 === 1 && 'block md:hidden'"
                  :style="`background-color:${role.backgroundColor}`"
                >
                  {{ role.title }}
                </h3>
                <div
                  class="rounded-sm border border-[#2E2E2E] bg-[#1B1B1B] relative min-h-[320px]"
                >
                  <div
                    v-if="role.commingSoon"
                    class="absolute top-0 left-0 w-full"
                    style="z-index:2"
                  >
                    <div
                      class="text-center mx-2 mt-2 p-2"
                      :style="`background-color:${hexToRgba(role.backgroundColor, 0.25)};`"
                    >
                      Coming soon
                    </div>
                  </div>
                  <img
                    class="mx-auto w-full h-full min-h-[320px] object-cover inline-block"
                    :src="role.imgUrl"
                    loading="lazy"
                    :alt="`Apex Rep System ${role.title}`"
                    :style="role.commingSoon && 'filter:grayscale(100%)'"
                  />
                  <div
                    class="absolute inset-0 hover:opacity-100 opacity-0 transition-opacity bg-[#1B1B1B] bg-opacity-90 p-4 font-secondary text-[12px] flex flex-col justify-between"
                    style="z-index:3"
                  >
                    <p>{{ role.description }}</p>
                    <div class="flex gap-1 flex-wrap justify-start mt-3">
                      <span
                        v-for="(attribute,i) in role.attributes"
                        :key="i"
                        class="bg-black text-white p-2 opacity-100 rounded-md"
                        >{{ attribute }}</span
                      >
                    </div>
                  </div>
                </div>

                <!-- Bottom heading for index%2===1 only from md up -->
                <h3
                  v-if="index % 2 === 1"
                  class="text-2xl font-medium rounded-sm font-mono uppercase py-[36px] mt-[24px] text-center hidden md:block"
                  :style="`background-color:${role.backgroundColor}`"
                >
                  {{ role.title }}
                </h3>
              </div>

              <!-- Shown on below lg -->
              <div class="mobile-role block lg:hidden">
                <div
                  class="rounded-sm border border-[#2E2E2E] bg-[#1B1B1B] relative min-h-[320px]"
                >
                  <div
                    v-if="role.commingSoon"
                    class="absolute top-0 left-0 w-full"
                    style="z-index:2"
                  >
                    <div
                      class="text-center mx-2 mt-2 p-2"
                      :style="`background-color:${hexToRgba(role.backgroundColor, 0.25)};`"
                    >
                      Coming soon
                    </div>
                  </div>
                  <div class="relative">
                    <img
                      class="mx-auto w-full h-full min-h-[320px] object-cover inline-block"
                      :src="role.imgUrl"
                      loading="lazy"
                      :alt="`Apex Rep System ${role.title}`"
                      :style="role.commingSoon && 'filter:grayscale(100%)'"
                    />
                    <div class="absolute bottom-0 w-full">
                      <h3
                        class="text-2xl font-medium rounded-md font-mono uppercase py-[8px] text-center mx-6 translate-y-2/4"
                        :style="`background-color:${role.backgroundColor}`"
                      >
                        {{ role.title }}
                    </h3>
                    </div>
                  </div>
                  <div
                    class="bg-[#1B1B1B] p-4 font-secondary text-[12px] flex flex-col justify-start pt-14 min-h-[270px]"
                  >
                    <p>{{ role.description }}</p>
                    <div class="flex gap-1 flex-wrap justify-start mt-8">
                      <span
                        v-for="(attribute,i) in role.attributes"
                        :key="i"
                        class="bg-black text-white p-2 opacity-100 rounded-md"
                        >{{ attribute }}</span
                      >
                    </div>
                  </div>
                </div>
              </div>
            </swiper-slide>
          </swiper-container>
        </div>
        
        <div class="flex justify-center">
          <AppkitConnectButton 
          class="relative z-[22] px-8 py-[6px] mt-[40px] bg-rep_primary text-white text-lg rounded-lg hover:bg-rep_primary hover:saturate-150 transition uppercase inline-block" v-if="userSignupReady && !isMobile" label="START BUILDING YOUR REPUTATION"
          variant="mobileFullScreen"
          @triggerShowMetamaskBugBox="triggerShowMetamaskBugBox"
          :showMobileBugBox="shouldShowMobileBugBox" 
          :hasShownMobileBugBoxOnce="hasShowMobileBugBoxOnce"/>
        </div>
      </div>
    </section>

    <!-- Section 6: FAQ -->
    <section
      v-if="repSysFAQ && repSysFAQ.length > 0"
      id="faq"
      style="background: linear-gradient(180deg, #161616 54.3%, #262626 100%);"
    >
      <div class="max-w-7xl mx-auto px-4 sm:px-6 lg:px-8 text-white">
        <div class="custom-section-height font-secondary">
          <div class="text-center pt-[100px] pb-[80px]">
            <h2 class="text-4xl">Frequently Asked Questions</h2>
          </div>

          <div class="max-w-[800px] mx-auto p-4">
            <div
              v-for="(faq, index) in repSysFAQ"
              :key="index"
              class="last:border-b border-t border-gray-300 pt-3"
            >
              <button
                @click="toggleAnswer(index)"
                class="flex justify-between items-center w-full text-left font-extrabold text-[18px]"
              >
                <h3 class="text-lg font-semibold">{{ faq.question }}</h3>
                <svg
                  class="w-5 h-5 transition-transform duration-200"
                  fill="none"
                  viewBox="0 0 24 24"
                  stroke="currentColor"
                >
                  <path
                    stroke-linecap="round"
                    stroke-linejoin="round"
                    stroke-width="2"
                    d="M19 9l-7 7-7-7"
                  />
                </svg>
              </button>
              <p
                class="answerBox overflow-hidden mt-3 font-regular transition-height duration-200 px-3"
                style="height:0px;"
                v-html="faq.answer"
              ></p>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Section final -->
    <section
      class="bg-lines bg-cover bg-center pt-[100px] border-b border-dashed border-[#077368] border-opacity-20"
    >
      <div class="text-white">
        <div class="custom-section-height lg:flex lg:items-center">
          <div class="lg:w-1/2">
            <div class="lg:float-right lg:max-w-[454px] lg:mr-[30px] px-4 lg:px-0">
              <div
                v-if="userSignupReady === false"
                class="capitelize px-8 border border-rep_primary py-[13px] mt-[40px] bg-rep_primary bg-opacity-60 text-white text-lg
                rounded-lg uppercase inline-block mb-8"
              >
                Coming soon!
              </div>
              <h2 class="text-6xl text-left leading-[69px]">
                Activity brings credibility
              </h2>
              <p class="mt-8 text-white font-secondary mt-[32px] text-2xl">
                Enhance your blockchain experience with a dynamic, privacy-focused
                reputation system.
              </p>

              <AppkitConnectButton 
                class="px-8 py-[6px] mt-[40px] bg-rep_primary text-white text-lg rounded-lg hover:bg-rep_primary hover:saturate-150 transition uppercase" v-if="userSignupReady && !isMobile" label="START BUILDING YOUR REPUTATION"
                variant="mobileFullScreen"
                @triggerShowMetamaskBugBox="triggerShowMetamaskBugBox"
                :showMobileBugBox="shouldShowMobileBugBox" 
                :hasShownMobileBugBoxOnce="hasShowMobileBugBoxOnce"/>
            </div>
          </div>
          <div class="lg:w-1/2 overflow-hidden mt-0 mt-8">
            <img
              class="lg:min-w-[900px] px-4 lg:px-0"
              :src="macbookDemo"
              alt="Apex Fusion Reputation System Demo"
            />
          </div>
        </div>
      </div>
    </section>

    <!-- Footer -->
    <footer class="pt-24 pb-12 lg:pb-3">
      <div
        class="max-w-7xl mx-auto flex flex-col lg:flex-row gap-y-6 lg:gap-y-0 justify-between items-center px-4"
      >
        <a
          href="https://apexfusion.org"
          class="flex-1 text-white hover:text-rep_primary transition-colors"
          target="_blank"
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
          <a href="x.com/apexfusion" target="_blank">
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
  </div>

  <!-- @todo this component can be removed after 15 December 2025 -->
  <AirdropPopup />
</template>

<style scoped>
.custom-section-height {
  min-height: 100vh;
}

html.matomoHeatmap .custom-section-height { 
  min-height: unset!important;
  height: 100vh;
  max-height: 1000px; 
}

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

.gradient-red {
    position: relative;
}

.gradient-red::after {
    content: '';
    position: absolute;
    inset: 0;
    background: linear-gradient(180deg, rgba(27, 27, 27, 0) 51%, rgba(27, 27, 27, 0) 88%, rgba(252, 0, 0, 0.08) 100%);
}

html {
    scroll-behavior: smooth;
}

/* Fixed header with hide/show animation */
.fixed-header {
  position: fixed;
  top: 0;
  left: 0;
  right: 0;
  background: transparent;
  transform: translateY(0);
  transition: transform 0.25s ease-in-out, background-color 0.25s ease-in-out;
}

.fixed-header.nav-hidden {
  transform: translateY(-100%);
}

.fixed-header.near-top {
  background: rgba(22,22,22,0.95);
}
</style>
