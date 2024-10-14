<template>
    <div class="flex items-center justify-start space-x-8">
        <div
            v-for="(step, index) in steps"
            :key="index"
            class="flex items-center space-x-2"
        >
            <div
                :class="[
                    'w-3 h-3 rounded-full',
                    currentStepIndex === index ? 'bg-red-500' : 'bg-gray-500',
                    currentStepIndex > index ? 'bg-green-500' : ''
                ]"
            ></div>
            <span
                :class="[
                    'text-sm font-semibold',
                    currentStepIndex === index ? 'text-red-500' : 'text-gray-400',
                    currentStepIndex > index ? 'text-green-500' : ''
                ]"
            >
                {{ step }}
            </span>
            <div
                v-if="index < steps.length - 1"
                class="w-12 h-[2px]"
                :class="[
                    currentStepIndex > index ? 'bg-green-500' : 'bg-gray-600'
                ]"
            ></div>
        </div>
    </div>
</template>

<script>
export default {
    props: {
        steps: {
            type: Array,
            required: true,
        },
        currentStepIndex: {
            type: Number,
            required: true,
        },
    },
};
</script>

<style scoped>
/* Add any additional styling you need here */
</style>
