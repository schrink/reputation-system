<template>
    <div
        class="progress-bar-container"
        :style="{ backgroundColor: transparentizeColor(color, 0.2)
     }"
    >
        <div
            class="progress-bar"
            :style="{ width: progressWidth + '%', backgroundColor: color, boxShadow: `0 0 10px ${color}` }"
        ></div>
    </div>
</template>

<script setup>
import {ref, watch, onMounted} from 'vue';

const props = defineProps({
    level: {
        type: Number,
        required: true,
    },
    maxLevel: {
        type: Number,
        required: true,
    },
    color: {
        type: String,
        default: '#ff3d00',
    },
});

const progressWidth = ref(0);

const calculateProgress = () => {
    return (props.level / props.maxLevel) * 100;
};

// Function to apply opacity to the color
const transparentizeColor = (color, opacity) => {
    const [r, g, b] = color
        .replace(/^#/, '')
        .match(/.{2}/g)
        .map((x) => parseInt(x, 16));
    return `rgba(${r}, ${g}, ${b}, ${opacity})`;
};

onMounted(() => {
    // Delay to allow animation from 0
    setTimeout(() => {
        progressWidth.value = calculateProgress();
    }, 600); // Adjust the delay as needed
});

watch(
    () => props.level,
    () => {
        progressWidth.value = calculateProgress();
    }
);
</script>

<style scoped>
.progress-bar-container {
    width: 100%;
    height: 8px;
    border-radius: 4px;

}

.progress-bar {
    height: 100%;
    transition: width 0.8s ease-in-out; /* Adjust the duration as needed */
    border-radius: 4px;
}
</style>
