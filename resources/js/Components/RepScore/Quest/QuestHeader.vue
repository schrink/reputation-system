<template>
    <div
        class="relative border-b border-[#333] bg-[#1D1D1D]"
        :class="[hasBanner ? 'h-[300px]' : 'h-[180px]']"
    >
        <!-- Banner Section -->
        <div class="absolute inset-0 h-full w-full overflow-hidden">
            <!-- Spatie Video Banner -->
            <video
                v-if="spatieVideoUrl"
                :src="spatieVideoUrl"
                class="h-full w-full object-cover"
                autoplay
                loop
                muted
                playsinline
            ></video>

            <!-- Spatie Image Banner -->
             <template v-else-if="spatieImageUrl">
                <div class="absolute inset-0 bg-gradient-to-t from-[#1D1D1D] via-[#1D1D1D]/80 to-transparent"></div>
                <img
                    :src="spatieImageUrl"
                    alt="Quest Banner"
                    class="h-full w-full object-cover"
                />
            </template>

            <!-- Placeholder if no banner -->
            <div v-else class="h-full w-full">
                <!-- Optional: Add a default pattern or subtle graphic -->
            </div>
        </div>

        <!-- Header Content -->
        <div class="relative z-10 flex h-full flex-col justify-end p-4 sm:p-6">
            <div class="flex flex-col md:flex-row md:items-start md:justify-between gap-4">
                <div class="flex-1">
                    <div class="flex items-center">
                        <h1 class="text-2xl sm:text-3xl font-bold">{{ quest?.title }}</h1>
                        <!-- Slot for content after title -->
                        <slot name="title-suffix"></slot>
                    </div>

                    <div class="mt-3 flex flex-wrap gap-2 sm:gap-3">
                        <!-- Badge Type Pill (Soulbound/NFT) -->
                        <div v-if="quest?.badge_type && quest.badge_type !== 'badge'"
                             :class="[
                                quest.badge_type === 'soulbound'
                                    ? 'border-[#F5841F] bg-[#F5841F]/10 text-[#F5841F]'
                                    : 'border-[#A855F7] bg-[#A855F7]/10 text-[#A855F7]'
                             ]"
                             class="inline-flex items-center rounded-full border px-2 sm:px-3 py-1 text-xs sm:text-sm font-bold">
                            <!-- Soulbound Token Icon -->
                            <svg v-if="quest.badge_type === 'soulbound'"
                                 xmlns="http://www.w3.org/2000/svg"
                                 class="mr-1 h-3 sm:h-4 w-3 sm:w-4"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="2"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">
                                <path
                                    d="M19 14c1.49-1.46 3-3.21 3-5.5A5.5 5.5 0 0 0 16.5 3c-1.76 0-3 .5-4.5 2-1.5-1.5-2.74-2-4.5-2A5.5 5.5 0 0 0 2 8.5c0 2.3 1.5 4.05 3 5.5l7 7Z"/>
                            </svg>
                            <!-- NFT Icon -->
                            <svg v-if="quest.badge_type === 'nft'"
                                 xmlns="http://www.w3.org/2000/svg"
                                 class="mr-1 h-3 sm:h-4 w-3 sm:w-4"
                                 viewBox="0 0 24 24"
                                 fill="none"
                                 stroke="currentColor"
                                 stroke-width="2"
                                 stroke-linecap="round"
                                 stroke-linejoin="round">
                                <path d="M2 12C2 6.5 6.5 2 12 2a10 10 0 0 1 8 4"/>
                                <path d="M5 19.5C5 18.1 6.1 17 7.5 17H16"/>
                                <path d="M2 12c0 5.5 4.5 10 10 10a10 10 0 0 0 8-4"/>
                                <path d="M22 12c0 1.4-1.1 2.5-2.5 2.5H12"/>
                            </svg>
                            {{ quest.badge_type === 'soulbound' ? 'Soulbound Token' : 'NFT' }}
                        </div>

                        <!-- Team Quest Badge -->
                        <div v-if="isTeamQuest"
                             class="inline-flex items-center rounded-full border border-blue-500 bg-blue-500/10 px-2 sm:px-3 py-1 text-xs sm:text-sm font-bold text-blue-400">
                            <svg xmlns="http://www.w3.org/2000/svg" class="mr-1 h-3 sm:h-4 w-3 sm:w-4"
                                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                 stroke-linecap="round" stroke-linejoin="round">
                                <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                <circle cx="9" cy="7" r="4"></circle>
                                <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                            </svg>
                            Team Quest
                        </div>

                        <!-- Label Badges -->
                        <span v-for="(label, index) in labels" :key="index"
                              class="inline-flex items-center rounded-full border px-2.5 py-0.5 font-bold transition-colors focus:outline-none focus:ring-2 focus:ring-ring focus:ring-offset-2 border-transparent bg-[#3A3A3A] text-white hover:bg-[#4A4A4A] text-xs">
              {{ label.name }}
            </span>
                        <span v-if="quest?.difficulty"
                              class="bg-[#3A3A3A] text-white hover:bg-[#4A4A4A] text-xs px-2 py-1 rounded-full">
              {{ quest.difficulty }}
            </span>
                    </div>

                    <div class="mt-4 flex flex-wrap gap-3 text-xs sm:text-sm text-[#A0A0A0]">
                        <div v-if="quest?.created_at" class="flex items-center">
                            <svg xmlns="http://www.w3.org/2000/svg" class="mr-1.5 h-3.5 w-3.5 text-[#F5841F]"
                                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                 stroke-linecap="round" stroke-linejoin="round">
                                <rect x="3" y="4" width="18" height="18" rx="2" ry="2"></rect>
                                <line x1="16" y1="2" x2="16" y2="6"></line>
                                <line x1="8" y1="2" x2="8" y2="6"></line>
                                <line x1="3" y1="10" x2="21" y2="10"></line>
                            </svg>
                            <span>Created: {{ formatDate(quest.created_at) }}</span>
                        </div>
                        <div v-if="quest?.estimated_time" class="flex items-center">
                            <svg xmlns="http://www.w3.org/2000/svg" class="mr-1.5 h-3.5 w-3.5 text-[#F5841F]"
                                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                 stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <polyline points="12 6 12 12 16 14"></polyline>
                            </svg>
                            <span>Estimated time: {{ quest.estimated_time }}</span>
                        </div>
                        <!-- <div v-if="totalPoints" class="flex items-center">
                            <svg xmlns="http://www.w3.org/2000/svg" width="24" height="24" viewBox="0 0 24 24"
                                 fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                 stroke-linejoin="round" class="lucide lucide-award mr-1.5 h-3.5 w-3.5 text-[#F5841F]">
                                <path
                                    d="m15.477 12.89 1.515 8.526a.5.5 0 0 1-.81.47l-3.58-2.687a1 1 0 0 0-1.197 0l-3.586 2.686a.5.5 0 0 1-.81-.469l1.514-8.526"></path>
                                <circle cx="12" cy="8" r="6"></circle>
                            </svg>
                            <span>Total Reward: {{ totalPoints }} points</span>
                        </div> -->
                        <div v-if="quest?.expires_at" class="flex items-center">
                            <svg xmlns="http://www.w3.org/2000/svg" class="mr-1.5 h-3.5 w-3.5 text-red-500"
                                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                 stroke-linecap="round" stroke-linejoin="round">
                                <circle cx="12" cy="12" r="10"></circle>
                                <polyline points="12 6 12 12 16 14"></polyline>
                            </svg>
                            <span>Expires: {{ formatDate(quest.expires_at) }}</span>
                        </div>
                    </div>
                </div>

                <!-- Quest Progress - Desktop -->
                <div class="hidden md:block w-48 lg:w-56">
                    <div class="rounded-md bg-[#262626] p-3">
                        <div class="mb-2 flex justify-between text-xs">
                            <span>Completion</span>
                            <span>{{ completionPercentage }}%</span>
                        </div>
                        <div class="h-1.5 w-full overflow-hidden rounded-full bg-[#3A3A3A]">
                            <div
                                class="h-full rounded-full bg-[#F5841F]"
                                :style="{ width: `${completionPercentage}%` }"
                            ></div>
                        </div>

                        <div class="mt-3 flex justify-between items-center text-xs">
                            <span>Steps</span>
                            <span class="font-medium">
                {{ completedSteps }}/{{ totalSteps }} completed
              </span>
                        </div>
                    </div>
                </div>

                <!-- Mobile Info Toggle -->
                <button
                    @click="$emit('toggle-mobile-info')"
                    class="md:hidden flex items-center justify-center p-2 rounded-md bg-[#262626] text-xs"
                >
                    <svg xmlns="http://www.w3.org/2000/svg" class="mr-1.5 h-4 w-4" viewBox="0 0 24 24" fill="none"
                         stroke="currentColor" stroke-width="2" stroke-linecap="round" stroke-linejoin="round">
                        <circle cx="12" cy="12" r="10"></circle>
                        <line x1="12" y1="16" x2="12" y2="12"></line>
                        <line x1="12" y1="8" x2="12.01" y2="8"></line>
                    </svg>
                    {{ showMobileInfo ? "Hide Details" : "Quest Details" }}
                </button>
            </div>

            <!-- Mobile Quest Info (collapsible) -->
            <div v-if="showMobileInfo"
                 class="mt-4 md:hidden p-3 rounded-md bg-[#262626]/50 border border-[#333] text-sm">
                <p class="text-[#E0E0E0]">
                    {{ quest?.description }}
                </p>

                <div class="mt-3 rounded-md bg-[#262626] p-3">
                    <div class="mb-2 flex justify-between text-xs">
                        <span>Completion</span>
                        <span>{{ completionPercentage }}%</span>
                    </div>
                    <div class="h-1.5 w-full overflow-hidden rounded-full bg-[#3A3A3A]">
                        <div
                            class="h-full rounded-full bg-[#F5841F]"
                            :style="{ width: `${completionPercentage}%` }"
                        ></div>
                    </div>
                </div>

                <!-- Category Points - Mobile -->
                <div v-if="categories.length > 0" class="mt-3">
                    <h3 class="text-xs font-medium mb-2">Points by Category:</h3>
                    <div class="space-y-2">
                        <div
                            v-for="category in categories"
                            :key="category.name"
                            class="flex items-center justify-between bg-[#262626] rounded-md p-2"
                        >
                            <div class="flex items-center">
                                <svg xmlns="http://www.w3.org/2000/svg" class="h-3.5 w-3.5 mr-1.5 text-[#F5841F]"
                                     viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                     stroke-linecap="round" stroke-linejoin="round">
                                    <path v-if="category.icon === 'shield'"
                                          d="M12 22s8-4 8-10V5l-8-3-8 3v7c0 6 8 10 8 10z"></path>
                                    <template v-else-if="category.icon === 'award'">
                                        <circle cx="12" cy="8" r="7"></circle>
                                        <polyline points="8.21 13.89 7 23 12 20 17 23 15.79 13.88"></polyline>
                                    </template>
                                    <template v-else-if="category.icon === 'users'">
                                        <path d="M17 21v-2a4 4 0 0 0-4-4H5a4 4 0 0 0-4 4v2"></path>
                                        <circle cx="9" cy="7" r="4"></circle>
                                        <path d="M23 21v-2a4 4 0 0 0-3-3.87"></path>
                                        <path d="M16 3.13a4 4 0 0 1 0 7.75"></path>
                                    </template>
                                    <circle v-else cx="12" cy="12" r="10"></circle>
                                </svg>
                                <span class="text-xs">{{ category.name }}</span>
                            </div>
                            <span class="text-xs font-medium">+{{ category.points }} pts</span>
                        </div>
                    </div>
                </div>

                <!-- Badge Preview - Mobile -->
                <div v-if="quest?.badge" class="mt-3 flex items-center justify-between">
                    <h3 class="text-xs font-medium">Badge Reward:</h3>
                    <div class="flex items-center bg-[#262626] rounded-full px-2 py-1">
                        <div class="h-5 w-5 mr-1.5 relative">
                            <svg xmlns="http://www.w3.org/2000/svg" class="h-5 w-5 text-[#F5841F]" viewBox="0 0 24 24"
                                 fill="none" stroke="currentColor" stroke-width="2" stroke-linecap="round"
                                 stroke-linejoin="round">
                                <path
                                    d="M20.42 4.58a5.4 5.4 0 0 0-7.65 0l-.77.78-.77-.78a5.4 5.4 0 0 0-7.65 0C1.46 6.7 1.33 10.28 4 13l8 8 8-8c2.67-2.72 2.54-6.3.42-8.42z"></path>
                            </svg>
                            <svg xmlns="http://www.w3.org/2000/svg"
                                 class="absolute top-1/2 left-1/2 -translate-x-1/2 -translate-y-1/2 h-2.5 w-2.5 text-white"
                                 viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2"
                                 stroke-linecap="round" stroke-linejoin="round">
                                <polygon
                                    points="12 2 15.09 8.26 22 9.27 17 14.14 18.18 21.02 12 17.77 5.82 21.02 7 14.14 2 9.27 8.91 8.26 12 2"></polygon>
                            </svg>
                        </div>
                        <span class="text-xs">{{ quest.badge.name }}</span>
                    </div>
                </div>
            </div>
        </div>
    </div>
