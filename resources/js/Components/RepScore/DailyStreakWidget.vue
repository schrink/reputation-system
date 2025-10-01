<template>
    <div class="bg-[#1E1E1E] rounded-lg p-5 md:flex md:items-start md:justify-between gap-4">
      <!-- Left Column -->
      <div class="flex-1">
        <div class="flex items-center justify-between mb-2">
          <div class="flex items-center gap-2">
            <svg class="w-5 h-5 text-[#F25041]" xmlns="http://www.w3.org/2000/svg" fill="currentColor"
                 viewBox="0 0 24 24" :style="{color: categoryColor}">
              <path
                d="M12 2C11.5 2 11 2.19 10.59 2.59L2.59 10.59C1.8 11.37 1.8 12.63 2.59 13.41L10.59 21.41C11.37 22.2 12.63 22.2 13.41 21.41L21.41 13.41C22.2 12.63 22.2 11.37 21.41 10.59L13.41 2.59C13 2.19 12.5 2 12 2Z"/>
            </svg>
            <h2 class="text-white font-semibold text-base">Daily Streak</h2>
          </div>
          <div class="flex items-center gap-1 text-xs bg-[#2D2D2D] text-white px-2 py-0.5 rounded-full">
            <svg class="w-3.5 h-3.5 text-gray-400" xmlns="http://www.w3.org/2000/svg" fill="currentColor"
                 viewBox="0 0 24 24">
              <path
                d="M5 16L3 5L8.5 10L12 4L15.5 10L21 5L19 16H5ZM19 19C19 19.6 18.6 20 18 20H6C5.4 20 5 19.6 5 19V18H19V19Z"/>
            </svg>
            Longest: {{ longestStreak }} days
          </div>
        </div>
  
        <p class="text-rep_ash text-sm mb-4">
          {{ currentStreak === 0 ? 'Start your daily login streak to earn rewards!' : 'Log in daily to earn points and unlock bigger rewards!' }}
        </p>
  
        <div class="flex items-center justify-between mb-3">
          <div class="flex items-center gap-1 text-white text-sm font-medium">
            <svg class="w-4 h-4" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 24 24">
              <path
                d="M12 17.27L18.18 21L16.54 13.97L22 9.24L14.81 8.63L12 2L9.19 8.63L2 9.24L7.46 13.97L5.82 21L12 17.27Z"/>
            </svg>
            {{ currentStreak }} Day Streak
          </div>
          <span class="text-xs bg-[#2D2D2D] text-[#F25041] px-2 py-0.5 rounded-full" :style="{color: categoryColor}">{{ currentPoints }} points</span>
        </div>
  
        <div class="mb-6">
          <div class="flex justify-between text-sm mb-2">
            <span class="text-gray-400">
              {{ currentStreak === 0 ? 'Start your first streak' : `Progress to ${targetDays} day reward` }}
            </span>
            <span class="text-white">{{ progressDays }}/{{ targetDays }}</span>
          </div>
          <div class="h-2 bg-[#2D2D2D] rounded-full overflow-hidden">
            <div
              class="h-full bg-[#F25041] rounded-full shadow-[0_0_6px_1px_#f25041]"
              :style="{
                width: progressPercentage + '%' , 
                backgroundColor: categoryColor,
                boxShadow: '0 0 6px 1px ' + categoryColor,
              }"
            ></div>
          </div>
        </div>
      </div>
  
      <!-- Right Column -->
      <div class="flex flex-col gap-4 w-full md:w-48 mt-6 md:mt-0">
        <div class="grid grid-cols-2 gap-3">
          <div v-for="(reward, index) in widgetMilestones" :key="index"
               class="bg-[#2D2D2D] rounded-md p-2 text-center flex flex-col justify-center items-center">
            <div class="text-white text-sm font-medium">{{ reward.label }}</div>
            <div class="text-xs text-[#F25041] flex items-center gap-1" :style="{color: categoryColor}">
              <svg class="w-3 h-3" xmlns="http://www.w3.org/2000/svg" fill="currentColor" viewBox="0 0 24 24">
                <path
                  d="M21 18V19C21 20.1 20.1 21 19 21H5C3.9 21 3 20.1 3 19V5C3 3.9 3.9 3 5 3H19C20.1 3 21 3.9 21 5V6H12C10.9 6 10 6.9 10 8V16C10 17.1 10.9 18 12 18H21ZM12 16H22V8H12V16ZM16 13.5C15.17 13.5 14.5 12.83 14.5 12C14.5 11.17 15.17 10.5 16 10.5C16.83 10.5 17.5 11.17 17.5 12C17.5 12.83 16.83 13.5 16 13.5Z"/>
              </svg>
              {{ reward.points }}
            </div>
          </div>
        </div>
  
        <button
          @click="$emit('claim')"
          :disabled="buttonDisabled"
          class="w-full font-semibold py-2.5 rounded-md transition-all"
          :class="buttonClass"
          :style="buttonStyle"
        >
          {{ buttonText }}
        </button>
      </div>
    </div>
  </template>
  
  <script setup>
  import { computed } from 'vue';
  
  const props = defineProps({
    categoryColor: String,
    currentStreak: { type: Number, default: 3 },
    longestStreak: { type: Number, default: 7 },
    currentPoints: { type: Number, default: 0 },
    progressDays: { type: Number, default: 3 },
    targetDays: { type: Number, default: 7 },
    canClaim: { type: Boolean, default: true },
    isClaiming: { type: Boolean, default: false },
    widgetMilestones: { type: Array, default: () => [
        { label: '3d', points: 50 },
        { label: '7d', points: 200 },
        { label: '14d', points: 500 },
        { label: '30d', points: 1500 }
    ] }
  });
  
  const emit = defineEmits(['claim']);
  
  const progressPercentage = computed(() => {
    if (props.progressDays === 0 || props.targetDays === 0) return 0;
    return (props.progressDays / props.targetDays) * 100;
  });

  const buttonText = computed(() => {
    if (props.isClaiming) return 'Claiming...';
    if (props.currentStreak === 0) return 'Claim Tomorrow';
    if (props.canClaim) return 'Claim Daily Streak';
    return 'Claimed Today';
  });

  const buttonDisabled = computed(() => {
    return props.currentStreak === 0 || !props.canClaim || props.isClaiming;
  });

  const buttonClass = computed(() => {
    const disabled = buttonDisabled.value;
    return {
      'bg-gray-600 text-gray-400 cursor-not-allowed': disabled,
      'bg-[#F25041] text-white hover:bg-[#f03e2f]': !disabled
    };
  });

  const buttonStyle = computed(() => {
    const disabled = buttonDisabled.value;
    if (disabled) {
      return { backgroundColor: '#4B5563' }; // Force gray background when disabled
    }
    return { backgroundColor: props.categoryColor };
  });
  </script> 