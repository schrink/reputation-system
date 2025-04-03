<template>
    <div class="flex flex-col items-center p-4 font-secondary">
        <div class="rounded-full bg-yellow-500 p-4 mb-8">
            <HourglassIcon class="text-white" />
        </div>
      
        <h2 class="text-2xl font-semibold mb-4">Verification Pending</h2>
       
        <p class="text-center text-lg mb-4">Your quest submission is currently being verified. Please check back later to see your results.</p>
    
        <div class="bg-[#1D1D1D] px-4 py-2 mt-4 rounded-md border border-[#333] flex items-center">
            <HourglassIcon class="text-amber-500 mr-2" />
            <span class="text-sm font-mono text-amber-500">Awaiting Verification</span>
        </div>
    </div>
</template>

<script setup>
import { ClockIcon, HourglassIcon } from 'lucide-vue-next';

const props = defineProps({
    step: {
        type: Object,
        required: true
    }
});
</script>

<style scoped>
/* Add any additional styles here if necessary */
</style>
