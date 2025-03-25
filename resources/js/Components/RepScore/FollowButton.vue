<script setup>
import { ref } from 'vue';
import axios from 'axios';

const props = defineProps({
    userId: {
        type: Number,
        required: true,
    },
    initialIsFollowed: {
        type: Boolean,
        default: false,
    },
    classes: {
        type: String,
        required: false
    }
});

const isFollowed = ref(props.initialIsFollowed);

const toggleFollow = async () => {
    try {
        const response = await axios.post(`/api/users/${props.userId}/follow`);
        isFollowed.value = response.data.followed;
    } catch (error) {
        console.error("Error toggling follow state:", error);
    }
};
</script>

<template>
    <button
        @click="toggleFollow"
        :class="[
            'block border-2 border-[#F25041] md:hover:bg-[#F25041] transition rounded-md w-full text-center text-[15px] p-3',
            {'bg-[#F25041]': !isFollowed},
            {[props.classes]:classes}
        ]"
    >
        <span v-if="isFollowed">Following</span>
        <span v-else class="flex items-center justify-center">
            <svg width="21" height="20" viewBox="0 0 21 20" fill="none" xmlns="http://www.w3.org/2000/svg">
                <g clip-path="url(#clip0_3428_2064)">
                    <path d="M7.99992 10C7.08325 10 6.29853 9.67365 5.64575 9.02087C4.99297 8.3681 4.66659 7.58337 4.66659 6.66671C4.66659 5.75004 4.99297 4.96532 5.64575 4.31254C6.29853 3.65976 7.08325 3.33337 7.99992 3.33337C8.91659 3.33337 9.70131 3.65976 10.3541 4.31254C11.0069 4.96532 11.3333 5.75004 11.3333 6.66671C11.3333 7.58337 11.0069 8.3681 10.3541 9.02087C9.70131 9.67365 8.91659 10 7.99992 10ZM1.33325 16.6667V14.3334C1.33325 13.8612 1.45478 13.4271 1.69784 13.0313C1.94089 12.6355 2.26381 12.3334 2.66659 12.125C3.5277 11.6945 4.4027 11.3716 5.29159 11.1563C6.18047 10.941 7.08325 10.8334 7.99992 10.8334C8.91659 10.8334 9.81936 10.941 10.7083 11.1563C11.5971 11.3716 12.4721 11.6945 13.3333 12.125C13.736 12.3334 14.0589 12.6355 14.302 13.0313C14.5451 13.4271 14.6666 13.8612 14.6666 14.3334V16.6667H1.33325Z" fill="white"/>
                    <path d="M15.9761 8.21427V10.7143H17.6427V8.21427H20.1427V6.54761H17.6427V4.04761H15.9761V6.54761H13.4761V8.21427H15.9761Z" fill="white"/>
                </g>
                <defs>
                    <clipPath id="clip0_3428_2064">
                        <rect width="20" height="20" fill="white" transform="translate(0.5)"/>
                    </clipPath>
                </defs>
            </svg>
            <span class="ml-1">Follow</span>
        </span>
    </button>
</template>
