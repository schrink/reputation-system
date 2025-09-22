<script setup>
import { onMounted, ref, watch } from 'vue';
import { Link } from '@inertiajs/vue3';
import { computed } from 'vue';
import airdropPopup from "../../../../assets/rep-score/airdrop/airdrop-popup.png"



/* const props = defineProps({
    preferredCategory: Object
}); */


const localStorageKey = 'airdrop-popup-acknowledged'
const dateLimit = '2025-12-15' // December 15th, 2025
const cooldownDays = 3 // Days to wait before showing popup again

const showUpdatedScoreCalc = ref(false);

// Check if popup should be shown
const shouldShowPopup = () => {
    // Don't show if we're past the date limit
    if (Date.now() >= new Date(dateLimit).getTime()) {
        return false;
    }
    
    const acknowledgedData = localStorage.getItem(localStorageKey);
    
    // Show if never acknowledged
    if (!acknowledgedData) {
        return true;
    }
    
    // Parse the acknowledged timestamp
    const acknowledgedTime = parseInt(acknowledgedData);
    if (isNaN(acknowledgedTime)) {
        return true; // Invalid data, show popup
    }
    
    // Check if 3 days have passed since acknowledgment
    const threeDaysInMs = cooldownDays * 24 * 60 * 60 * 1000;
    return Date.now() - acknowledgedTime >= threeDaysInMs;
};

// Show the popup if conditions are met
onMounted(() => {
    if (shouldShowPopup()) {
        setTimeout(() => {
            showUpdatedScoreCalc.value = true;
        }, 400);
    }
})

watch(showUpdatedScoreCalc, ()=>{
    if(showUpdatedScoreCalc.value === true){
        document.body.style.overflow = 'hidden'
    } else {
        document.body.style.overflow = 'auto'
    }
})

// Set a timestamp in localStorage to indicate when the popup was acknowledged
const markScorePopupAsShown = () => {
    document.body.style.overflow = 'auto'
    localStorage.setItem(localStorageKey, Date.now().toString())
}

// Close the popup and persist the user's acknowledgment
const closePopup = () => {
    markScorePopupAsShown()
    showUpdatedScoreCalc.value = false
}

const categoryCustomAssets = computed(()=>{
    const categoryStylesById = {
        citizen: {
            id: 1,
            text: 'text-[#F25041]',
            bg: 'bg-[#F250411A]',
            imgSrc: airdropPopup,
            linear_gradient_styles: "background: linear-gradient(180deg, rgba(27, 27, 27, 0.70) 16.92%, rgba(252, 0, 0, 0.70) 80.77%);filter: blur(23px);"
        },
        /* mason: {
            id: 2,
            text: 'text-[#A1B3A0]',
            bg: 'bg-[#07736833]',
            imgSrc: infoMason,
            linear_gradient_styles: "background: linear-gradient(180deg, rgba(27, 27, 27, 0.70) 16.92%, rgba(7, 115, 104, 0.70) 80.77%);filter: blur(23px);"
        },
        sentinel: {
            id: 3,
            text: 'text-[#F5841F]',
            bg: 'bg-[#F5841F1A]',
            imgSrc: infoSentinel,
            linear_gradient_styles: " background: linear-gradient(180deg, rgba(27, 27, 27, 0.70) 16.92%, rgba(245, 132, 31, 0.70) 80.77%);filter: blur(23px);"
        } */
    }

    // const id = props.preferredCategory && props.preferredCategory.id ? props.preferredCategory.id : 1
    // return Object.values(categoryStylesById).find(obj => obj.id === id) || categoryStylesById.citizen

    return categoryStylesById.citizen

})
    
</script>

