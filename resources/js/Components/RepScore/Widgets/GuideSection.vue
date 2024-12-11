<script setup>
import { ref, onMounted, watch } from 'vue';
import videojs from 'video.js';
import 'videojs-youtube';
import 'video.js/dist/video-js.css';

const props = defineProps({
  items: Array
});

const currentVideo = ref(props.items[0].tv_item.source);
const selectedIndex = ref(0);
let player;

const playVideo = (source, index) => {
  currentVideo.value = source;
  selectedIndex.value = index;
  if (player) {
    player.src({ type: 'video/youtube', src: source });
    player.ready(() => {
      player.play();
    });
  }
};

onMounted(() => {
  player = videojs('main-video', {}, function() {
    this.src({ type: 'video/youtube', src: currentVideo.value });
    this.ready(() => {
      this.play();
    });
  });
});

watch(currentVideo, (newSource) => {
  if (player) {
    player.src({ type: 'video/youtube', src: newSource });
    player.ready(() => {
      player.play();
    });
  }
});
</script>

<template>
  <div class="w-2/3 border-[#353535] border mr-10 p-8 relative">
    <h2 class="text-white text-xl">Guide to Trust and Rewards</h2>
    <h3 class="mb-4 text-sm text-[#A1B3A0]">Discover how to build and leverage your reputation across multiple platforms.</h3>
    <div class="flex">
      <div class="flex-1">
        <video
          id="main-video"
          class="video-js vjs-default-skin"
          controls
          preload="auto"
          width="500"
          height="280"
        >
          <source :src="currentVideo" type="video/youtube" />
        </video>
      </div>
      <div class="flex-1">
        <ul class="ml-4">
          <li
            v-for="(item, index) in items"
            :key="item.id"
            :class="{'text-primary': selectedIndex === index}"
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
