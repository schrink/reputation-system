<script setup>
import AchievementRow from './AchievementRow.vue';
import Pagination from './Pagination/PaginationDesktop.vue';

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
  },
  orderBy:{
    type:String,
    required: true,
    validator: (value) => {
      return value === 'asc' || value === 'desc';
    }
  },
  badgeFilterBy:{
    type:String,
    required: true,
    validator: (value) => {
      return value === 'all' || value === 'badge' || value === 'nft';
    }
  }
});

defineEmits(['update-order-by','update-filter-by'])

// not implemented yet // @todo implement when partner quests are implemented
const partnerQuestsShown = false;

</script>

<template>
  <div class="w-full">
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

    <!-- Button tab switcher -->
    <div class="space-x-4 mb-2">
        <button :class="badgeFilterBy === 'all' && 'border-b border-red-500'" @click="()=>$emit('update-filter-by','all')">All</button>
        <button :class="badgeFilterBy === 'badge' && 'border-b border-red-500'" @click="()=>$emit('update-filter-by','badge')">Badges</button>
        <button :class="badgeFilterBy === 'nft' && 'border-b border-red-500'" @click="()=>$emit('update-filter-by','nft')">NFTs</button>

        <!-- @todo implement this below -->
        <button :class="partnerQuestsShown && 'border-b border-red-500'" @click="()=>console.log('show partner quests')">Partner Quests</button> 
      </div>

    <!-- Table -->
    <div v-if="completed_quests.length > 0" class="rounded-sm min-h-[65vh] flex flex-col justify-between w-full">
      <div class="bg-[#1B1B1B] shadow-lg overflow-hidden">
        <!-- Table Header -->
        <div class="grid grid-cols-12 py-4 bg-[#313131] text-white font-600">
          <div class="col-span-2 text-[10px] flex items-center px-4">BADGE ID</div>
          <div class="col-span-2 text-[10px] flex items-center px-4">BADGE TYPE</div>
          <div class="col-span-2 text-[10px] flex items-center px-4">CATEGORY & POINTS</div>
          <div class="col-span-2 text-[10px] flex items-center px-4">ACTIVITY & MULTIPLIER</div>
          <div class="col-span-2 text-[10px] flex items-center justify-center px-4">COMPLETED ON</div>
          <div class="col-span-2 text-[10px] flex justify-center items-center px-4">TOTAL</div>
        </div>
  
        <div class="w-full h-[10px]"></div>
        
        <div v-if="completed_quests.length === 0" class="text-white text-center py-8">
          No results found
        </div>
        
        <!-- Achievement Rows -->
        <template v-else>
          <AchievementRow v-for="quest in completed_quests" :key="quest.quest_id" :quest="quest"
          />
        </template>
      </div>
  
      <Pagination 
        :total-pages="props.pagination_data.totalPages"
        :current-page="props.pagination_data.currentPage"
        :per-page="props.pagination_data.perPage"
      />
    </div>
  </div>
</template>
