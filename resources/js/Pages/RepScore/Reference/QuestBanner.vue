<template>
  <div class="relative h-48 sm:h-64 w-full overflow-hidden border-b border-[#333]">
    <div v-if="showVideo" class="flex h-full w-full items-center justify-center bg-black">
      <div class="relative h-full w-full">
        <iframe
          class="absolute inset-0 h-full w-full"
          src="https://www.youtube.com/embed/dQw4w9WgXcQ?autoplay=0"
          title="Quest Video"
          frameborder="0"
          allow="accelerometer; autoplay; clipboard-write; encrypted-media; gyroscope; picture-in-picture"
          allowfullscreen
        ></iframe>
      </div>
    </div>
    <template v-else>
      <div class="absolute inset-0 bg-gradient-to-t from-[#121212] to-transparent opacity-70"></div>
      <img
        src="/placeholder.svg?height=800&width=1600"
        alt="Quest Banner"
        class="h-full w-full object-cover"
      />
      <button
        @click="$emit('toggle-video')"
        class="absolute left-1/2 top-1/2 flex h-12 w-12 sm:h-16 sm:w-16 -translate-x-1/2 -translate-y-1/2 items-center justify-center rounded-full bg-[#D95900]/80 text-white shadow-lg transition-transform hover:scale-110 hover:bg-[#F5841F]"
      >
        <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 sm:h-8 sm:w-8" viewBox="0 0 24 24" fill="white" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
          <polygon points="5 3 19 12 5 21 5 3"></polygon>
        </svg>
      </button>
      <div class="absolute bottom-4 left-4 sm:left-6 max-w-xl">
        <h2 class="text-xl sm:text-2xl font-bold text-white drop-shadow-md">
          Learn about Apex Fusion Network
        </h2>
        <p class="mt-1 text-xs sm:text-sm text-[#A0A0A0] drop-shadow-md">
          Watch this video to understand the key concepts before taking the quiz
        </p>
      </div>
    </template>
  </div>
</template>

<script setup>
defineProps({
  showVideo: {
    type: Boolean,
    default: false
  }
});

defineEmits(['toggle-video']);
</script>

