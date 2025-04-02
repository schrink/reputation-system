<template>
  <div class="hidden xl:block w-72 border-l border-[#333] bg-[#1D1D1D]">
    <!-- Embedded Video Thumbnail (If exists) -->
    <div v-if="hasEmbeddedVideo" class="p-4 border-b border-[#333]">
        <h2 class="text-base font-medium mb-3">Quest Video</h2>
        <div class="overflow-hidden rounded-lg border border-[#444] cursor-pointer hover:opacity-80 transition-opacity relative" @click="$emit('show-embedded-video')">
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
                    <svg v-if="!isVideoPlaying" xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-white" viewBox="0 0 24 24" fill="currentColor">
                        <path d="M8 5v14l11-7z"></path>
                    </svg>
                    <!-- Stop Icon (Filled Square) -->
                     <lucide-square v-else class="h-10 w-10 text-white" fill="currentColor" />

                </div>
            </div>
            <div class="bg-[#262626] p-3">
                <h3 class="text-xs font-medium text-white truncate">{{ quest?.title || 'Quest Video' }}</h3>
                <!-- Optional: Add duration if available -->
                <!-- <p v-if="quest?.video_duration" class="mt-1 text-xs text-[#A0A0A0]">{{ quest.video_duration }}</p> -->
            </div>
        </div>
    </div>

    <!-- Badge Award Preview -->
    <div v-if="quest?.badge" class="p-4 border-b border-[#333]">
      <h2 class="text-base font-medium mb-3">Badge Reward</h2>
      <div class="overflow-hidden rounded-md border border-[#F5841F]/30 bg-[#F5841F]/5">
        <div class="flex items-center justify-center p-4">
          <div class="relative h-24 w-24">
            <div v-if="quest.badge.image_url" class="absolute inset-0 flex items-center justify-center">
              <img :src="quest.badge.image_url" alt="Badge" class="h-24 w-24 object-contain" />
            </div>
            <div v-else class="absolute inset-0 flex items-center justify-center">
              <svg xmlns="http://www.w3.org/2000/svg" class="h-20 w-20 text-[#F5841F]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round">
                <path d="M20.42 4.58a5.4 5.4 0 0 0-7.65 0l-.77.78-.77-.78a5.4 5.4 0 0 0-7.65 0C1.46 6.7 1.33 10.28 4 13l8 8 8-8c2.67-2.72 2.54-6.3.42-8.42z"></path>
              </svg>
              <div class="absolute inset-0 flex items-center justify-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-10 w-10 text-[#F5841F]/70" viewBox="0 0 24 24" fill="rgba(245, 132, 31, 0.2)" stroke="currentColor" stroke-width="1" stroke-linecap="round" stroke-linejoin="round">
                  <polygon points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                </svg>
              </div>
            </div>
          </div>
        </div>
        <div class="border-t border-[#F5841F]/20 bg-[#F5841F]/10 p-3 text-center">
          <h3 class="text-sm font-medium text-[#F5841F]">{{ quest.badge.name }}</h3>
          <p v-if="quest.badge.is_soulbound" class="mt-1 text-xs text-[#F5841F]/70">Soulbound Token</p>
        </div>
      </div>

      <div v-if="quest.badge.benefits && quest.badge.benefits.length > 0" class="mt-3 p-3 bg-[#262626] rounded-md">
        <h3 class="text-xs font-medium mb-2">Badge Benefits:</h3>
        <ul class="text-xs space-y-1.5 text-[#A0A0A0]">
          <li v-for="(benefit, index) in quest.badge.benefits" :key="index" class="flex items-start">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 text-[#F5841F] mr-1.5 mt-0.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M22 11.08V12a10 10 0 1 1-5.93-9.14"></path>
              <polyline points="22 4 12 14.01 9 11.01"></polyline>
            </svg>
            <span>{{ benefit }}</span>
          </li>
        </ul>
      </div>
    </div>

    <!-- Team Information -->
    <div v-if="isTeamQuest" class="p-4 border-b border-[#333]">
      <div class="flex items-center justify-between mb-3">
        <h2 class="text-base font-medium">Team</h2>
        <span class="bg-blue-500 text-white text-xs px-2 py-0.5 rounded-full">
          {{ teamMembers.length }}/{{ maxTeamSize || 5 }} Members
        </span>
      </div>

      <div class="rounded-md border border-blue-500/30 bg-blue-500/5 p-3">
        <h3 class="font-medium text-sm mb-3">{{ quest?.team?.name || 'Team Quest' }}</h3>

        <div class="space-y-3">
          <div v-for="(member, index) in teamMembers" :key="index" class="flex items-center space-x-3">
            <div
              class="h-7 w-7 rounded-full overflow-hidden"
              :style="{ backgroundColor: member.color || '#F5841F' }"
            >
              <img :src="member.avatar || '/placeholder.svg'" :alt="member.name" class="h-full w-full object-cover" />
            </div>
            <div>
              <p class="text-xs font-medium">{{ member.name }}</p>
              <p class="text-xs text-[#A0A0A0]">{{ member.role }}</p>
            </div>
          </div>
        </div>

        <!-- Pending Invitations -->
        <div v-if="pendingInvitations && pendingInvitations.length > 0" class="mt-3 pt-3 border-t border-blue-500/20">
          <h4 class="text-xs font-medium mb-2 flex items-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 mr-1.5 text-blue-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <circle cx="12" cy="12" r="4"></circle>
              <path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-3.92 7.94"></path>
            </svg>
            Pending Invitations
          </h4>
          <div class="space-y-2">
            <div
              v-for="(invite, index) in pendingInvitations"
              :key="index"
              class="flex items-center justify-between bg-[#1B1B1B] rounded-md p-2"
            >
              <div class="flex items-center">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-3 w-3 mr-1 text-blue-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                  <circle cx="12" cy="12" r="4"></circle>
                  <path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-3.92 7.94"></path>
                </svg>
                <span class="text-xs truncate max-w-[120px]">{{ invite.username }}</span>
              </div>
              <div class="flex items-center">
                <span class="text-xs text-[#A0A0A0] mr-2">{{ invite.sent }}</span>
                <button class="text-red-400 hover:text-red-300">
                  <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                    <line x1="18" y1="6" x2="6" y2="18"></line>
                    <line x1="6" y1="6" x2="18" y2="18"></line>
                  </svg>
                </button>
              </div>
            </div>
          </div>
        </div>

        <!-- Invite Form -->
        <div v-if="teamMembers.length < (maxTeamSize || 5)" class="mt-3 pt-3 border-t border-blue-500/20">
          <h4 class="text-xs font-medium mb-2 flex items-center">
            <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 mr-1.5 text-blue-400" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
              <path d="M16 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
              <circle cx="8.5" cy="7" r="4"></circle>
              <line x1="20" y1="8" x2="20" y2="14"></line>
              <line x1="23" y1="11" x2="17" y2="11"></line>
            </svg>
            Invite Team Member
          </h4>
          <div class="flex">
            <div class="flex-1 relative">
              <svg xmlns="http://www.w3.org/2000/svg" class="absolute left-2 top-1/2 -translate-y-1/2 h-3.5 w-3.5 text-[#A0A0A0]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                <circle cx="12" cy="12" r="4"></circle>
                <path d="M16 8v5a3 3 0 0 0 6 0v-1a10 10 0 1 0-3.92 7.94"></path>
              </svg>
              <input
                type="text"
                :value="inviteUsername"
                @input="handleInviteUsernameInput"
                placeholder="username.apex"
                class="w-full bg-[#1B1B1B] border border-[#333] rounded-l-md pl-7 pr-2 py-1.5 text-xs focus:outline-none focus:ring-1 focus:ring-blue-500"
              />
            </div>
            <button
              @click="handleSendInvite"
              class="bg-blue-500 text-white rounded-r-md px-3 py-1.5 text-xs hover:bg-blue-600 transition-colors"
            >
              Invite
            </button>
          </div>
        </div>
      </div>
    </div>

    <!-- Quest Badge Reward -->
    <div v-if="quest?.badge" class="p-4">
        <h2 class="text-base font-medium mb-3">Quest Badge Reward</h2>
        <div class="flex items-center justify-center">
            <rep-badge-display :badge-data="quest.badge" size="medium" class="hover:scale-110 transition-transform" />
        </div>
        <div class="text-center mt-2">
            <p class="text-xs text-[#A0A0A0]">{{ quest.badge.description }}</p>
        </div>
    </div>
  </div>
</template>

<script setup>
import { computed } from 'vue';
import RepBadgeDisplay from "@/Components/RepBadgeDisplay.vue";
import { LucideSquare } from 'lucide-vue-next';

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