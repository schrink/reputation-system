<script setup>
import Pagination from './Pagination.vue';
import AchievementRowMobile from './AchievementRowMobile.vue';
import { defineProps } from 'vue';

const props = defineProps({
  completed_quests: {
    type: Array,
    required: true,
    default: () => [],
  },
  pagination_data:{
    type: Object,
    required: true
  }
});
</script>

<template>
  <div class="mx-auto max-w-[1120px] rounded-sm min-h-[65vh] flex flex-col justify-between">
    <div class="bg-[#1B1B1B] shadow-lg overflow-hidden">
      <div v-if="completed_quests.length === 0" class="text-white text-center py-8">
        No results found
      </div>
      
      <!-- Achievement Rows -->
      <template v-else>
        <AchievementRowMobile v-for="quest in completed_quests" :key="quest.quest_id" :quest="quest"/>
      </template>
    </div>
    <Pagination 
      :total-pages="props.pagination_data.totalPages"
      :current-page="props.pagination_data.currentPage"
      :per-page="props.pagination_data.perPage"
    />
  </div>
</template>
