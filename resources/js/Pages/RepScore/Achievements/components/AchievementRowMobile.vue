<template>
    <div class="border-b border-[#303030]">
        <div
            class="bg-[#1B1B1B] text-white cursor-pointer select-none relative px-6 py-6 flex items-center justify-between"
            @click="isOpen = !isOpen"
        >
            <!-- Left: Badge, ID, Badge Type -->
            <div class="flex items-start sm:items-center">
                <img :src="imageSrc" alt="Badge Image" :class="[
                'w-[80px] h-[80px] mr-4',
                isPartnerQuest ? 'rounded-sm' : 'rounded-full'
                ]">
                <div class="flex flex-col justify-center">  
                    <span v-if="props.isPartnerQuest && props.partnerName" class="text-[#F25041]">{{ props.partnerName }}</span>
                    <span class="text-[20px] font-normal">#{{ id }}</span>
                    <span class="px-3 py-1 bg-[#313131] rounded-md text-[10px] mt-2 w-max uppercase">{{ badgeType }}</span>
                    <div class="mt-1 sm:hidden">
                        <span class="px-3 py-1 bg-[#313131] rounded-md text-[10px] font-600">{{ totalPoints }} pt</span>
                    </div>
                </div>
            </div>
            <!-- Right: Points and Chevron -->
            <div class="flex items-center space-x-4">
                <span class="hidden sm:block px-3 py-1 bg-[#313131] rounded-md text-[12px] font-600">{{ totalPoints }} pt</span>
                <svg :class="['w-7 h-7 transition-transform', isOpen ? 'rotate-180' : '']" fill="none" stroke="#A1B3A0" stroke-width="3" viewBox="0 0 24 24">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M19 9l-7 7-7-7" />
                </svg>
            </div>
        </div>
        <!-- Expanded details -->
        <transition name="fade">
            <div v-if="isOpen" class="bg-[#1B1B1B] px-6 pb-6">
                <div class="mt-4">
                    <div v-for="(activity, index) in activityPoints" :key="'a'+index" class="flex justify-between items-center mb-2">
                        <span class="text-[13px]">{{ activity.name }}</span>
                        <span :class="activity.multiplier == 1 ? 'text-[#F25041]' : 'text-[#A1B3A0]'" class="ml-2 px-4 py-2 bg-[#313131] rounded-md text-[13px] font-600">x{{ activity.multiplier }}</span>
                    </div>
                </div>
                <div class="mt-4">
                    <div v-for="(category, index) in categoryPoints" :key="'c'+index" class="flex items-center mb-2">
                        <img :src="category.image" alt="Category Image" class="w-8 h-8 rounded-full mr-3">
                        <span class="text-[13px] mr-2">{{ category.name }}</span>
                        <span :class="category.points.includes('150') ? 'text-[#F25041]' : 'text-[#A1B3A0]'" class="ml-auto px-4 py-2 bg-[#313131] rounded-md text-[13px] font-600">{{ category.points }}</span>
                    </div>
                </div>
                <div class="flex justify-between items-center mt-6">
                    <span class="text-[13px]">Total</span>
                    <span class="px-4 py-2 bg-[#313131] rounded-md text-[13px] font-600">{{ totalPoints }} pt</span>
                </div>
                <div class="flex justify-between items-center mt-2">
                    <span class="text-[13px]">Completed on:</span>
                    <span class="text-[13px]">{{ completedOn }}</span>
                </div>
                <!-- @todo sort this out, create the view for this item -->
                <a :href="`/questInfo/${id}`" class="w-full block text-center mt-8 border border-[#F25041] text-white py-3 rounded-md text-lg hover:bg-[#F25041] transition-colors">See quest details</a>
            </div>
        </transition>
    </div>
</template>

<script setup>
import { ref, defineProps } from 'vue';

const isOpen = ref(false);

const props = defineProps({
    imageSrc: {
        type: String,
        required: true,
    },
    isPartnerQuest: {
        type: Boolean,
        default: false,
    },
    partnerName: {
        type: String,
        default: undefined,
    },
    id: {
        type: [String, Number],
        required: true,
    },
    badgeType: {
        type: String,
        required: true,
    },
    activityPoints: {
        type: Array,
        required: true,
        default: () => [],
    },
    categoryPoints: {
        type: Array,
        required: true,
        default: () => [],
    },
    completedOn: {
        type: String,
        required: true,
    },
    totalPoints: {
        type: [String, Number],
        required: true,
    },
});
</script>

<style scoped>
.fade-enter-active, .fade-leave-active {
    transition: opacity 0.3s;
}

.fade-enter-from, .fade-leave-to {
    opacity: 0;
}
</style> 