<script setup>
import {Head} from '@inertiajs/vue3';
import RepScoreLayoutFullMenu from "@/Layouts/RepScoreLayoutFullMenu.vue";
import {router} from '@inertiajs/vue3';
import RepBadgeDisplay from '@/Components/RepBadgeDisplay.vue';
import Avatar from "@/Components/RepScore/Avatar.vue";
import {computed, ref, onMounted, onBeforeUnmount, watch, nextTick } from 'vue';
import useCategoryColors from '@/Composables/useCategoryColors';
import StepProgressIndicator from '@/Components/StepProgressIndicator.vue';
import { LucidePlay, LucideSquare } from 'lucide-vue-next';

// Import videojs for YouTube player
import videojs from 'video.js';
import 'video.js/dist/video-js.css';
import 'videojs-youtube';

// Import step components
import InputStep from '@/Components/RepScore/Steps/InputStep.vue';
import QuizStep from '@/Components/RepScore/Steps/QuizStep.vue';
import SocialLoginStep from '@/Components/RepScore/Steps/SocialLoginStep.vue';
import QuestCompleted from "@/Components/RepScore/Steps/QuestCompleted.vue";
import StepVerificationPending from "@/Components/RepScore/Steps/StepVerificationPending.vue";
import RejectedStep from "@/Components/RepScore/Steps/RejectedStep.vue";
import LockedStep from "@/Components/RepScore/Steps/LockedStep.vue";
import ExecuteActionStep from "@/Components/RepScore/Steps/ExecuteActionStep.vue";
import WatchVideoStep from "@/Components/RepScore/Steps/WatchVideoStep.vue";
import DisplayTextStep from "@/Components/RepScore/Steps/DisplayTextStep.vue";
import CardanoWalletStep from "@/Components/RepScore/Steps/CardanoWalletStep.vue";
import GenerateCodeStep from "@/Components/RepScore/Steps/GenerateCodeStep.vue";

// Import the components we'll need for the page structure
import QuestHeader from '@/Components/RepScore/Quest/QuestHeader.vue';
import QuestReward from '@/Components/RepScore/Quest/QuestReward.vue';
import QuestSteps from '@/Components/RepScore/Quest/QuestSteps.vue';
import QuestSidebar from '@/Components/RepScore/Quest/QuestSidebar.vue';

const props = defineProps({
    quest: Object,
    readOnly: { type: Boolean, default: false }
});

const { getCategoryColors } = useCategoryColors();
const currentStepIndex = ref(0);
const activeStep = ref(null);
const showVideo = ref(false);
const showMobileInfo = ref(false);
const showInviteForm = ref(false);
const inviteUsername = ref("");
const stepContentRef = ref(null);
const videoPlayerRef = ref(null);
const playerInstance = ref(null);

// --- YouTube Video (media_embed) Logic ---
const hasEmbeddedVideo = computed(() => {
    return !!props.quest?.data?.media_embed;
});

const embeddedVideoThumbnail = computed(() => {
    if (hasEmbeddedVideo.value) {
        const videoId = extractYouTubeId(props.quest.data.media_embed);
        return videoId ? `https://img.youtube.com/vi/${videoId}/maxresdefault.jpg` : null;
    }
    return null;
});

function extractYouTubeId(url) {
    if (!url) return null;
    let videoId = '';
    if (url.includes('youtu.be/')) {
        videoId = url.split('youtu.be/')[1];
    } else if (url.includes('youtube.com/watch?v=')) {
        videoId = url.split('v=')[1];
    } else if (url.includes('youtube.com/embed/')) {
        videoId = url.split('embed/')[1];
    } else {
        videoId = url; // Assume it might just be the ID
    }
    return videoId ? videoId.split('&')[0] : null;
}

const toggleVideo = () => {
    if (props.readOnly) return;
    if (hasEmbeddedVideo.value) {
        showVideo.value = !showVideo.value;
        if (showVideo.value) {
             activeStep.value = null;
             currentStepIndex.value = -1;
        }
    }
};

// New function to toggle video AND scroll
const toggleVideoAndScroll = async () => {
    if (props.readOnly) return;
    const shouldShow = !showVideo.value;
    toggleVideo(); // Toggle the state

    if (shouldShow && hasEmbeddedVideo.value) {
        // Wait for the DOM to update after showVideo changes
        await nextTick();
        stepContentRef.value?.scrollIntoView({
            behavior: "smooth",
            block: "start"
        });
    }
}

