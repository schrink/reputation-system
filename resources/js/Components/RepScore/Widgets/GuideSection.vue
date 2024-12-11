<script setup>
import { onMounted } from 'vue';
import 'videojs-youtube';

const props = defineProps({
  items: Array, // Array of videos to include in the playlist
});

onMounted(() => {
  const videojs = window.videojs; // Access Video.js from the global scope

  // Prepare the playlist for Nuevo
  const playlist = props.items.map((item) => ({
    sources: [
      {
        src: item.tv_item.source,
        type: 'video/youtube', // Default type to 'video/mp4' if not provided
      },
    ],
    thumb: item.tv_item.thumb || '', // Optional thumbnail
    title: item.tv_item.title || '', // Video title
    duration: item.tv_item.duration || '', // Optional duration
  }));

  // Initialize Video.js player
   const player = videojs('nuevo-playlist-player', {
 //   techOrder: ['youtube'], // Use YouTube as the primary tech
    controls: true,
    autoplay: false,
    preload: 'auto',
  });

  // Attach Nuevo plugin
  player.nuevo({
    playlistUI: true, // Show playlist UI
    playlistShow: true, // Keep playlist visible when initialized
    playlistAutoHide: false, // Prevent playlist from auto-hiding during playback
    playlistNavigation: true, // Enable next/previous buttons
    playlistRepeat: true, // Enable looping of the playlist
  });

  // Load the playlist into the player
  player.playlist(playlist);
});
</script>

<template>
  <div class="w-2/3 border-[#353535] border mr-10 p-8 relative">
    <h2 class="text-white text-xl">Guide to Trust and Rewards</h2>
    <h3 class="mb-4 text-sm text-[#A1B3A0]">
      Discover how to build and leverage your reputation across multiple platforms.
    </h3>
    <!-- Nuevo Playlist Player Container -->
    <video
      id="nuevo-playlist-player"
      class="video-js vjs-fluid"
      controls
      preload="auto"
    ></video>
  </div>
</template>
