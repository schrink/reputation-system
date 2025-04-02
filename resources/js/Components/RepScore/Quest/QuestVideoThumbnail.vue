<template>
    <div v-if="hasEmbeddedVideo" class="p-4 border-b border-[#333]">
        <h2 class="text-base font-medium mb-3">Quest Video</h2>
        <div
            class="overflow-hidden rounded-lg border border-[#444] cursor-pointer hover:opacity-80 transition-opacity relative"
            @click="handleVideoClick">
            <div class="relative aspect-video w-full">
                <img
                    :src="embeddedVideoThumbnail || '/placeholder.svg?height=180&width=320'"
                    alt="Quest Video Thumbnail"
                    class="absolute inset-0 h-full w-full object-cover"
                />
                <!-- Icon Overlay -->
                <div class="absolute inset-0 flex items-center justify-center transition-opacity"
                     :class="isVideoPlaying ? 'bg-black/70' : 'bg-black/30 hover:bg-black/50'"
                     style="pointer-events: none;">
                    <!-- Play Icon -->
                    <svg v-if="!isVideoPlaying" xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-white"
                         viewBox="0 0 24 24" fill="currentColor">
                        <path d="M8 5v14l11-7z"></path>
                    </svg>
                    <!-- Stop Icon (Filled Square) -->
                    <lucide-square v-else class="h-10 w-10 text-white" fill="currentColor"/>
                </div>
            </div>
            <div class="bg-[#262626] p-3">
                <h3 class="text-xs font-medium text-white truncate">{{ questTitle || 'Quest Video' }}</h3>
                <!-- Optional: Add duration if available -->
                <!-- <p v-if="videoDuration" class="mt-1 text-xs text-[#A0A0A0]">{{ videoDuration }}</p> -->
            </div>
        </div>
    </div>
</template>

<script setup>
import { LucideSquare } from 'lucide-vue-next';
import { nextTick } from 'vue';

defineProps({
    hasEmbeddedVideo: {
        type: Boolean,
        default: false
    },
    embeddedVideoThumbnail: {
        type: String,
        default: null
    },
    isVideoPlaying: {
        type: Boolean,
        default: false
    },
    questTitle: {
        type: String,
        default: ''
    }
});

const emit = defineEmits(['show-embedded-video']);

const handleVideoClick = async () => {
    emit('show-embedded-video');
    
    await nextTick();
    const currentScroll = window.scrollY;
    const targetScroll = currentScroll - 100;
    window.scrollTo({
        top: Math.max(0, targetScroll),
        behavior: 'smooth'
    });
};
</script> 