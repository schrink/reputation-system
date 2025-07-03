<script setup>
import Pagination from './Pagination.vue';
import AchievementRowMobile from './AchievementRowMobile.vue';
import { defineProps, ref } from 'vue';

const props = defineProps({
  completed_quests: {
    type: Array,
    required: true,
    default: () => [],
  },
  pagination_data:{
    type: Object,
    required: true
  },
  orderBy:{
    type:String,
    required: true,
    validator: (value) => {
      return value === 'asc' || value === 'desc';
    }
  }
});

defineEmits(['update-order-by'])

</script>

<template>
  <div class="mx-auto max-w-[1120px] rounded-sm min-h-[65vh] flex flex-col justify-between w-full">
    
    <div>
      <!-- Sort By box -->
      <div class="flex items-center justify-end space-x-2 w-full mb-4">
          <span class="text-sm text-gray-300">Sort by</span>
          <select @change="(e)=> $emit('update-order-by', e.target.value)"
              class="bg-background_rep text-white rounded p-2 pr-8">
              <option :selected="props.orderBy === 'desc'" value="desc">
                  Most Recent
              </option>
              <option :selected="props.orderBy === 'asc'" value="asc">
                  Least Recent
              </option>
          </select>
      </div>

      <!-- Table content -->
      <div class="bg-[#1B1B1B] shadow-lg overflow-hidden">
        <div v-if="completed_quests.length === 0" class="text-white text-center py-8">
          No results found
        </div>
        
        <!-- Achievement Rows -->
        <template v-else>
          <AchievementRowMobile v-for="quest in completed_quests" :key="quest.quest_id" :quest="quest"/>
        </template>
      </div>
    </div>
    <Pagination 
      :total-pages="props.pagination_data.totalPages"
      :current-page="props.pagination_data.currentPage"
      :per-page="props.pagination_data.perPage"
    />
  </div>
</template>
