<script setup>
import Pagination from './Pagination.vue';
import AchievementRowMobile from './AchievementRowMobile.vue';
import { defineProps } from 'vue';
import { formatDate } from '@/utils/formatTimestamp';

const props = defineProps({
  achievements: {
    type: Array,
    required: true,
    default: () => [],
  },
});
</script>

<template>
  <div class="mx-auto max-w-[1120px] rounded-sm min-h-[65vh] flex flex-col justify-between">
    <div class="bg-[#1B1B1B] shadow-lg overflow-hidden">
      <div v-if="achievements.length === 0" class="text-white text-center py-8">
        No results found
      </div>
      
      <template v-else>
        <!-- Achievement Rows -->
        <AchievementRowMobile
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
