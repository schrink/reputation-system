<template>
  <div v-if="quest" class="visible xl:hidden p-4 sm:p-6 border-b border-[#333] bg-[#1D1D1D]/50">
    <div class="flex flex-col sm:flex-row items-center gap-4">
      <div class="flex-shrink-0">
        <div class="relative h-20 w-20 sm:h-24 sm:w-24">
          <div  class="absolute inset-0 flex items-center justify-center">

            <!-- conditionally display badge, or partenr logo for partner quest -->
            <img v-if="partner !== null" :src="'/storage/'+ partner.logo_image" alt="" class="w-20 h-20 rounded-sm overflow-hidden hover:scale-110 transition-transform">
            <rep-badge-display v-else :badge-data="quest.badge" size="medium" class="hover:scale-110 transition-transform"/>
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

    <!-- Partner information to be shown for if this is a partner quest -->
    <div v-if="partner !== null">
      <div class="p-4">
        <p class="text-[16px] font-semibold mb-2">{{ partner.name }}</p>
        <p class="text-[14px] mb-1">{{ partner.description }}</p>
        <a :href="partner.website" target="_blank" rel="noopener" class="text-[#F5841F] hover:opacity-80 break-all flex space-x-1 items-center justify-start cursor-pointer">
          <span>Visit website</span>
          <svg xmlns="http://www.w3.org/2000/svg" width="14" height="14" viewBox="0 0 14 14" fill="currentColor">
              <path d="M2.91667 12.25C2.59583 12.25 2.32118 12.1358 2.09271 11.9073C1.86424 11.6788 1.75 11.4042 1.75 11.0833V2.91667C1.75 2.59583 1.86424 2.32118 2.09271 2.09271C2.32118 1.86424 2.59583 1.75 2.91667 1.75H7V2.91667H2.91667V11.0833H11.0833V7H12.25V11.0833C12.25 11.4042 12.1358 11.6788 11.9073 11.9073C11.6788 12.1358 11.4042 12.25 11.0833 12.25H2.91667ZM5.65833 9.15833L4.84167 8.34167L10.2667 2.91667H8.16667V1.75H12.25V5.83333H11.0833V3.73333L5.65833 9.15833Z" fill="currentColor"/>
          </svg>
        </a>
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

const partner = props.quest.partner ?? null;

const totalRewardPoints = computed(() => {
    if (!props.quest?.activities || !props.quest.activities.length) {
        return 0;
    }
    return props.quest.activities.reduce((sum, activity) => sum + (activity.points || 0), 0);
});
</script> 