<script setup>
import {ref, onMounted, watch, onBeforeUnmount} from 'vue';
import videojs from 'video.js';
import 'videojs-youtube';
import 'video.js/dist/video-js.css';
import { current } from 'tailwindcss/colors';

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
    // console.log(props.items)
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

const formatDate = (dateString) => {
    if(!dateString) return null;

    const options = { year: 'numeric', month: 'long', day: '2-digit' };
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', options);
}

// Dispose of the player when the component is unmounted
onBeforeUnmount(() => {
    if (player.value) {
        player.value.dispose();
        player.value = null;
    }
});
</script>

<template>
    <div class="mx-4 lg:mx-0 col-span-12 lg:col-span-8 border-[#353535] border rounded-md lg:mb-0 p-4 sm:p-6 relative bg-[#1B1B1B]">
        <div>
            <h2 class="text-white text-xl">{{ props.items[selectedIndex].tv_item.title }}</h2>
            <p class="text-[#A1B3A0] text-[12px]">{{formatDate(props.items[selectedIndex].tv_item.updated_at)}}</p>
            <div class="sm:grid grid-cols-12 gap-x-5 mt-2">
                <!-- Main Video Player -->
                <div class="col-span-9">
                    <video
                        ref="videoElement"
                        class="video-js vjs-default-skin mb-3"
                        controls
                        preload="auto"
                        fluid="true"
                        poster=""
                    ></video>
                </div>

                <!-- Playlist -->
                <div class="col-span-3">
                    <ul>
                        <li
                            v-for="(item, index) in props.items"
                            :key="item.id"
                            :class="'video-link', { 'active-video-link': selectedIndex === index }"
                            class="cursor-pointer mb-2 sm:mb-4 md:mb-6"
                        >
                            <button @click="playVideo(item.tv_item.source, index)">
                                {{ item.tv_item.title }}
                            </button>
                        </li>
                    </ul>
                </div>
            </div>
        </div>
    </div>
</template>

<style scoped>
.video-link:hover {
    color: var(--nav-link-btn-color); /** set in RepScoreLayoutFullMenu.vue */
    filter: brightness(120%);
}

.video-link.active-video-link,
.video-link.active-video-link:hover {
    color: var(--nav-link-btn-color); /** set in RepScoreLayoutFullMenu.vue */
    filter: brightness(100%);
}
</style>
