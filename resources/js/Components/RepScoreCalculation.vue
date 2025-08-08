<script setup>
import { Link, usePage } from '@inertiajs/vue3';
import cardDesktop from "../../../resources/assets/rep-score/score-calculation/card-desktop.png"
import cardMobile from "../../../resources/assets/rep-score/score-calculation/card-mobile.png"

// step 1
import step_1_desktop from "../../../resources/assets/rep-score/score-calculation/step-1-desktop.png"
import step_1_mobile from "../../../resources/assets/rep-score/score-calculation/step-1-mobile.png"

// step 2
import step_2_desktop from "../../../resources/assets/rep-score/score-calculation/step-2-desktop.png"
import step_2_mobile from "../../../resources/assets/rep-score/score-calculation/step-2-mobile.png"

// step 3.1
import step_3_1 from "../../../resources/assets/rep-score/score-calculation/step-3-1.png"

// step 3.2
import step_3_desktop_2 from "../../../resources/assets/rep-score/score-calculation/step-3-desktop-2.png"
import step_3_mobile_2 from "../../../resources/assets/rep-score/score-calculation/step-3-mobile-2.png"

// total
import total_desktop from "../../../resources/assets/rep-score/score-calculation/step-3-total-desktop.png"
import total_mobile from "../../../resources/assets/rep-score/score-calculation/step-3-total-mobile.png"

import useCategoryColors from '@/Composables/useCategoryColors';
import { computed, onMounted, onUnmounted, ref } from 'vue';
const {getCategoryColors} = useCategoryColors();

const props = defineProps({
    preferredRole: {
        type: [Number, String],
        required: false,
        default:1
    },
    backUrl: {
        type: String,
        required: false,
        default: route('rep.dashboard')
    }
});

const categoryColors = computed(()=> getCategoryColors(props.preferredRole))

// Scroll handling for back button container
const backBtnContainer = ref(null);

const handleScroll = () => {
    if (!backBtnContainer.value) return;
    
    const rect = backBtnContainer.value.getBoundingClientRect();
    const distanceFromTop = rect.top;
    
    if (distanceFromTop <= 0) {
        // Only add class if it's not already applied
        if (!backBtnContainer.value.classList.contains('apply-sticky')) {
            backBtnContainer.value.classList.add('apply-sticky');
        }
    } else {
        // Only remove class if it's currently applied
        if (backBtnContainer.value.classList.contains('apply-sticky')) {
            backBtnContainer.value.classList.remove('apply-sticky');
        }
    }
};

onMounted(() => {
    window.addEventListener('scroll', handleScroll);
    // Initial check
    handleScroll();
});

onUnmounted(() => {
    window.removeEventListener('scroll', handleScroll);
});

</script>

