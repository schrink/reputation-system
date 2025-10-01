<template>
  <div class="p-4 sm:p-6 border-b border-[#333] bg-[#1D1D1D]/50">
    <div class="flex flex-col sm:flex-row items-center gap-4">
      <div class="flex-shrink-0">
        <div class="relative h-20 w-20 sm:h-24 sm:w-24">
          <div class="absolute inset-0 flex items-center justify-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-16 w-16 sm:h-20 sm:w-20 text-[#F5841F]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5" stroke-linecap="round" stroke-linejoin="round">
              <path d="M20.42 4.58a5.4 5.4 0 0 0-7.65 0l-.77.78-.77-.78a5.4 5.4 0 0 0-7.65 0C1.46 6.7 1.33 10.28 4 13l8 8 8-8c2.67-2.72 2.54-6.3.42-8.42z"></path>
            </svg>
          </div>
          <div class="absolute inset-0 flex items-center justify-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-8 w-8 sm:h-10 sm:w-10 text-[#F5841F]/80" viewBox="0 0 24 24" fill="rgba(245, 132, 31, 0.3)" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round">
              <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
            </svg>
          </div>
        </div>
      </div>

      <div class="flex-1 text-center sm:text-left">
        <h2 class="text-lg sm:text-xl font-medium text-white">Quest Reward</h2>
        <div class="mt-1 flex flex-col sm:flex-row sm:items-center gap-1 sm:gap-3">
          <div class="inline-flex items-center justify-center sm:justify-start">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-4 w-4 mr-1.5 text-[#F5841F]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M20.42 4.58a5.4 5.4 0 0 0-7.65 0l-.77.78-.77-.78a5.4 5.4 0 0 0-7.65 0C1.46 6.7 1.33 10.28 4 13l8 8 8-8c2.67-2.72 2.54-6.3.42-8.42z"></path>
            </svg>
            <span class="text-sm font-medium text-[#F5841F]">Apex Fusion Explorer</span>
          </div>
          <span class="text-xs text-[#A0A0A0]">Soulbound Token • Non-transferable</span>
        </div>
        <p class="mt-2 text-sm text-[#E0E0E0]">
          This badge recognizes your expertise in the Apex Fusion Network and grants access to exclusive
          community events.
        </p>
      </div>

      <div class="hidden sm:block">
        <div class="flex flex-col items-end">
          <div class="text-sm font-medium text-white">Total Reward</div>
          <div class="text-xl font-bold text-[#F5841F]">50 pts</div>
        </div>
      </div>
    </div>
  </div>
</template>

