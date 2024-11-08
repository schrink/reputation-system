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
    <div class="px-6 py-4">
        <button
            @click="toggleFollow"
            :class="{
                'bg-rep_primary text-white': isFollowed,
                'text-rep_primary': !isFollowed,
            }"
            style="width:110px"
            class="px-4 py-1  rounded font-mono text-sm transition-colors hover:bg-rep_primary hover:text-white"
        >
            {{ isFollowed ? 'Following' : 'Follow' }}
        </button>
    </div>
</template>