<template>
    <!-- 1. Top of content -->
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <h1 class="px-6 sm:px-0 text-4xl leading-none font-medium my-[40px]">Quest Scoring System</h1>
    </div>
    
    
    <div ref="backBtnContainer" class="bg-[#161616] py-4 back-btn-container">
        <Link :href="backUrl" id="back-btn" class="hidden sm:inline-flex items-center text-[24px] bg-[#161616] text-white transition duration-150 ease-in-out"
            @mouseenter="$event.target.style.color = categoryColors.color"
            @mouseleave="$event.target.style.color = ''"
        >
            <svg width="24" height="20" viewBox="0 0 24 24" fill="currentColor" xmlns="http://www.w3.org/2000/svg">
                <g clip-path="url(#clip0_3603_1257)">
                    <path d="M10 22L0 12L10 2L11.775 3.775L3.55 12L11.775 20.225L10 22Z" fill="currentColor" />
                </g>
                <defs>
                    <clipPath id="clip0_3603_1257">
                        <rect width="24" height="24" fill="currentColor" />
                    </clipPath>
                </defs>
            </svg>
            <span>
                Back
            </span>
        </Link>
    </div>

    <!-- 2. Remainder of content -->
    <div class="max-w-7xl mx-auto sm:px-6 lg:px-8">
        <!-- Background colored container -->
        <div class="bg-[#1B1B1B] p-6 sm:p-8 lg:p-16 pb-14 relative rounded-md overflow-hidden mt-6">
            <div class="w-full h-[2px] absolute top-0 left-0 rounded-tl-md rounded tr-md"
            :style="`background: rgb(130, 68, 68);background: linear-gradient(93deg, rgba(130, 68, 68, 0) 0%, rgba(${categoryColors.color_rgb}, 1) 50%, rgba(105, 67, 68, 0) 100%);`"></div>
            <p class="text-lg font-medium mb-[100px]">
                See how your activities, quests, and categories all come together to shape your reputation score.
            </p>

            <!-- formula box -->
            <div class="flex flex-col lg:flex-row items-center justify-between mb-8">
                
                <div class="order-2 lg:order-1 flex-1 mt-6 lg:mt-0 lg:px-6">
                    <ul class="leading-5 font-medium ml-4 styled-list">
                        <li>
                            Activities: <span class="text-[#A1B3A0]">e.g., Social Media, dApp Development...</span>
                        </li>
                        <li>
                            Categories: <span class="text-[#A1B3A0]">Citizen, Mason, Sentinel.</span>
                        </li>
                        <li>
                            Points: <span class="text-[#A1B3A0]">assigned per category per activity</span>
                        </li>
                        <li>
                            Multiplier: <span class="text-[#A1B3A0]">each activity has a weight multiplier</span>
                        </li>
                    </ul>
                </div>

                <div class="order-1 lg:order-2 flex-1 flex justify-center">
                    <img :src="cardDesktop" class="hidden lg:block max-w-[600px] w-full object-contain" alt="">
                    <img :src="cardMobile" class="lg:hidden max-w-[400px] w-full object-contain mb-20" alt="">
                </div>
            </div>

            <h3 class="font-geist text-2xl font-bold leading-normal mb-[40px] mt-[100px]">How Are Your Quest Points Calculated?</h3>

            <!-- ------ Step 1 box -->
            <div class="bg-[#262626] rounded-md p-6 mb-10">
                <div>
                    <h3 class="mb-[24px]">
                        <span class="step">Step 1:</span> 
                        <span class="font-bold">
                            Activity Scoring
                        </span>
                    </h3>
                    <p class="mb-[18px]">Each activity you complete earns base points. Every activity also has a multiplier that reflects its difficulty or importance.</p>
                    <p class="formula mb-[18px]">Activity Points = Base Points x Multiplier</p>
                </div>
                <div class="py-[60px]">
                    <img :src="step_1_desktop" class="hidden md:block mx-auto max-w-[800px] w-full object-contain" alt="">
                    <img :src="step_1_mobile" class="md:hidden mx-auto max-w-[320px] w-full object-contain" alt="">
                </div>
            </div>
            
            <!-- ------ Step 2 box -->
            <div class="bg-[#262626] rounded-md p-6 mb-10">
                <div>
                    <h3 class="mb-[24px]">
                        <span class="step">Step 2:</span>
                        <span class="font-bold">
                            Category Totals
                        </span>
                    </h3>
                    <p class="mb-[18px]">All activities belonging to a category are summed together.</p>
                    <p class="formula mb-[20px]">Category Total = Sum of all activity totals in category</p>
                </div>
                
                <div class="py-[60px]">
                    <img :src="step_2_desktop" class="hidden md:block mx-auto max-w-[800px] w-full object-contain" alt="">
                    <img :src="step_2_mobile" class="md:hidden mx-auto max-w-[300px] w-full object-contain" alt="">
                </div>
            </div>
            
            <!-- ------ Step 3 box -->
            <div class="bg-[#262626] rounded-md p-6 mb-10">
                <div>
                    <h3 class="mb-[24px]">
                        <span class="step">Step 3:</span> 
                        <span class="font-bold">
                            Final Score
                        </span>
                    </h3>
                    <p class="mb-[18px]">Now we calculate your reputation score using a custom formula that makes your progress fair and steady.</p>
                </div>
                
                <div class="grid grid-cols-12 gap-y-[40px] lg:gap-x-[40px] py-20 max-w-[900px] w-full mx-auto">    
                    <div class="col-span-12 lg:col-span-4">
                        <img class="mx-auto lg:mx-[unset] max-w-[500px] w-full object-contain" :src="step_3_1" alt="">
                        <div class="max-w-[500px] lg:max-w-[unset] mx-auto">
                            <ul class="leading-5 font-medium ml-4 mt-[32px] styled-list">
                                <li>
                                    X is calculated as: Total Weighted Points / 750
                                </li>
                            </ul>
                        </div>
                    </div>
                    <div class="col-span-12 lg:col-span-8">
                        <!-- desktop image -->
                        <img class="mx-auto lg:mx-[unset] max-w-[500px] w-full hidden lg:block" :src="step_3_desktop_2" alt="">
                        <!-- mobile image -->
                        <div class="lg:hidden p-[16px] sm:p-[40px] bg-[#313131] border border-[#3F3F3F] max-w-[500px] mx-auto rounded-[4px]">
                            <img class="mx-auto lg:mx-[unset] w-full max-w-[500px] object-contain" :src="step_3_mobile_2" alt="">
                        </div>

                        <div class="max-w-[500px] lg:max-w-[unset] mx-auto">
                            <ul class="leading-5 font-medium ml-4 mt-[32px] styled-list colored-list">
                                <li>
                                    Everyone starts with a base score of 1. 
                                </li>
                                <li>
                                    You earn points (X) from completing quests, and these points contribute to your total reputation. 
                                </li>
                                <li>
                                    The more you participate, the more your score grows. Points are amplified based on activity.
                                </li>
                                <li>
                                    The formula is designed to keep score growth smooth and consistent over time.
                                </li>
                            </ul>
                        </div>
                    </div>
                </div>

                <div>
                    <div>
                        <p class="mb-[18px]">Once all category scores are calculated, your total score is simply the average:</p>
                        <p class="formula">Total = (Citizen + Mason + Sentinel) ÷ 3</p>
                    </div>
                    <div class="py-20">
                        <img :src="total_desktop" class="hidden md:block mx-auto max-w-[800px] w-full object-contain" alt="">
                        <img :src="total_mobile" class="md:hidden mx-auto max-w-[300px] w-full object-contain" alt="">
                    </div>
                </div>
            </div>
        </div>
    </div>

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
