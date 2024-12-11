<script setup>
import { ref, onMounted, onBeforeUnmount } from 'vue';
import videojs from 'video.js';
import 'videojs-youtube';
import 'video.js/dist/video-js.css';

const props = defineProps({
  items: Array, // Lista video fajlova
});

const currentVideo = ref(props.items[0]?.tv_item.source); // Trenutni video
const selectedIndex = ref(0); // Selektovani video indeks
let player = null; // Video.js player instance

const playVideo = (source, index) => {
  currentVideo.value = source;
  selectedIndex.value = index;

  if (player) {
    // Promeni izvor samo ako je player spreman
    player.ready(() => {
      player.src({ type: 'video/youtube', src: source });
      player.play();
    });
  }
};

onMounted(() => {
  // Inicijalizacija Video.js player-a
  player = videojs('main-video', {
    techOrder: ['youtube'], // Koristi YouTube kao primarnu tehnologiju
    controls: true,
    autoplay: false,
    preload: 'auto',
  });

  // Postavi početni izvor kada je player spreman
  player.ready(() => {
    if (currentVideo.value) {
      player.src({ type: 'video/youtube', src: currentVideo.value });
      player.play();
    }
  });
});

onBeforeUnmount(() => {
  // Uništi player kada se komponenta ukloni
  if (player) {
    player.dispose(); // Oslobađa sve resurse povezane sa player-om
    player = null;
  }
});
</script>

<template>
  <div class="w-2/3 border-[#353535] border mr-10 p-8 relative">
    <h2 class="text-white text-xl">Guide to Trust and Rewards</h2>
    <h3 class="mb-4 text-sm text-[#A1B3A0]">
      Discover how to build and leverage your reputation across multiple platforms.
    </h3>
    <div class="flex">
      <!-- Glavni Video Player -->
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

      <!-- Plejlista -->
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