watch(showVideo, async (newValue) => {
    if (newValue) {
        await nextTick();
        initializePlayer();
    } else {
        destroyPlayer();
        // Reset logic is now primarily in setActiveStep
        // Ensure steps view is shown if video is hidden and no step was selected
        if (activeStep.value === null && currentStepIndex.value === -1) {
            currentStepIndex.value = 0; // Go back to step list view
        }
    }
});

const initializePlayer = async () => {
    if (!videoPlayerRef.value || !hasEmbeddedVideo.value) return;
    const videoId = extractYouTubeId(props.quest.data.media_embed);
    if (!videoId) return;

    if (playerInstance.value) {
        playerInstance.value.dispose();
        playerInstance.value = null;
    }

    try {
        playerInstance.value = videojs(videoPlayerRef.value, {
            controls: true,
            autoplay: true,
            preload: 'auto',
            fluid: true,
            techOrder: ['youtube'],
            sources: [{
                type: 'video/youtube',
                src: `https://www.youtube.com/watch?v=${videoId}`
            }],
            youtube: { iv_load_policy: 3, modestbranding: 1 }
        });
        playerInstance.value.ready(() => {
            playerInstance.value?.play();
        });
        playerInstance.value.on('error', (e) => {
            console.error('Video.js Error:', e);
        });
    } catch (error) {
        console.error('Error initializing video player:', error);
    }
};

const destroyPlayer = () => {
    if (playerInstance.value) {
        playerInstance.value.dispose();
        playerInstance.value = null;
    }
};

onBeforeUnmount(() => {
    destroyPlayer();
});

// --- Rest of the setup script ---

// Computed values for team information
const isTeamQuest = computed(() => {
    return !!props.quest?.data?.is_team_quest;
});

// Team members would come from the quest data
const teamMembers = computed(() => {
    return props.quest?.data?.team_members || [];
});

// Pending invitations
const pendingInvitations = computed(() => {
    return props.quest?.data?.pending_invitations || [];
});

// Calculate completion stats
const completedSteps = computed(() => {
    if (!props.quest?.data?.steps) return 0;
    return props.quest.data.steps.filter(step => step.status === 'completed').length;
});

const totalSteps = computed(() => {
    return props.quest?.data?.steps?.length || 0;
});

const completionPercentage = computed(() => {
    return Math.round((completedSteps.value / totalSteps.value) * 100) || 0;
});

// Quest categories with points
const categories = computed(() => {
    return props.quest?.data?.activities?.map(activity => {
        return {
            name: activity.category.name,
            points: activity.points,
            icon: getCategoryIcon(activity.category.id),
            color: activity.category.color
        };
    }) || [];
});

// Helper function to map category ID to icon
function getCategoryIcon(categoryId) {
    // This is a placeholder - map your real category IDs to appropriate icons
    const iconMap = {
        1: 'shield',
        2: 'award',
        3: 'users',
        // Add more mappings as needed
    };

    return iconMap[categoryId] || 'shield';
}

// Box styling from the original component
const boxStyles = computed(() => {
    const categoryId = props.quest?.data?.activities?.[0]?.category?.id;
    if (categoryId) {
        const { color_rgb } = getCategoryColors(categoryId);
        return {
            boxShadow: `0 -34px 54px -26px rgba(${color_rgb}, 0.49)`,
            borderTop: `1px solid rgb(${color_rgb})`
        };
    }
    return {};
});

// Navigation
const goBack = () => {
    router.visit('/quests');
};

// Computed property to find the first incomplete step
const firstIncompleteStepIndex = computed(() => {
    if (!props.quest?.data?.steps) return -1;
    return props.quest.data.steps.findIndex(step => step.status !== 'completed');
});

// Determine current active step id for the steps sidebar
const activeStepId = computed(() => {
    if (!activeStep.value) return null;
    return activeStep.value.step_id || null;
});

// Determine if the quest is expired
const isExpired = computed(() => {
    if (!props.quest?.data?.expires_at) return false;
    return new Date(props.quest.data.expires_at) < new Date();
});