<template>
    <transition name="popup-fade" appear>
        <!-- Overlay -->
        <div v-if="showUpdatedScoreCalc" class="fixed top-0 left-0 w-full h-[100vh] bg-black bg-opacity-40 z-[1000] flex items-center justify-center px-4">

            <transition name="popup-fade-2" appear>
                <!-- Modal -->
                <div class="border border-[#2F2F2F] rounded-sm w-[840px] max-w-[840px] min-h-[520px] bg-[#000000] p-[32px] flex flex-col justify-between overflow-y-scroll sm:overflow-hidden sm:bg-[url('/resources/assets/rep-score/airdrop/airdrop-popup.png')] bg-contain bg-right bg-no-repeat" style="max-height: 80vh;position: relative; background-size: 50%;">    
                    <!-- ---------- Row 1 ----------  -->
                    <div class="flex justify-between items-center">
                        <div class="inline-block p-[12px] rounded-full bg-[#262626] flex items-center gap-1" :class="`${categoryCustomAssets.text} ${categoryCustomAssets.bg}`">
                            <svg xmlns="http://www.w3.org/2000/svg" width="16" height="17" viewBox="0 0 16 17" fill="currentColor">
                                <path d="M5.33341 15.4974L6.00008 10.8307H2.66675L8.66675 2.16406H10.0001L9.33342 7.4974H13.3334L6.66675 15.4974H5.33341Z"/>
                            </svg>
                            <span>REWARDS</span>
                        </div>

                        <button @click="closePopup" class="cursor-pointer hover:opacity-80">
                            <svg width="32" height="33" viewBox="0 0 32 33" fill="none" xmlns="http://www.w3.org/2000/svg">
                                <circle cx="16" cy="16.8311" r="16" fill="#262626"/>
                                <g clip-path="url(#clip0_3372_8720)">
                                <path d="M11.0218 23.0538L9.77734 21.8094L14.7551 16.8316L9.77734 11.8538L11.0218 10.6094L15.9996 15.5872L20.9773 10.6094L22.2218 11.8538L17.244 16.8316L22.2218 21.8094L20.9773 23.0538L15.9996 18.076L11.0218 23.0538Z" fill="white"/>
                                </g>
                                <defs>
                                <clipPath id="clip0_3372_8720">
                                <rect width="20" height="20" fill="white" transform="translate(6 6.83105)"/>
                                </clipPath>
                                </defs>
                            </svg>
                        </button>
                    </div>

                    <!-- ---------- Row 2  ----------  -->
                    <div class="sm:grid grid-cols-12">
                        <div class="col-span-7 flex flex-col justify-center">
                            <h3 class="sm:max-w-[440px] text-[36px] font-600 leading-[110%] mt-3">Earn More, Rank Higher, Get Rewarded!</h3>
                            <div class="block sm:hidden p-[30px]">
                                <img class="mx-auto max-w-[180px] relative" :src="categoryCustomAssets.imgSrc" alt="">
                            </div>
                            
                            <p class="sm:max-w-[407px] mt-5">
                                We introduce Rewards to celebrate the <span class="text-[#F25041]">top contributors</span> and achievers in our community. 
                                Whether you're climbing monthly leaderboards, or holding all-time records, your activity unlocks real rewards in cAP3X.
                            </p>
                        </div>

                        <div class="hidden sm:block col-span-5 p-[30px]">
                            <!-- <img class="relative z-[2]" :src="categoryCustomAssets.imgSrc" alt=""> -->
                        </div>
                    </div>

                    <!-- ---------- Row 3  ----------  -->
                    <div class="flex flex-col sm:flex-row items-center justify-start gap-2 mt-[20px] sm:mt-0">
                        <Link href="/airdrop" 
                            @click="markScorePopupAsShown"
                            class="inline-block w-full sm:w-auto px-6 py-3 border border-[#F25041] text-white font-medium rounded-md text-center transition-all bg-[#F25041] hover:bg-opacity-90"
                            
                            
                        >
                            How it works
                        </Link>

                        <button
                            @click="closePopup"
                            @mouseover="$event.target.style.backgroundColor = '#F25041'"
                            @mouseleave="$event.target.style.backgroundColor = 'transparent'"
                            class="inline-block w-full sm:w-auto px-6 py-3 text-white font-medium rounded-md text-center  transition-all"
                            :style="{ border: '1px solid #F25041' }"
                            >
                            Close
                        </button>
                    </div>

                    <!-- Custom blur -->
                    <div class="hidden sm:block w-[574px] h-[574px] custom-blur relative" :style="categoryCustomAssets.linear_gradient_styles"></div>
                </div>
            </transition>
        </div>
    </transition>
</template>

<style scoped>
.custom-blur {
    border-radius: 574px;
    opacity: 0.8;
    filter: blur(23px);
    position: absolute;
    bottom: -287px;
    right: -287px;
    z-index: 20;
}

.popup-fade-enter-active, .popup-fade-leave-active {
    transition: opacity 0.6s;
}
.popup-fade-enter-from, .popup-fade-leave-to {
    opacity: 0;
}
.popup-fade-enter-to, .popup-fade-leave-from {
    opacity: 1;
}

.popup-fade-2-enter-active, .popup-fade-2-leave-active {
    transition: opacity 0.4s;
}
.popup-fade-2-enter-from, .popup-fade-2-leave-to {
    opacity: 0;
}
.popup-fade-2-enter-to, .popup-fade-2-leave-from {
    transition-delay: 0.3s;
    opacity: 1;
}

</style>