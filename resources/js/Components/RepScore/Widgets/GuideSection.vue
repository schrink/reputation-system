<script setup>
import {ref, onMounted, watch, onBeforeUnmount} from 'vue';
import videojs from 'video.js';
import 'videojs-youtube';
import 'video.js/dist/video-js.css';

// Define props
const props = defineProps({
    items: {
        type: Array,
        required: true,
    },
});

// Reactive references
const currentVideo = ref(props.items[0]?.tv_item.source || '');
const selectedIndex = ref(0);
const player = ref(null);
const videoElement = ref(null); // Reference to the video element

// Function to play selected video
const playVideo = (source, index) => {
    currentVideo.value = source;
    selectedIndex.value = index;
    if (player.value) {
        player.value.src({type: 'video/youtube', src: source});
        player.value.play();
    }
};

// Initialize Video.js player on component mount
onMounted(() => {
    if (videoElement.value) {
        player.value = videojs(videoElement.value, {}, function () {
            this.src({type: 'video/youtube', src: currentVideo.value});
            this.on('play', () => {
                videoElement.value.removeAttribute('poster');
            });
        });
    }
});

// Watch for changes in currentVideo to update player source
watch(currentVideo, (newSource) => {
    if (player.value) {
        player.value.src({type: 'video/youtube', src: newSource});
        player.value.play();
    }
});

// Dispose of the player when the component is unmounted
onBeforeUnmount(() => {
    if (player.value) {
        player.value.dispose();
        player.value = null;
    }
});
</script>

<template>
    <div class="lg:w-2/3 border-[#353535] border lg:mr-10 mb-10 lg:mb-0 p-8 relative">
        <h2 class="text-white text-xl">Guide to Trust and Rewards</h2>
        <h3 class="mb-4 text-sm text-[#A1B3A0]">
            Discover how to build and leverage your reputation across multiple platforms.
        </h3>
        <div class="sm:grid grid-cols-8">
            <!-- Main Video Player -->
            <div class="col-span-6">
                <video
                    ref="videoElement"
                    class="video-js vjs-default-skin"
                    controls
                    preload="auto"
                    width="500"
                    height="280"
                    poster=""
                ></video>
            </div>

            <!-- Playlist -->
            <div class="col-span-2">
                <ul class="ml-4">
                    <li
                        v-for="(item, index) in props.items"
                        :key="item.id"
                        :class="{ 'text-primary': selectedIndex.value === index }"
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
