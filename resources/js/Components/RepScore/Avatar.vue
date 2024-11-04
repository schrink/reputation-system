<template>
    <div :style="avatarContainerStyle" class="avatar-container">
        <img :src="avatarUrl" alt="Avatar" :class="imageClass" />
    </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const props = defineProps({
    categoryId: {
        type: [Number, String],
        required: true
    },
    size: {
        type: Number,
        default: 147
    },
    score: {
        type: Number,
        default: null // Optional score to determine avatar range
    },
    gradient: {
        type: Boolean,
        default: false // Determines if gradient background should be used
    }
});

const page = usePage();
const repScoreCategories = ref(page.props.repScoreCategories);

const categoryData = computed(() => {
    const numericCategoryId = Number(props.categoryId);
    return repScoreCategories.value.find(category => category.id === numericCategoryId);
});

// Determine the appropriate avatar URL based on score, with fallbacks for missing properties
const avatarUrl = computed(() => {
    if (!categoryData.value) return null;
    const { avatarUrls } = categoryData.value;

    if (!avatarUrls) return null;

    // Set a fallback to the 'default' avatar if the specific range is missing
    if (props.score >= 1 && props.score <= 2) return avatarUrls['1_2'] || avatarUrls['default'];
    if (props.score >= 3 && props.score <= 4) return avatarUrls['3_4'] || avatarUrls['default'];
    if (props.score >= 5 && props.score <= 6) return avatarUrls['5_6'] || avatarUrls['default'];
    if (props.score >= 7 && props.score <= 8) return avatarUrls['7_8'] || avatarUrls['default'];
    return avatarUrls['9_10'] || avatarUrls['default'];
});

// Set the style for the avatar container with optional gradient
const avatarContainerStyle = computed(() => {
    const defaultColor = categoryData.value ? `rgb(${categoryData.value.color_rgb})` : '#000';
    return {
        width: `${props.size}px`,
        height: `${props.size}px`,
        borderRadius: '50%',
        position: 'relative',
        overflow: 'hidden',
        background: props.gradient
            ? `linear-gradient(to bottom, rgb(0,0,0), rgba(${categoryData.value.color_rgb}, 1))`
            : defaultColor
    };
});

// Dynamically apply padding based on gradient
const imageClass = computed(() => {
    return props.gradient ? 'pt-10 object-cover  w-full' : 'pt-4 object-cover w-full';
});
</script>

<style scoped>
.avatar-container {
    display: flex;
    align-items: center;
    justify-content: center;
    border-radius: 50%; /* Ensure container is circular */
}
</style>