// Component mapping for different step types
const currentStepComponent = computed(() => {
    if (!props.quest?.data?.steps || currentStepIndex.value === -1) {
        return QuestCompleted;
    }

    if (currentStepIndex.value >= props.quest.data.steps.length) {
        return QuestCompleted;
    }

    const step = props.quest.data.steps[currentStepIndex.value];

    if (step.locked) {
        return LockedStep;
    }

    if (step.status === 'pending' || step.status === 'autopending') {
        return StepVerificationPending;
    } else if (step.status === 'rejected') {
        return RejectedStep;
    } else if (step.script_params[0]?.layout === 'quiz') {
        return QuizStep;
    } else if (step.script_params[0]?.layout === 'social_login') {
        return SocialLoginStep;
    } else if (step.script_params[0]?.layout === 'execute_action') {
        // Check if this is a Cardano wallet verification step
        console.log('Execute action step detected:', {
            script_path: step.script_path,
            network: step.script_params[0]?.attributes?.parameters?.network,
            full_params: step.script_params[0]
        });
        
        // Simplified check - if it's WalletVerification script, use CardanoWalletStep
        if (step.script_path === 'WalletVerification') {
            console.log('Using CardanoWalletStep for WalletVerification');
            return CardanoWalletStep;
        }
        console.log('Using ExecuteActionStep');
        return ExecuteActionStep;
    } else if (step.script_params[0]?.layout === 'watch_video') {
        return WatchVideoStep;
    } else if (step.script_params[0]?.layout === 'display_text') {
        return DisplayTextStep;
    } else if (step.script_params[0]?.layout === 'generate_code') {
        return GenerateCodeStep;
    } else {
        return InputStep;
    }
});

// Set the active step
const setActiveStep = (stepId) => {

    showVideo.value = false;
    const stepIndex = props.quest.data.steps.findIndex(s => s.step_id === stepId);

    if (stepIndex !== -1) {
        currentStepIndex.value = stepIndex;
        activeStep.value = props.quest.data.steps[stepIndex];
    } else {
        // If stepId not found (e.g., called after closing video with no specific step)
        // Show the list or first incomplete step
        const firstIncomplete = firstIncompleteStepIndex.value;
        if (firstIncomplete !== -1 && firstIncomplete < totalSteps.value) {
            currentStepIndex.value = firstIncomplete;
            activeStep.value = props.quest.data.steps[firstIncomplete];
        } else {
            activeStep.value = null;
            currentStepIndex.value = 0; // Show step list
        }
    }

    // Scrolling for mobile
    if (window.innerWidth < 1024) {
        nextTick(() => {
            stepContentRef.value?.$el.scrollIntoView({
                behavior: "smooth",
                block: "start"
            });
        });
    }
};

// Claim a step to start working on it
const claim = (stepIndex) => {
    if (props.readOnly) return;
    showVideo.value = false;
    currentStepIndex.value = stepIndex;
    activeStep.value = props.quest.data.steps[stepIndex];
};

// Go to the next step after completion
const goToNextStep = () => {
    showVideo.value = false;
    router.reload({
        only: ['quest'],
        onSuccess: () => {
            currentStepIndex.value = firstIncompleteStepIndex.value;
            if (currentStepIndex.value === -1 || currentStepIndex.value >= props.quest.data.steps.length) {
                activeStep.value = null;
            } else {
                activeStep.value = props.quest.data.steps[currentStepIndex.value];
            }
        }
    });
};

// Reset active step (typically when clicking on the badge)
const resetActiveStep = () => {
    showVideo.value = false;
    activeStep.value = null;
    currentStepIndex.value = 0;
};

// Team management functions
const handleSendInvite = () => {
    console.log("Sending invite to:", inviteUsername.value);
    router.post(`/teams/invite`, {
        quest_id: props.quest.data.id,
        username: inviteUsername.value
    }, {
        preserveState: true,
        preserveScroll: true,
        onSuccess: () => {
            inviteUsername.value = "";
            showInviteForm.value = false;
        },
        onError: (errors) => {
            console.error("Invite error:", errors);
        }
    });
};
</script>

