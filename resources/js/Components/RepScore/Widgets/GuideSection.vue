<script setup>

import { ref, onMounted } from 'vue';
import videojs from 'video.js';
import 'videojs-youtube';
import 'video.js/dist/video-js.css';

const props = defineProps({
  items: Array
});

onMounted(() => {
  props.items.forEach((item, index) => {
    videojs(`video-${index}`);
  });
});
</script>

<template>
  <div class="w-2/3 border-[#353535] border mr-10 p-8 relative">
    <h2 class="text-white text-xl">Guide to Trust and Rewards</h2>
    <h3 class="mb-4 text-sm text-[#A1B3A0]">Discover how to build and leverage your reputation across multiple platforms.</h3>
    <div class="grid grid-cols-2 gap-4">
      <div v-for="(item, index) in items" :key="item.id" class="flex justify-start items-center space-x-6">
        <video
          :id="`video-${index}`"
          class="video-js vjs-default-skin"
          controls
          preload="auto"
          width="300"
          height="150"
        >
          <source :src="item.tv_item.source" type="video/youtube" />
        </video>
        <h3>{{ item.tv_item.title }}</h3>
      </div>
    </div>
  </div>
</template>
