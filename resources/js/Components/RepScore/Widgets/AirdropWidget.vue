<script setup>
import { computed } from 'vue';

import airdropBackground from "../../../../assets/rep-score/airdrop/airdrop-popup.png"


// const props = defineProps({
//     preferredCategory: Object,
// });

</script>

<template>
    <div class="min-h-[306px] bg-[#000000] relative p-4 sm:p-6 border border-[#353535] rounded-md overflow-hidden h-full">
        <!-- Background Overlay with Bokeh Effect -->
        <div class="bg-overlay-bokeh" :style="{backgroundImage: `url('${airdropBackground}')`}"></div>

        <!-- Content Container -->
        <div class="relative z-10 max-w-[380px] flex flex-col justify-between h-full py-4">
            <div>
                <!-- Headline -->
                <h3 class="text-[28px] font-bold w-[50%] sm:w-[unset] text-white leading-[32px]">
                    Celebrate Your Journey with Repdrop
                </h3>

                <!-- Subheadline -->
                <p class="text-[14px] text-white/90 mt-[12px]">
                    We're introducing Repdrop to honour and celebrate the <span class="text-[#F25041] font-semibold">top contributors</span> in our community.
                    Whether you're climbing the monthly leaderboards or setting all-time records, your dedication and impact are recognised with meaningful appreciation in <span class="text-[#F25041] font-semibold">cAP3X</span>.
                </p>
            </div>

            <!-- CTA Buttons -->
            <div class="mt-8">
                <a :href="route('rep.airdrop')"
                    class="px-6 py-3 text-white font-medium rounded-md text-center hover:bg-opacity-90 transition-all"
                    :style="{ backgroundColor: '#F25041' }">
                    How it works
                </a>
            </div>
        </div>
        
        <!-- Custom blur -->
        <div class="w-[574px] h-[574px] custom-blur relative"></div>
    </div>
</template>
<style scoped>
.custom-blur {
    border-radius: 574px;
    background: linear-gradient(180deg, rgba(27, 27, 27, 0.70) 16.92%, rgba(252, 0, 0, 0.70) 80.77%);
    filter: blur(23px);
    opacity: 0.6;
    filter: blur(23px);
    position: absolute;
    bottom: -287px;
    right: -287px;
    z-index: 20;
}

.bg-overlay-bokeh {
    position: absolute;
    inset: 0;
    background-size: contain;
    background-repeat: no-repeat;
    background-position: right;
}

@media (max-width: 640px) {
    .custom-blur {
        width: 300px;
        height: 300px;
        border-radius: 300px;
        top: -150px;
        right: -150px;
        opacity: 0.3;
    }
    .bg-overlay-bokeh {
        background-size: 42%;
        background-position: top right;
    }
}
</style>