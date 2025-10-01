<template>
  <div class="p-4 sm:p-6 border-b border-[#333] bg-[#1D1D1D]">
    <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
      <div class="flex-1">
        <h1 class="text-2xl sm:text-3xl font-bold">Apex Fusion Network Quiz</h1>

        <div class="mt-3 flex flex-wrap gap-2 sm:gap-3">
          <!-- Soulbound Token Badge -->
          <div class="inline-flex items-center rounded-full border border-[#F5841F] bg-[#F5841F]/10 px-2 sm:px-3 py-1 text-xs sm:text-sm font-medium text-[#F5841F]">
            <svg xmlns="http://www.w3.org/2000/svg" class="mr-1 h-3 sm:h-4 w-3 sm:w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M20.42 4.58a5.4 5.4 0 0 0-7.65 0l-.77.78-.77-.78a5.4 5.4 0 0 0-7.65 0C1.46 6.7 1.33 10.28 4 13l8 8 8-8c2.67-2.72 2.54-6.3.42-8.42z"></path>
            </svg>
            Soulbound Token
          </div>

          <!-- Team Quest Badge -->
          <div v-if="isTeamQuest" class="inline-flex items-center rounded-full border border-blue-500 bg-blue-500/10 px-2 sm:px-3 py-1 text-xs sm:text-sm font-medium text-blue-400">
            <svg xmlns="http://www.w3.org/2000/svg" class="mr-1 h-3 sm:h-4 w-3 sm:w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
              <circle cx="9" cy="7" r="4"></circle>
              <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
              <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
            </svg>
            Team Quest
          </div>

          <!-- Category Badges -->
          <span class="bg-[#3A3A3A] text-white hover:bg-[#4A4A4A] text-xs px-2 py-1 rounded-full">Blockchain</span>
          <span class="bg-[#3A3A3A] text-white hover:bg-[#4A4A4A] text-xs px-2 py-1 rounded-full">Ethereum</span>
          <span class="bg-[#3A3A3A] text-white hover:bg-[#4A4A4A] text-xs px-2 py-1 rounded-full">Beginner</span>
        </div>

        <div class="mt-4 flex flex-wrap gap-3 text-xs sm:text-sm text-[#A0A0A0]">
          <div class="flex items-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="mr-1.5 h-3.5 w-3.5 text-[#F5841F]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
              <line x1="16" y1="2" x2="16" y2="6"></line>
              <line x1="8" y1="2" x2="8" y2="6"></line>
              <line x1="3" y1="10" x2="21" y2="10"></line>
            </svg>
            <span>Created: April 1, 2025</span>
          </div>
          <div class="flex items-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="mr-1.5 h-3.5 w-3.5 text-[#F5841F]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10"></circle>
              <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
            <span>Estimated time: 15 min</span>
          </div>
          <div class="flex items-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="mr-1.5 h-3.5 w-3.5 text-[#F5841F]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M20 7h-7.93a4 4 0 1 1-8.14 0H4"></path>
              <path d="M12 12v9"></path>
              <path d="M7.5 12l4.5 4.5 4.5-4.5"></path>
            </svg>
            <span>Total Reward: 50 points</span>
          </div>
          <div class="flex items-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="mr-1.5 h-3.5 w-3.5 text-red-500" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="10"></circle>
              <polyline points="12 6 12 12 16 14"></polyline>
            </svg>
            <span>Expires: May 15, 2025</span>
          </div>
        </div>
      </div>

      <!-- Quest Progress - Desktop -->
      <div class="hidden md:block w-48 lg:w-56">
        <div class="rounded-md bg-[#262626] p-3">
          <div class="mb-2 flex justify-between text-xs">
            <span>Completion</span>
            <span>{{ completionPercentage }}%</span>
          </div>
          <div class="h-1.5 w-full overflow-hidden rounded-full bg-[#3A3A3A]">
            <div
              class="h-full rounded-full bg-[#F5841F]"
              :style="{ width: `${completionPercentage}%` }"
            ></div>
          </div>

          <div class="mt-3 flex justify-between items-center text-xs">
            <span>Steps</span>
            <span class="font-medium">
              {{ completedSteps }}/{{ totalSteps }} completed
            </span>
          </div>
        </div>
      </div>

      <!-- Mobile Info Toggle -->
      <button
        @click="$emit('toggle-mobile-info')"
        class="md:hidden flex items-center justify-center p-2 rounded-md bg-[#262626] text-xs"
      >
        <svg xmlns="http://www.w3.org/2000/svg" class="mr-1.5 h-4 w-4" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <circle cx="12" cy="12" r="10"></circle>
          <line x1="12" y1="16" x2="12" y2="12"></line>
          <line x1="12" y1="8" x2="12.01" y2="8"></line>
        </svg>
        {{ showMobileInfo ? "Hide Details" : "Quest Details" }}
      </button>
    </div>

    <!-- Mobile Quest Info (collapsible) -->
    <div v-if="showMobileInfo" class="mt-4 md:hidden p-3 rounded-md bg-[#262626]/50 border border-[#333] text-sm">
      <p class="text-[#E0E0E0]">
        This quest will test your knowledge about the Apex Fusion network and its key features. Learn about
        how the network enables seamless integration of Ethereum Virtual Machine (EVM)-based decentralized
        applications and services.
      </p>

      <div class="mt-3 rounded-md bg-[#262626] p-3">
        <div class="mb-2 flex justify-between text-xs">
          <span>Completion</span>
          <span>{{ completionPercentage }}%</span>
        </div>
        <div class="h-1.5 w-full overflow-hidden rounded-full bg-[#3A3A3A]">
          <div
            class="h-full rounded-full bg-[#F5841F]"
            :style="{ width: `${completionPercentage}%` }"
          ></div>
        </div>
      </div>

      <!-- Category Points - Mobile -->
      <div class="mt-3">
        <h3 class="text-xs font-medium mb-2">Points by Category:</h3>
        <div class="space-y-2">
          <div
            v-for="category in categories"
            :key="category.name"
            class="flex items-center justify-between bg-[#262626] rounded-md p-2"
          >
            <div class="flex items-center">
              <component :is="getCategoryIcon(category.icon)" class="h-3.5 w-3.5 mr-1.5 text-[#F5841F]" />
              <span class="text-xs">{{ category.name }}</span>
            </div>
            <span class="text-xs font-medium">+{{ category.points }} pts</span>
          </div>
        </div>
      </div>

      <!-- Badge Preview - Mobile -->
      <div class="mt-3 flex items-center justify-between">
        <h3 class="text-xs font-medium">Badge Reward:</h3>
        <div class="flex items-center bg-[#262626] rounded-full px-2 py-1">
          <div class="h-5 w-5 mr-1.5 relative">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-[#F5841F]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M20.42 4.58a5.4 5.4 0 0 0-7.65 0l-.77.78-.77-.78a5.4 5.4 0 0 0-7.65 0C1.46 6.7 1.33 10.28 4 13l8 8 8-8c2.67-2.72 2.54-6.3.42-8.42z"></path>
            </svg>
            <svg xmlns="http://www.w3.org/2000/svg" class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 h-2.5 w-2.5 text-white" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
            </svg>
          </div>
          <span class="text-xs">Apex Explorer</span>
        </div>
      </div>
    </div>
  </div>
</template>

<script setup>
import { h } from 'vue';

const props = defineProps({
  isTeamQuest: {
    type: Boolean,
    default: false
  },
  completionPercentage: {
    type: Number,
    default: 0
  },
  completedSteps: {
    type: Number,
    default: 0
  },
  totalSteps: {
    type: Number,
    default: 0
  },
  showMobileInfo: {
    type: Boolean,
    default: false
  },
  categories: {
    type: Array,
    default: () => []
  }
});

defineEmits(['toggle-mobile-info']);

// Helper function to render the correct icon component
const getCategoryIcon = (iconName) => {
  // This is a simplified version - in a real app, you'd import and use actual icon components
  return h('svg', {
    xmlns: "http://www.w3.org/2000/svg",
    class: "h-3.5 w-3.5 mr-1.5 text-[#F5841F]",
    viewBox: "0 0 24 24",
    fill: "none",
    stroke: "currentColor",
    'stroke-width': "2",
    'stroke-linecap': "round",
    'stroke-linejoin': "round"
  }, [
    // Different paths based on icon name
    iconName === 'shield' ? h('path', { d: "M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z" }) :
    iconName === 'award' ? h('circle', { cx: "12", cy: "8", r: "7" }) :
    iconName === 'users' ? h('path', { d: "M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2" }) :
    h('circle', { cx: "12", cy: "12", r: "10" }) // Default
  ]);
};
</script>

