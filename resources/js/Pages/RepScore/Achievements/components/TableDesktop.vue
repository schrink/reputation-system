<script setup>
import AchievementRow from './AchievementRow.vue';
import Pagination from './Pagination.vue';
import { formatDate } from '@/utils/formatTimestamp';

import { defineProps } from 'vue';

const props = defineProps({
  achievements: {
    type: Array,
    required: true,
    default: () => [],
  },
});
</script>

<template>
  <div class="rounded-sm min-h-[65vh] flex flex-col justify-between w-full">
    <div class="bg-[#1B1B1B] shadow-lg overflow-hidden">
      <!-- Table Header -->
      <div class="grid grid-cols-12 py-4 bg-[#313131] text-white font-600">
        <div class="col-span-2 text-[10px] flex items-center px-4">BADGE ID</div>
        <div class="col-span-2 text-[10px] flex items-center px-4">BADGE TYPE</div>
        <div class="col-span-2 text-[10px] flex items-center px-4">ACTIVITY POINTS</div>
        <div class="col-span-2 text-[10px] flex items-center px-4">CATEGORY POINTS</div>
        <div class="col-span-2 text-[10px] flex items-center justify-center px-4">COMPLETED ON</div>
        <div class="col-span-2 text-[10px] flex justify-center items-center px-4">TOTAL</div>
      </div>

      <div class="w-full h-[10px]"></div>
      
      <div v-if="achievements.length === 0" class="text-white text-center py-8">
        No results found
      </div>
      
      <!-- Achievement Rows -->
      <template v-else>
        <AchievementRow
          v-for="achievement in achievements"
          :key="achievement.id"
          :imageSrc="achievement.badge?.image_urls['small'] ?? ''"
          :id="achievement.id"
          :badgeType="achievement.badge_type"
          :activityPoints="achievement.activityPoints"
          :categoryPoints="achievement.categoryPoints"
          :completedOn="formatDate(achievement.created_at)"
          :totalPoints="''"
          :isPartnerQuest="false"
          :partnerName="undefined"
        />
      </template>
    </div>
    <Pagination/>
  </div>
</template>
