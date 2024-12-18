<template>
    <div v-if="props.background">
        <div v-if="props.size !== 422" :style="avatarContainerStyle" class="avatar-container">
            <img :src="avatarUrl" alt="Avatar" :class="imageClass"/>
        </div>
        <img
            v-else
            :src="avatarUrl"
            alt="Avatar"
            :class="imageClass"
            :style="shadowStyle"
        />
    </div>
    <div v-else>
        <img
            :src="avatarUrl"
            alt="Avatar"
            :style="{width: `${props.size}px`}"
        />
    </div>
</template>

<script setup>
import {ref, computed} from 'vue';
import {usePage} from '@inertiajs/vue3';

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
    },
    background: {
        type: Boolean,
        default: true
    }
});

const page = usePage();
const repScoreCategories = ref(page.props.repScoreCategories);

const categoryData = computed(() => {
    const numericCategoryId = Number(props.categoryId);
    return repScoreCategories.value.find(category => category.id === numericCategoryId);
});

// Conversion mapping based on avatar sizes
const conversionSizes = {
    30: '30px',
    40: '40px',
    146: '146px',
    180: '180px',
    240: '240px',
    400: '400px',
    422: '422px',
};

const avatarUrl = computed(() => {
    if (!categoryData.value) return null;
    const {avatarUrls} = categoryData.value;

    if (!avatarUrls) return null;


    // Determine the conversion size based on props.size, defaulting to 'original' if not found
    const conversionKey = conversionSizes[props.size] || 'original';

    if (props.score === null || props.score === undefined) {
        return avatarUrls.default?.[conversionKey] || null;
    }
    // Determine avatar range based on score
    const rangeKey = props.score >= 1 && props.score <= 2
        ? '1_2'
        : props.score >= 3 && props.score <= 4
            ? '3_4'
            : props.score >= 5 && props.score <= 6
                ? '5_6'
                : props.score >= 7 && props.score <= 8
                    ? '7_8'
                    : '9_10';

    console.log(rangeKey, conversionKey);
    // Access the avatar URL based on the range and conversion size, with fallbacks
    return avatarUrls[rangeKey]?.[conversionKey] || avatarUrls[rangeKey]?.original || avatarUrls.default || null;
});

// Style for avatar container with optional gradient
const avatarContainerStyle = computed(() => {
    if (props.size === 422) return null;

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

// Conditionally apply drop shadow if size is 422px
const shadowStyle = computed(() => {
    if (props.size === 422 && categoryData.value) {
        return {
            filter: `drop-shadow(0 -20px 30px rgba(${categoryData.value.color_rgb}, 0.49))`,
            position: 'absolute',
            right: '0',
            bottom: '0',
            zIndex: '0',
            width: '422px',
        };
    }
    return {};
});

const imageClass = computed(() => {
    let paddingClass = '';

    if (props.size <= 100) {
        paddingClass = 'pt-4'; // 1rem
    } else if (props.size > 100 && props.size <= 240) {
        paddingClass = 'pt-20'; // 2rem
    } else {
        paddingClass = 'pt-24'; // 3rem
    }

    return `${paddingClass} object-cover w-full ${props.size === 422 ? 'w-[422px]' : ''}`;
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
