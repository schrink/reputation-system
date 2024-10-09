<template>
    <div v-if="isOpen" class="fixed inset-0 z-50 flex items-center justify-center">
        <!-- Dark background -->
        <div
            v-if="hasOverlay"
            class="fixed inset-0 bg-background opacity-90"
            @click="closeModal">
        </div>

        <div
            class="relative bg-[#1B1B1B] p-8 py-12 rounded-lg shadow-lg z-10 text-white min-w-[620px] border-2 border-transparent"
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

            <button v-if="hasClose" class="absolute top-2 right-2 text-gray-400" @click="closeModal">✖</button>
        </div>
    </div>
</template>

<script setup>
import {ref} from 'vue';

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
});

const emit = defineEmits(['close']);

const closeModal = () => {
    emit('close');
};
</script>

<style scoped>
/* Custom styles (optional) */
</style>
