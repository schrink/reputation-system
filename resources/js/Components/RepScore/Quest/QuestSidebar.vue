<template>
    <div class="hidden xl:block w-72 border-l border-[#333] bg-[#1D1D1D]">

        <!-- Badge Award Preview -->
        <div v-if="quest?.badge" class="p-4  border-[#333]">
            <h2 class="text-base font-medium mb-3">Badge Reward</h2>
            <div class="overflow-hidden rounded-md border border-[#F5841F]/30 bg-[#F5841F]/5">
                <div class="flex items-center justify-center p-4">
                    <div class="relative h-24 w-24">
                        <div class="absolute inset-0 flex items-center justify-center">
                            <rep-badge-display :badge-data="quest.badge" size="medium"
                                               class="hover:scale-110 transition-transform"/>
                        </div>
                    </div>
                </div>
                <div class="border-t border-[#F5841F]/20 bg-[#F5841F]/10 p-3 text-center">
                    <h3 class="text-sm font-bold text-[#F5841F]">{{ quest.badge_name }}</h3>
                    <p v-if="quest.badge_type === 'soulbound'" class="mt-1 text-xs text-[#F5841F]/70">Soulbound Token</p>
                    <p v-else-if="quest.badge_type === 'nft'" class="mt-1 text-xs text-[#F5841F]/70">NFT Token</p>
                    <p v-else class="mt-1 text-xs text-[#F5841F]/70">Regular Badge</p>
                </div>
            </div>

            <div v-if="quest.badge_benefits && quest.badge_benefits.length > 0"
                 class="mt-3 p-3 bg-[#262626] rounded-md">
                <h3 class="text-xs font-medium mb-2">Badge Benefits:</h3>
                <ul class="text-xs space-y-1.5 text-[#A0A0A0]">
                    <li v-for="(benefit, index) in quest.badge_benefits" :key="index" class="flex items-start">
                        <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-[#F5841F] mr-1.5 mt-0.5"
                             viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                             stroke-linecap="round" stroke-linejoin="round">
                            <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
                            <polyline points="22 4 12 14.01 9 11.01"></polyline>
                        </svg>
                        <span>{{ benefit }}</span>
                    </li>
                </ul>
            </div>
        </div>

        <!-- Embedded Video Thumbnail (If exists) -->
        <!-- <quest-video-thumbnail
            :has-embedded-video="hasEmbeddedVideo"
            :embedded-video-thumbnail="embeddedVideoThumbnail"
            :is-video-playing="isVideoPlaying"
            :quest-title="quest?.title"
            @show-embedded-video="$emit('show-embedded-video')"
        /> -->

    </div>
</template>

<script setup>
import {computed} from 'vue';
import RepBadgeDisplay from "@/Components/RepBadgeDisplay.vue";

const props = defineProps({
    quest: {
        type: Object,
        default: () => ({})
    },
    isTeamQuest: {
        type: Boolean,
        default: false
    },
    teamMembers: {
        type: Array,
        default: () => []
    },
    pendingInvitations: {
        type: Array,
        default: () => []
    },
    inviteUsername: {
        type: String,
        default: ""
    },
    maxTeamSize: {
        type: Number,
        default: 5
    },
    // Props for embedded video thumbnail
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
    }
});

const emit = defineEmits(['update-invite-username', 'send-invite', 'show-embedded-video']);

const canInvite = computed(() => {
    return props.isTeamQuest && props.teamMembers.length < props.maxTeamSize;
});

const handleInviteUsernameInput = (event) => {
    emit('update-invite-username', event.target.value);
};

const handleSendInvite = () => {
    if (props.inviteUsername.trim()) {
        emit('send-invite');
    }
};
</script>