<template>
    <Head :title="`Quest: ${quest?.data?.title || 'Loading...'}`"/>
    <rep-score-layout-full-menu>
        <div class="flex items-center mb-6 mt-[30px]">
            <button @click="goBack" class="flex items-center text-white hover:text-primary transition-colors">
                <svg xmlns="http://www.w3.org/2000/svg" class="h-6 w-6 mr-2" fill="none" viewBox="0 0 24 24"
                     stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2"
                          d="M10 19l-7-7m0 0l7-7m-7 7h18"/>
                </svg>
                Back to Quests
            </button>
        </div>

         <div
            class="bg-[#1B1B1B] rounded overflow-hidden border-x border-b border-[#333] flex flex-col font-secondary"
            :style="boxStyles"
        >
            <quest-header
                :quest="quest.data"
                :is-team-quest="isTeamQuest"
                :completion-percentage="completionPercentage"
                :completed-steps="completedSteps"
                :total-steps="totalSteps"
                :show-mobile-info="showMobileInfo"
                @toggle-mobile-info="showMobileInfo = !showMobileInfo"
                :labels="quest.data?.labels"
                :categories="categories">

                <!-- Slot for adding button next to title -->
                <template v-slot:title-suffix>

                </template>
            </quest-header>

            <!-- Badge Award Preview -->
            <quest-reward :quest="quest.data" :categories="categories" />

            <!-- Main Quest Content Area -->
            <div class="flex flex-col lg:flex-row">
                <!-- Left Side - Steps Navigation -->
                <quest-steps
                    :steps="quest.data?.steps || []"
                    :active-step="activeStepId"
                    :is-expired="isExpired"
                    :completed-steps="completedSteps"
                    :total-steps="totalSteps"
                    :categories="categories"
                    :is-team-quest="isTeamQuest"
                    :team-members="teamMembers"
                    :pending-invitations="pendingInvitations"
                    :show-invite-form="showInviteForm"
                    :invite-username="inviteUsername"
                    @set-active-step="setActiveStep"
                    @toggle-invite-form="showInviteForm = !showInviteForm"
                    @update-invite-username="inviteUsername = $event"
                    @send-invite="handleSendInvite"
                />

                <!-- Right Side - Content (Steps or Video) -->
                <div class="flex-1" ref="stepContentRef">
                    <!-- YouTube Video Player Area -->
                    <div v-if="showVideo" class="pb-4">
                        <div class="p-4 border-b border-[#333]">
                            <h2 class="text-base font-medium flex items-center">
                                <span>Video Title</span>
                                <button
                                    v-if="showVideo"
                                    @click="resetActiveStep"
                                    class="ml-auto p-1 rounded-full hover:bg-[#333] transition-colors"
                                    aria-label="Close step">
                                    <svg class="w-4 h-4 text-[#A0A0A0]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M6 18L18 6M6 6l12 12" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </button>
                            </h2>
                        </div>
                        <div class="aspect-video relative">
                            <video ref="videoPlayerRef" class="video-js vjs-default-skin vjs-big-play-button-disabled vjs-fluid"></video>
                        </div>
                    </div>

                    <!-- Step Content Area (No thumbnail here anymore) -->
                    <template v-else>
                        <!-- About this Quest Section -->
                        <div class="p-4 border-b border-[#333]">
                            <h2 class="text-base font-medium flex items-center">
                                <span v-if="!activeStep">About this Quest</span>
                                <span v-else>{{ activeStep.title }}</span>

                                <button
                                    v-if="!props.readOnly && hasEmbeddedVideo && !activeStep"
                                    @click="toggleVideoAndScroll"
                                    class="ml-2 rounded-full text-[#F5841F] hover:bg-[#F5841F]/20 transition-colors"
                                    :aria-label="showVideo ? 'Hide Video' : 'Show Video'"
                                >
                                    <lucide-square v-if="showVideo" class="h-5 w-5" />
                                    <lucide-play v-else class="h-5 w-5" />
                                </button>

                                <span v-if="activeStep" class="ml-2 *:text-xs text-[#A0A0A0]">
                                    <span>Step {{ currentStepIndex + 1 }} of {{ totalSteps }}</span>
                                </span>

                                <button
                                    v-if="activeStep"
                                    @click="resetActiveStep"
                                    class="ml-auto p-1 rounded-full hover:bg-[#333] transition-colors"
                                    aria-label="Close step">
                                    <svg class="w-4 h-4 text-[#A0A0A0]" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2">
                                        <path d="M6 18L18 6M6 6l12 12" stroke-linecap="round" stroke-linejoin="round"/>
                                    </svg>
                                </button>
                            </h2>
                        </div>

                        <!-- Active Step Component -->
                        <div v-if="activeStep" class="p-6">
                            <div class="min-h-48">
                                <component
                                    v-if="completedSteps === totalSteps"
                                    :is="currentStepComponent"
                                    :key="`completed-${activeStep.step_id}`"
                                    :step="activeStep"
                                    :selectedQuest="quest.data"
                                />
                                <component
                                    v-else
                                    :is="currentStepComponent"
                                    :key="`active-${activeStep.step_id}`"
                                    :step="activeStep"
                                    :selectedQuest="quest.data"
                                    @stepCompleted="goToNextStep"
                                />
                            </div>
                        </div>

                        <!-- Steps List when no step is active -->
                        <div v-else class="p-6">
                            <div v-if="completedSteps === totalSteps">
                                <component
                                    :is="QuestCompleted"
                                    :step="activeStep"
                                    :selectedQuest="quest.data"
                                />
                            </div>
                            <div v-else class="bg-[#262626] p-6 rounded-lg">
                                <h3 class="text-lg font-semibold mb-4">Quest Steps</h3>
                                <div class="space-y-4">
                                    <div v-for="(step, stepIndex) in quest.data?.steps || []" :key="step.step_id || stepIndex"
                                         class="relative bg-[#222] p-4 rounded-md border border-[#353535]">
                                        <div class="flex items-start gap-4">
                                            <!-- Step Status Icon -->
                                            <div class="flex-shrink-0 mt-1">
                                                <svg v-if="step.status === 'completed'" class="h-6 w-6 text-green-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path></svg>
                                                <svg v-else-if="step.locked" class="h-6 w-6 text-gray-500" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 15v2m-6 4h12a2 2 0 002-2v-6a2 2 0 00-2-2H6a2 2 0 00-2 2v6a2 2 0 002 2zm10-10V7a4 4 0 00-8 0v4h8z"></path></svg>
                                                <span v-else class="h-6 w-6 flex items-center justify-center rounded-full border-2 border-[#F5841F] text-[#F5841F] text-xs font-bold">{{ stepIndex + 1 }}</span>
                                            </div>
                                            <!-- Step Details -->
                                            <div class="flex-1">
                                                <h4 :class="['font-semibold', step.status === 'completed' ? 'line-through text-gray-400' : 'text-white']">{{ step.title }}</h4>
                                                <p class="text-sm text-gray-400 mt-1">{{ step.description }}</p>
                                                <button v-if="!props.readOnly && step.status !== 'completed' && !step.locked && step.status != 'pending' && step.status != 'rejected' && stepIndex === firstIncompleteStepIndex"
                                                        @click="claim(stepIndex)"
                                                        class="mt-3 inline-flex items-center px-3 py-1.5 border border-transparent text-xs font-medium rounded shadow-sm text-white bg-[#F5841F] hover:bg-opacity-80 focus:outline-none focus:ring-2 focus:ring-offset-2 focus:ring-[#F5841F]">
                                                    Start Step
                                                </button>
                                                <span v-if="step.locked" class="mt-3 inline-flex items-center px-3 py-1.5 text-xs font-medium rounded text-gray-400 bg-gray-700">Locked</span>
                                                <span v-if="step.status === 'pending'" class="mt-3 inline-flex items-center px-3 py-1.5 text-xs font-medium rounded text-yellow-300 bg-yellow-800/50">Pending Verification</span>
                                                <span v-if="step.status === 'rejected'" class="mt-3 inline-flex items-center px-3 py-1.5 text-xs font-medium rounded text-red-400 bg-red-800/50">Rejected - See Feedback</span>
                                            </div>
                                        </div>
                                        <!-- Step Connector Line -->
                                        <div v-if="stepIndex !== (quest.data?.steps?.length || 0) - 1"
                                             class="absolute bottom-0 h-px bg-[#353535]" style="left: 50px; right: 24px;"></div>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>

                <!-- Right Sidebar - Desktop Only -->
                <quest-sidebar
                    :quest="quest.data"
                    :is-team-quest="isTeamQuest"
                    :team-members="teamMembers"
                    :pending-invitations="pendingInvitations"
                    :invite-username="inviteUsername"
                    :has-embedded-video="hasEmbeddedVideo"
                    :embedded-video-thumbnail="embeddedVideoThumbnail"
                    :is-video-playing="showVideo"
                    @update-invite-username="inviteUsername = $event"
                    @send-invite="handleSendInvite"
                    @show-embedded-video="toggleVideoAndScroll"
                />
            </div>
        </div>
    </rep-score-layout-full-menu>
</template>

<style>
/* Add styles for videojs if needed */
.video-js {
  width: 100%;
  /* height: 100%; */ /* Removed fixed height for fluid layout */
}
.vjs-fluid {
    padding-top: 56.25%; /* Default 16:9 aspect ratio */
    height: 0 !important;
}
.video-js .vjs-big-play-button {
    /* Customizations if desired */
}

/* Hide VideoJS Big Play Button */
.video-js .vjs-big-play-button {
    display: none !important;
}
</style>
