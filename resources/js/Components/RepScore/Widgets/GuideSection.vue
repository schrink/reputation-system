<script setup>
import { ref, onMounted, watch, onBeforeUnmount } from 'vue';
import videojs from 'video.js';
import 'videojs-youtube';
import 'video.js/dist/video-js.css';

const props = defineProps({
  items: Array, // Array of videos
});

const currentVideo = ref(props.items[0]?.tv_item.source); // Current video source
const selectedIndex = ref(0); // Index of the currently selected video
let player = null; // Reference to the Video.js player

const playVideo = (source, index) => {
  currentVideo.value = source;
  selectedIndex.value = index;

  if (player) {
    // Update the source of the existing player without reinitializing
    player.src({ type: 'video/youtube', src: source });
    player.play();
  }
};

onMounted(() => {
  // Initialize the Video.js player only once
  if (!player) {
    player = videojs('main-video', {}, function () {
      this.src({ type: 'video/youtube', src: currentVideo.value });

      this.on('ready', () => {
        this.play();
      });

      // Ensure poster is hidden when the video starts playing
      this.on('play', () => {
        const videoElement = document.querySelector('#main-video');
        if (videoElement) {
          videoElement.removeAttribute('poster');
        }
      });
    });
  }
});

watch(currentVideo, (newSource) => {
  // Update player source if the video changes
  if (player) {
    player.src({ type: 'video/youtube', src: newSource });
    player.play();
  }
});

onBeforeUnmount(() => {
  // Dispose of the Video.js player when the component is unmounted
  if (player) {
    player.dispose(); // Releases all resources and detaches the player from the DOM
    player = null;
  }
});
</script>

<template>
  <div class="lg:w-2/3 border-[#353535] border lg:mr-10 mb-10 lg:mb-0 p-8 relative">
    <h2 class="text-white text-xl">Guide to Trust and Rewards</h2>
    <h3 class="mb-4 text-sm text-[#A1B3A0]">
      Discover how to build and leverage your reputation across multiple platforms.
    </h3>
    <div class="md:flex">
      <!-- Main Video Player -->
      <div class="flex-1">
        <video
          id="main-video"
          class="video-js vjs-default-skin"
          controls
          preload="auto"
          width="500"
          height="280"
          poster=""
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
