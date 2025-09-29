<template>
    <div class="flex flex-col items-center p-4 font-secondary">
        <div class="rounded-full bg-blue-900 p-4 mb-8">
            <LockIcon class="text-white " />
        </div>
      
        <h2 class="text-2xl font-semibold mb-4">Quest Locked</h2>
       
        <p class="text-center text-lg mb-4">This quest is temporarily locked for 24 hours following an failure in verification. Please try again later.</p>
    
        <!-- Optional user-facing reason coming from backend proofs.comment / lock_reason -->
        <div v-if="lockReason" class="bg-[#1D1D1D] px-4 py-2 mt-2 rounded-md border border-[#333] flex items-start w-full max-w-2xl">
            <AlertOctagonIcon class="text-red-500 mr-2 mt-0.5" />
            <div class="text-sm text-red-400 break-words">{{ lockReason }}</div>
        </div>

        <div class="bg-[#1D1D1D] px-4 py-2 rounded-md border border-[#333] flex items-center">
            <WatchIcon class="text-[#F5841F] mr-2" />
            
            <span class="text-lg font-mono">{{ formattedTimeRemaining }}</span>
        </div>

        <div class="bg-[#1D1D1D] px-4 py-2 mt-4 rounded-md border border-[#333] flex items-center">
            <AlertOctagonIcon class="text-red-500 mr-2 text-sm" />
            <span class="text-sm font-mono text-red-500">Verification Failed</span>
        </div>
    </div>
</template>

<script setup>
import { ref, computed, onMounted, onUnmounted } from 'vue';
import { WatchIcon, LockIcon, AlertOctagonIcon } from 'lucide-vue-next';

const props = defineProps({
    step: {
        type: Object,
        required: true
    }
});

const timeRemaining = ref('');
let timer = null;

const updateTimeRemaining = () => {
    const lockedAt = new Date(props.step.locked_at);
    const unlockTime = new Date(lockedAt.getTime() + 24 * 60 * 60 * 1000); // 24 hours after locked_at
    const now = new Date();
    const diff = unlockTime - now;

    if (diff <= 0) {
        timeRemaining.value = '00h 00m 00s';
        if (timer) clearInterval(timer);
        return;
    }

    const hours = Math.floor(diff / (1000 * 60 * 60));
    const minutes = Math.floor((diff % (1000 * 60 * 60)) / (1000 * 60));
    const seconds = Math.floor((diff % (1000 * 60)) / 1000);

    timeRemaining.value = `${String(hours).padStart(2, '0')}h ${String(minutes).padStart(2, '0')}m ${String(seconds).padStart(2, '0')}s`;
};

const formattedTimeRemaining = computed(() => timeRemaining.value);

// Prefer explicit lock_reason provided by API; fallback to proofs.comment
const lockReason = computed(() => {
    return props.step?.lock_reason || props.step?.proofs?.comment || '';
});

onMounted(() => {
    updateTimeRemaining();
    timer = setInterval(updateTimeRemaining, 1000);
});

onUnmounted(() => {
    if (timer) clearInterval(timer);
});

const closeModal = () => {
    window.dispatchEvent(new CustomEvent('close-modal'));
}
</script>

<style scoped>
/* Add any additional styles here if necessary */
</style>
