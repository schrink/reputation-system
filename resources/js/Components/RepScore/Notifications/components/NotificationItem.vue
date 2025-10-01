<template>
    <div class="notification bg-[#262626] text-white p-4 rounded-lg shadow-lg" :data-unread="unread">
        <div class="flex items-center space-x-2">
            <!-- Avatar -->
            <template v-if="displayType === 'avatar'">
                <Avatar :size="30" :categoryId="categoryId" :score="score"/>
            </template>
            <template v-else>
                <div class="w-[30px] h-[30px]">
                    <img class="w-full h-full object-cover" :src="selectedImage" alt="Notification Icon">
                </div>
            </template>

            <!-- Title -->
            <h3 class="text-[16px] font-medium flex-1">{{ title }} </h3>

            <!-- Time & Indicator -->
            <div class="flex items-center space-x-1.5">
                <span class="text-[10px] text-gray-400 block">{{ timePassed }}</span>
                <div v-if="unread" class="w-[8px] h-[8px] bg-[#F25041] rounded-full"></div>
            </div>
        </div>

        <!-- Message -->
        <p class="mt-2 text-[12px] text-[#A1B3A0]">{{ message }}</p>

        <!-- CTA Button -->
        <Link v-if="ctaUrl" :href="ctaUrl" class="mt-3 text-primary text-[12px] hover:text-rep_primary font-normal focus:outline-none transition-all">
            {{ ctaText }}
        </Link>
    </div>
</template>

<script setup>
import Avatar from '@/Components/RepScore/Avatar.vue';
import success from '../../../../../assets/rep-score/notifications/success.svg';
import error from '../../../../../assets/rep-score/notifications/error.svg';
import warning from '../../../../../assets/rep-score/notifications/warning.svg';
import info from '../../../../../assets/rep-score/notifications/info.svg';
import reward from '../../../../../assets/rep-score/notifications/reward.svg';
import {computed} from 'vue';
import {Link} from '@inertiajs/vue3';

const props = defineProps({
    id: String,
    title: String,
    message: String,
    imageSrc: String,
    ctaText: String,
    ctaUrl: String,
    timePassed: String,
    unread: Boolean,
    categoryId: {
        type: [Number, String],
        default: 1,
    },
    score: Number,
    displayType: {
        type: String,
        default: 'image', // Can be 'avatar' or 'image'
    },
    imageType: {
        type: String,
        default: 'success', // Can be 'success', 'info', 'error', 'warning', 'reward' or a custom URL
    },
    imageUrl: String,
});

const selectedImage = computed(() => {
    if (props.imageUrl) return props.imageUrl; // Use custom URL if provided

    const imageMap = {success, error, warning, info, reward};
    return imageMap[props.imageType] || success; // Default to success if invalid type
});
</script>
