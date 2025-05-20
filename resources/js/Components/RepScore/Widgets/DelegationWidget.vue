<script setup>
import { computed } from 'vue';

import citizenBackground from "../../../../assets/rep-score/delegationWidget/citizen-bg.webp"
import masonBackground from "../../../../assets/rep-score/delegationWidget/mason-bg.webp"
import sentinelBackground from "../../../../assets/rep-score/delegationWidget/sentinel-bg.webp"
import senatorBackground from "../../../../assets/rep-score/delegationWidget/senator-bg.webp"


const props = defineProps({
    preferredCategory: Object,
});

// If preferredCategory.id is 2 (Mason), ash gray is used for the heading highlight color. Otherwise the default role color is used.
const headingColor = computed(() => {
    return props.preferredCategory.id === 2 ? '#A1B3A0' : props.preferredCategory.color;
})

const backgroundImage = computed(() => {
    // role id returns correct background
    const bgImages = {
        1: citizenBackground,
        2: masonBackground,
        3: sentinelBackground,
        4: senatorBackground
    };

    return bgImages[props.preferredCategory.id]
})

</script>

<template>
    <div class="bg-[#0a0a0a] rounded-sm relative p-4 sm:p-6 border border-[#353535] rounded-sm overflow-hidden">
        <!-- Background Overlay with Bokeh Effect -->
        <div :style="{
            position: 'absolute',
            inset: '0',
            backgroundImage: `url('${backgroundImage}')`,
            backgroundSize: 'cover',
            backgroundPosition: 'center',
            opacity: '0.8'
        }">
        </div>

        <!-- Content Container -->
        <div class="relative z-10 max-w-[380px]">
            <!-- Headline -->
            <h3 class="text-[28px] font-bold text-white leading-[32px]">
                <!-- Ash Gray for text when role of mason (id 2) -->
                Earn a steady <span :style="{ color: headingColor }">10% APY</span> on your staked AP3X tokens!
            </h3>

            <!-- Subheadline -->
            <p class="text-[14px] text-white/90 mt-[12px]">
                Maximize your rewards effortlessly while securing the network.
            </p>

            <!-- Feature Boxes -->
            <div class="mt-8 max-w-[380px] sm:max-w-[310px]">
                <!-- Consistent Returns Box -->
                <div
                    class="flex items-center space-x-4 p-2 border-l border-t border-r border-[#353535] rounded-t-sm bg-[#161616]">
                    <div :style="{ color: props.preferredCategory.color }">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M13 7h8m0 0v8m0-8l-8 8-4-4-6 6" />
                        </svg>
                    </div>
                    <span class="text-white text-lg font-medium">Consistent Returns</span>
                </div>

                <!-- Network Security Box -->
                <div class="flex items-center space-x-4 p-2 border border-[#353535] rounded-b-sm bg-[#161616]">
                    <div :style="{ color: props.preferredCategory.color }">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6" fill="none" viewBox="0 0 24 24"
                            stroke="currentColor">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                                d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z" />
                        </svg>
                    </div>
                    <span class="text-white text-lg font-medium">Network Security</span>
                </div>
            </div>

            <!-- CTA Buttons -->
            <div class="flex flex-col sm:flex-row space-y-3 sm:space-y-0 sm:space-x-4 mt-8">
                <a href="https://apexfusion.org/ap3x" target="_blank"
                    class="px-6 py-3 text-white font-medium rounded-md text-center hover:bg-opacity-90 transition-all"
                    :style="{ backgroundColor: props.preferredCategory.color }">
                    Discover AP3X
                </a>
                <a href="https://apexfusion.org/ap3x-delegation" target="_blank"
                    class="px-6 py-3 border text-white font-medium rounded-md text-center transition-all"
                    :style="{ borderColor: props.preferredCategory.color }"
                    @mouseover="$event.target.style.backgroundColor = props.preferredCategory.color"
                    @mouseleave="$event.target.style.backgroundColor = 'transparent'">
                    Stake AP3X
                </a>
            </div>
        </div>
    </div>
</template>