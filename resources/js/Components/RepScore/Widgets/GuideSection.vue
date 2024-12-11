<script setup>
import { ref, onMounted } from 'vue';
import videojs from 'video.js';
import 'videojs-youtube';
import 'video.js/dist/video-js.css';

const props = defineProps({
  items: Array, // Array of videos
});

const currentVideo = ref(props.items[0].tv_item.source); // Initial video
const selectedIndex = ref(0); // Selected index
let player = null; // Reference to the Video.js player

const playVideo = (source, index) => {
  currentVideo.value = source;
  selectedIndex.value = index;

  if (player) {
    // Only update the source if the player is ready
    player.ready(() => {
      player.src({ type: 'video/youtube', src: source });
      player.play();
    });
  }
};

onMounted(() => {
  // Initialize the Video.js player only once
  player = videojs('main-video', {
    techOrder: ['youtube'], // Use YouTube as the primary tech
    controls: true,
    autoplay: false,
    preload: 'auto',
  });

  // Set the initial source after the player is ready
  player.ready(() => {
    player.src({ type: 'video/youtube', src: currentVideo.value });
    player.play();
  });
});
</script>

<template>
  <div class="w-2/3 border-[#353535] border mr-10 p-8 relative">
    <h2 class="text-white text-xl">Guide to Trust and Rewards</h2>
    <h3 class="mb-4 text-sm text-[#A1B3A0]">
      Discover how to build and leverage your reputation across multiple platforms.
    </h3>
    <div class="flex">
      <!-- Main Video Player -->
      <div class="flex-1">
        <video
          id="main-video"
          class="video-js vjs-default-skin"
          controls
          preload="auto"
          width="500"
          height="280"
        ></video>
      </div>

      <!-- Playlist -->
      <div class="flex-1">
        <ul class="ml-4">
          <li
            v-for="(item, index) in items"
            :key="item.id"
            :class="{ 'text-primary': selectedIndex === index }"
            class="cursor-pointer mb-6"
            @click="playVideo(item.tv_item.source, index)"
          >
            <h3>{{ item.tv_item.title }}</h3>
          </li>
        </ul>
      </div>
    </div>
  </div>
</template>

<style scoped>
.text-primary {
  color: #F25041;
}
</style>