</template>

<script setup>
import {computed, ref, onMounted, onBeforeUnmount, watch, nextTick} from 'vue';

const props = defineProps({
    quest: {
        type: Object,
        default: () => ({})
    },
    isTeamQuest: {
        type: Boolean,
        default: false
    },
    completionPercentage: {
        type: Number,
        default: 0
    },
    completedSteps: {
        type: Number,
        default: 0
    },
    totalSteps: {
        type: Number,
        default: 0
    },
    showMobileInfo: {
        type: Boolean,
        default: false
    },
    categories: {
        type: Array,
        default: () => []
    },
    labels: {
        type: Array,
        default: () => []
    },
});

const emit = defineEmits(['toggle-mobile-info']);

// Helper function to format dates
const formatDate = (dateString) => {
    if (!dateString) return '';
    const date = new Date(dateString);
    return date.toLocaleDateString('en-US', {month: 'long', day: 'numeric', year: 'numeric'});
};

// Calculate total points from all categories
const totalPoints = computed(() => {
    if (!props.categories || !props.categories.length) {
        return props.quest?.total_points || 0;
    }
    return props.categories.reduce((sum, category) => sum + (category.points || 0), 0);
});

// --- Spatie Media Banner Logic ---
const spatieMedia = computed(() => {
    // Look for media in the 'cover' collection explicitly
    if (!props.quest?.media || !Array.isArray(props.quest.media)) {
        return null;
    }
    
    // Find media specifically from the 'cover' collection
    const coverMedia = props.quest.media.find(media => media.collection_name === 'cover');
    
    // If no cover media found, fallback to first media item for backwards compatibility
    return coverMedia || props.quest.media[0] || null;
});

const spatieVideoUrl = computed(() => {
    if (spatieMedia.value && spatieMedia.value.mime_type?.startsWith('video/')) {
        return spatieMedia.value.original_url;
    }
    return null;
});

const spatieImageUrl = computed(() => {
    if (spatieMedia.value && spatieMedia.value.mime_type?.startsWith('image/')) {
        return spatieMedia.value.original_url;
    }
    // Fallback if no spatie media or it's not an image/video?
    // Or rely on the v-else block in the template
    return null;
});

const hasBanner = computed(() => {
    return !!spatieVideoUrl.value || !!spatieImageUrl.value;
});

</script>
