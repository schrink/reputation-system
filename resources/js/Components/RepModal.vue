<template>
    <div v-if="isOpen" class="fixed inset-0 z-50 flex items-center justify-center font-secondary px-2 sm:px-4">
        <!-- Dark background -->
        <div
            v-if="hasOverlay"
            class="fixed inset-0 bg-[#1B1B1B] opacity-90"
            @click="closeModal">
        </div>

        <div
            class="relative bg-[#1B1B1B] px-4 py-6 sm:px-6 sm:py-8 md:px-8 md:py-10 rounded-lg shadow-lg z-10 text-white max-w-4xl border-2 border-transparent"
            :style="{
                    boxShadow: `0 -12px 54px -13px rgba(${glowColor}, 0.49)`,
                    backgroundImage: backgroundImage ? `url(${backgroundImage})` : 'none',
                    backgroundSize: 'cover',
                    backgroundPosition: 'center'
         }"
            style="background-clip: padding-box; position: relative;">

            <!-- Pseudo-element for the gradient border -->
            <div class="absolute inset-0 rounded-lg pointer-events-none"
                 style="border: 1px solid transparent;
                background: linear-gradient(180deg, #524D4D, rgba(105, 67, 68, 0.01)) border-box;
                mask-image: radial-gradient(white, black);
                border-radius: inherit; z-index: -1;">
                <div class="absolute inset-0 rounded-lg pointer-events-none bg-[#1B1B1B]"
                     style="border: 1px solid transparent;

                border-radius: inherit; z-index: -1;"></div>
            </div>

            <slot></slot>

            <button v-if="hasClose" class="absolute top-4 right-4 text-gray-400 rounded-full bg-[#262626]"
                    @click="closeModal">
                <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                    <path
                        d="M5.02179 16.2223L3.77734 14.9778L8.75512 10.0001L3.77734 5.02228L5.02179 3.77783L9.99957 8.75561L14.9773 3.77783L16.2218 5.02228L11.244 10.0001L16.2218 14.9778L14.9773 16.2223L9.99957 11.2445L5.02179 16.2223Z"
                        fill="white"/>
                </svg>

            </button>
        </div>
    </div>
</template>

<script setup>

import {usePage} from "@inertiajs/vue3";

const $page = usePage();
const reputationScoreCategory = $page.props.reputationScoreCategory;
const glowColor = reputationScoreCategory ? reputationScoreCategory.color_rgb : '242,80,65';
const props = defineProps({
    isOpen: {
        type: Boolean,
        required: true,
    },
    hasOverlay: {
        type: Boolean,
        default: true,
    },
    hasClose: {
        type: Boolean,
        default: true,
    },
    backgroundImage: {
        type: String,
        default: '',
    }
});

const emit = defineEmits(['close']);

const closeModal = () => {
    emit('close');
};
</script>

<style scoped>
/* Custom styles (optional) */
</style>
