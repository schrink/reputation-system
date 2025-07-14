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
        <!-- <button :class="partnerQuestsShown && 'border-b border-red-500'" @click="()=>console.log('show partner quests')">Partner Quests</button>  -->
      </div>

    <!-- Table -->
    <div v-if="completed_quests.length > 0" class="rounded-sm min-h-[65vh] flex flex-col justify-between w-full">
      <div class="bg-[#1B1B1B] shadow-lg overflow-hidden">
        <!-- Table Header -->
        <div class="grid grid-cols-12 py-4 bg-[#313131] text-white font-600">
          <!-- column heading -->
          <div class="col-span-2 text-[10px] flex items-center px-4">QUEST ID</div>

          <!-- column heading -->
          <div class="col-span-2 text-[10px] flex items-center px-4">BADGE TYPE</div>

          <!-- column heading -->
          <div class="col-span-2 text-[10px] flex items-center px-4">CATEGORY & POINTS</div>
          
          <!-- column heading -->
          <div class="col-span-2 text-[10px] flex items-center justify-between px-4">
            <span>ACTIVITY & MULTIPLIER</span>
            <!-- floating vue tooltop -->
            <VTooltip :distance="4" :placement="'right-end'" :triggers="['hover', 'click']">
              <button class="text-[#fff] opacity-70 hover:text-opacity-70 transition duration-150 ease-in-out mt-1 cursor-pointer">
                  <svg width="20" height="20" viewBox="0 0 20 20" fill="none" xmlns="http://www.w3.org/2000/svg"><path d="M9 15H11V9H9V15ZM10 7C10.2833 7 10.5208 6.90417 10.7125 6.7125C10.9042 6.52083 11 6.28333 11 6C11 5.71667 10.9042 5.47917 10.7125 5.2875C10.5208 5.09583 10.2833 5 10 5C9.71667 5 9.47917 5.09583 9.2875 5.2875C9.09583 5.47917 9 5.71667 9 6C9 6.28333 9.09583 6.52083 9.2875 6.7125C9.47917 6.90417 9.71667 7 10 7ZM10 20C8.61667 20 7.31667 19.7375 6.1 19.2125C4.88333 18.6875 3.825 17.975 2.925 17.075C2.025 16.175 1.3125 15.1167 0.7875 13.9C0.2625 12.6833 0 11.3833 0 10C0 8.61667 0.2625 7.31667 0.7875 6.1C1.3125 4.88333 2.025 3.825 2.925 2.925C3.825 2.025 4.88333 1.3125 6.1 0.7875C7.31667 0.2625 8.61667 0 10 0C11.3833 0 12.6833 0.2625 13.9 0.7875C15.1167 1.3125 16.175 2.025 17.075 2.925C17.975 3.825 18.6875 4.88333 19.2125 6.1C19.7375 7.31667 20 8.61667 20 10C20 11.3833 19.7375 12.6833 19.2125 13.9C18.6875 15.1167 17.975 16.175 17.075 17.075C16.175 17.975 15.1167 18.6875 13.9 19.2125C12.6833 19.7375 11.3833 20 10 20ZM10 18C12.2333 18 14.125 17.225 15.675 15.675C17.225 14.125 18 12.2333 18 10C18 7.76667 17.225 5.875 15.675 4.325C14.125 2.775 12.2333 2 10 2C7.76667 2 5.875 2.775 4.325 4.325C2.775 5.875 2 7.76667 2 10C2 12.2333 2.775 14.125 4.325 15.675C5.875 17.225 7.76667 18 10 18Z" fill="currentColor"></path></svg>
              </button>
              <template #popper>
                  <div class="px-2 py-1 text-white text-center">
                    Activity Points = <br/>
                    Category Points x Multiplier
                  </div>
              </template>
            </VTooltip>
          </div>

          <!-- column heading -->
          <div class="col-span-2 text-[10px] flex items-center justify-center px-4">COMPLETED ON</div>

          <!-- column heading -->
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