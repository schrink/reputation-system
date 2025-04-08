<template>
  <div v-if="quest" class="visible xl:hidden p-4 sm:p-6 border-b border-[#333] bg-[#1D1D1D]/50">
    <div class="flex flex-col sm:flex-row items-center gap-4">
      <div class="flex-shrink-0">
        <div class="relative h-20 w-20 sm:h-24 sm:w-24">
          <div  class="absolute inset-0 flex items-center justify-center">
            <rep-badge-display :badge-data="quest.badge" size="medium"
            class="hover:scale-110 transition-transform"/>
          </div>
        </div>
      </div>
      
      <div class="flex-1 text-center sm:text-left">
        <h2 class="text-lg sm:text-xl font-medium text-white">Quest Reward</h2>
        <div class="mt-1 flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-3">
          <div class="inline-flex items-center justify-center sm:justify-start">
            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round" class="lucide lucide-shield h-4 w-4 mr-1.5 text-[#F5841F]"><path d="M20 13c0 5-3.5 7.5-7.66 8.95a1 1 0 0 1-.67-.01C7.5 20.5 4 18 4 13V6a1 1 0 0 1 1-1c2 0 4.5-1.2 6.24-2.72a1.17 1.17 0 0 1 1.52 0C14.51 3.81 17 5 19 5a1 1 0 0 1 1 1z"></path></svg>
            <span class="text-sm font-medium text-[#F5841F]">{{ quest.badge_name }}</span>
          </div>
          <span v-if="quest.badge_type === 'soulbound'" class="text-xs text-[#A0A0A0]">Soulbound Token • Non-transferable</span>
          <span v-else-if="quest.badge_type === 'nft'" class="text-xs text-[#A0A0A0]">NFT Token • Transferable</span>
          <span v-else class="text-xs text-[#A0A0A0]">Regular Badge</span>
        </div>
        <p class="mt-2 text-sm text-[#E0E0E0]">
          {{ quest.badge_description }}
        </p>
      </div>
      
      <div v-if="totalRewardPoints" class="hidden sm:block">
        <div class="flex flex-col items-end">
          <div class="text-sm font-medium text-white">Total Reward</div>
          <div class="text-xl font-bold text-[#F5841F]">{{ totalRewardPoints }} pts</div>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import RepBadgeDisplay from "@/Components/RepBadgeDisplay.vue";
import { computed } from 'vue';

const props = defineProps({
  quest: {
    type: Object,
    default: null
  },
  categories: {
        type: Array,
        default: () => []
    },

});

const totalRewardPoints = computed(() => {
    if (!props.quest?.activities || !props.quest.activities.length) {
        return 0;
    }
    return props.quest.activities.reduce((sum, activity) => sum + (activity.points || 0), 0);
});
</script> 