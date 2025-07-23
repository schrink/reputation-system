<script setup>
import { Link } from '@inertiajs/vue3';
import cardDesktop from "../../../resources/assets/rep-score/score-calculation/card-desktop.png"
import step_1_desktop from "../../../resources/assets/rep-score/score-calculation/step-1-desktop.png"
import step_3_desktop from "../../../resources/assets/rep-score/score-calculation/step-3-desktop.png"
import { onMounted, ref } from 'vue';
const formatNumber = (num) => num;
</script>

<template>
    <div class="sm:px-6 lg:px-8">
        <h1 class="px-6 sm:px-0 text-4xl leading-none font-medium my-[40px]">Quest Scoring System</h1>
        <Link :href="route('rep.dashboard')"
            class="hidden sm:inline-flex items-center text-[24px] text-white hover:text-rep_primary transition duration-150 ease-in-out">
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

        <!-- box -->
        <div class="bg-[#1B1B1B] p-6 sm:p-8 lg:p-16 pb-14 relative rounded-md overflow-hidden mt-6">
            <div class="w-full h-[2px] absolute top-0 left-0 linear-gradient-border rounded-tl-md rounded tr-md"></div>
            <p class="text-lg leading-none font-medium mb-8">
                See how your activities, quests, and categories all come together to shape your reputation score.
            </p>

            <!-- formula box -->
            <div class="flex flex-col lg:flex-row items-center justify-between mb-8">
                
                <div class="order-2 lg:order-1 flex-1 mt-6 lg:mt-0 lg:px-6">
                    <ul id="formula-list" class="leading-5 font-medium ml-4">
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
                    <img :src="cardDesktop" class="max-w-[600px] w-full object-contain" alt="">
                </div>
            </div>

            <h3 class="font-geist text-2xl font-bold leading-normal mb-[40px]">How Are Your Quest Points Calculated?</h3>

            <!-- step 1 box -->
            <div class="bg-[#262626] rounded-md p-6 mb-10">
                <div>
                    <h3 class="mb-[24px] mb-[24px]"><span class="step">Step 1:</span> activity scoring</h3>
                    <p class="mb-[18px]">Each activity you complete earns base points. Every activity also has a multiplier that reflects its difficulty or importance.</p>
                    <p class="formula mb-[18px]">Activity Points = Base Points x Multiplier</p>
                </div>
                <!-- @todo image -->
                <div>
                    <img :src="step_1_desktop" class="mx-auto max-w-[800px] w-full object-contain" alt="">
                </div>
            </div>
            
            <!-- step 2 box -->
            <div class="bg-[#262626] rounded-md p-6 mb-10">
                <div>
                    <h3 class="mb-[24px]"><span class="step">Step 2:</span> Category Totals</h3>
                    <p class="mb-[18px]">All activities belonging to a category are summed together.</p>
                    <p class="formula mb-[20px]">Category Total = Sum of all activity totals in category</p>
                </div>
                
                <!-- @todo image -->
                <div>
                    <img :src="'https://images.pexels.com/photos/1108099/pexels-photo-1108099.jpeg'" class="mx-auto max-w-[800px] w-full object-contain" alt="">
                </div>
            </div>
            
            <!-- step 3 box -->
            <div class="bg-[#262626] rounded-md p-6 mb-10">
                <div>
                    <h3 class="mb-[24px]"><span class="step">Step 3:</span> Final Score</h3>
                    <p class="mb-[18px]">Now we calculate your reputation score using a custom formula that makes your progress feel fair and steady.</p>
                </div>
                
                
                <div class="flex justify-between items-center my-20">    
                    <!-- @todo image -->
                    <img :src="step_3_desktop" class="mx-auto max-w-[800px] w-full object-contain" alt="">
                </div>

                <div>
                    <div class="my-20">
                        <p>Once all category scores are calculated, your total score is simply the average:</p>
                        <p class="formula">Total = (Citizen + Mason + Sentinel) ÷ 3</p>
                    </div>
                    <div>
                        <!-- @todo image -->
                        <img :src="'https://images.pexels.com/photos/1108099/pexels-photo-1108099.jpeg'" class="mx-auto max-w-[800px] w-full object-contain" alt="">
                    </div>
                </div>
            </div>
        </div>
    </div>

</template>

<style scoped>
#reputation-points::-webkit-slider-thumb {
    -webkit-appearance: none;
    /* Remove default styling */
    appearance: none;
    width: 16px;
    /* Thumb width */
    height: 16px;
    /* Thumb height */
    border-radius: 50%;
    /* Circle shape */
    background: #F25041;
    /* Thumb color */
    cursor: pointer;
    /* Pointer cursor on hover */
}

#reputation-points::-moz-range-thumb {
    width: 16px;
    /* Thumb width */
    height: 16px;
    /* Thumb height */
    border-radius: 50%;
    /* Circle shape */
    background: #F25041;
    /* Thumb color */
    cursor: pointer;
    /* Pointer cursor on hover */
}

/* linear gradient top box border */
.linear-gradient-border {
    background: rgb(130, 68, 68);
    background: linear-gradient(93deg, rgba(130, 68, 68, 0.35) 0%, rgba(238, 73, 70, 1) 50%, rgba(105, 67, 68, 0.2) 100%);
}

/* bullet point styling for the formula description unordered list */
#formula-list li {
    position: relative;
}

#formula-list li::after {
    content: '';
    position: absolute;
    top: 8px;
    left: -12px;
    width: 6px;
    height: 6px;
    border-radius: 100%;
}

#formula-list li::after {
    background-color: #D9D9D9;
}

.formula {
    border-radius: 4px;
    background-color: #313131;
    display: inline-block;
    padding: 6px 10px;
}

.step {
    color: #F25041;
}
</style>
