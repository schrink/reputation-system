<template>
    <div v-if="props.background">
        <div v-if="props.size !== 422" :style="avatarContainerStyle" class="avatar-container">
            <img :fetchpriority="props.fetchpriority" :src="avatarUrl" alt="Avatar" :class="imageClass"/>
        </div>
        <img
            v-else
            :fetchpriority="props.fetchpriority"
            :src="avatarUrl"
            alt="Avatar"
            :class="imageClass"
            :style="shadowStyle"
        />
    </div>
    <div v-else>
        <img
            :fetchpriority="props.fetchpriority"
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
        type: [Number, String, null],
        required: false,
        default: null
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
    },
    fetchpriority: {
        type: String,
        validate:{
            validator: (value) => ['high', 'low', 'auto'].includes(value)
        },
        default:'auto'
    }
});

const page = usePage();
const repScoreCategories = ref(page.props.repScoreCategories);

const categoryData = computed(() => {
    // Handle null/undefined categoryId
    if (props.categoryId === null || props.categoryId === undefined) {
        // Return default category (first one or a fallback)
        return repScoreCategories.value?.[0] || {
            id: 1,
            name: 'Default',
            color: '#6366f1',
            color_rgb: '99, 102, 241'
        };
    }
    
    const numericCategoryId = Number(props.categoryId);
    const category = repScoreCategories.value?.find(category => category.id === numericCategoryId);
    
    // Return found category or default
    return category || repScoreCategories.value?.[0] || {
        id: 1,
        name: 'Default',
        color: '#6366f1',
        color_rgb: '99, 102, 241'
    };
});

// Conversion mapping based on avatar sizes
const conversionSizes = {
    24: '24px',
    30: '30px',
    40: '40px',
    146: '146px',
    180: '180px',
    240: '240px',
    400: '400px',
    422: '422px',
};

const avatarUrl = computed(() => {
    const {avatarUrls} = categoryData.value;

    if (!avatarUrls) return null;

    // Determine the conversion size based on props.size, defaulting to 'original' if not found
    const conversionKey = conversionSizes[props.size] || 'original';

    const score = props.score;
    let rangeKey;

    if (score >= 1 && score < 3) {
        rangeKey = '1_2';
    } else if (score >= 3 && score < 5) {
        rangeKey = '3_4';
    } else if (score >= 5 && score < 7) {
        rangeKey = '5_6';
    } else if (score >= 7 && score < 9) {
        rangeKey = '7_8';
    } else if (score >= 9 && score <= 10) {
        rangeKey = '9_10';
    } else {
        rangeKey = '1_2';
    }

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
            ? `linear-gradient(to bottom, rgb(27,27,27) 50%, rgb(${Math.floor(categoryData.value.color_rgb.split(',')[0]/3)}, ${Math.floor(categoryData.value.color_rgb.split(',')[1]/3)}, ${Math.floor(categoryData.value.color_rgb.split(',')[2]/3)}) 80%)`
            : defaultColor
    };
});

// Conditionally apply drop shadow if size is 422px
const shadowStyle = computed(() => {
    if (props.size === 422 && categoryData.value) {
        return {
            // filter: `drop-shadow(0 -20px 30px rgba(${categoryData.value.color_rgb}, 0.49))`,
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
