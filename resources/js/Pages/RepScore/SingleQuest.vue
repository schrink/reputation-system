<script setup>
import {Head} from '@inertiajs/vue3';
import RepScoreLayoutFullMenu from "@/Layouts/RepScoreLayoutFullMenu.vue";
import {router} from '@inertiajs/vue3';
import RepBadgeDisplay from '@/Components/RepBadgeDisplay.vue';
import Avatar from "@/Components/RepScore/Avatar.vue";
import {computed, ref} from 'vue';
import useCategoryColors from '@/Composables/useCategoryColors';
import StepProgressIndicator from '@/Components/StepProgressIndicator.vue';
import InputStepModal from '@/Components/RepScore/Steps/InputStepModal.vue';
import QuizStepModal from '@/Components/RepScore/Steps/QuizStepModal.vue';
import SocialLoginStepModal from '@/Components/RepScore/Steps/SocialLoginStepModal.vue';
import QuestCompletedModal from "@/Components/RepScore/Steps/QuestCompletedModal.vue";
import StepVerificationPendingModal from "@/Components/RepScore/Steps/StepVerificationPendingModal.vue";
import RejectedStepModal from "@/Components/RepScore/Steps/RejectedStepModal.vue";
import LockedStepModal from "@/Components/RepScore/Steps/LockedStepModal.vue";
import ExecuteActionStepModal from "@/Components/RepScore/Steps/ExecuteActionStepModal.vue";
import WatchVideoStepModal from "@/Components/RepScore/Steps/WatchVideoStepModal.vue";
import DisplayTextStepModal from "@/Components/RepScore/Steps/DisplayTextStepModal.vue";
import GenerateCodeStepModal from "@/Components/RepScore/Steps/GenerateCodeStepModal.vue";

const props = defineProps({
    quest: Object,
    readOnly: { type: Boolean, default: false }
});

const { getCategoryColors } = useCategoryColors();
const currentStepIndex = ref(0);
const activeStep = ref(null);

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

const goBack = () => {
    router.visit('/quests');
};

// Computed property to find the first incomplete step
const firstIncompleteStepIndex = computed(() => {
    if (!props.quest?.data?.steps) return -1;
    return props.quest.data.steps.findIndex(step => step.status !== 'completed');
});

// Determine step title class
const stepTitleClass = (step) => {
    return step.status === 'completed' ? 'line-through' : '';
};

const stepsHeading = computed(() => {
    const stepCount = props.quest?.data?.steps?.length || 0;
    return `Step${stepCount !== 1 ? 's' : ''} `;
});

const currentStepComponent = computed(() => {
    if (!props.quest?.data?.steps || currentStepIndex.value === -1) {
        return QuestCompletedModal;
    }

    if (currentStepIndex.value >= props.quest.data.steps.length) {
        return QuestCompletedModal;
    }

    const step = props.quest.data.steps[currentStepIndex.value];

    if (step.locked) {
        return LockedStepModal;
    }

    if (step.status === 'completed') {
        return QuestCompletedModal;
    } else if (step.status === 'pending' || step.status === 'autopending') {
        return StepVerificationPendingModal;
    } else if (step.status === 'rejected') {
        return RejectedStepModal;
    } else if (step.script_params[0]?.layout === 'quiz') {
        return QuizStepModal;
    } else if (step.script_params[0]?.layout === 'social_login') {
        return SocialLoginStepModal;
    } else if (step.script_params[0]?.layout === 'execute_action') {
        return ExecuteActionStepModal;
    } else if (step.script_params[0]?.layout === 'watch_video') {
        return WatchVideoStepModal;
    } else if (step.script_params[0]?.layout === 'display_text') {
        return DisplayTextStepModal;
    } else if (step.script_params[0]?.layout === 'generate_code') {
        return GenerateCodeStepModal;
    } else {
        return InputStepModal;
    }
});

const claim = (stepIndex) => {
    if (props.readOnly) return; // Disable interactions in read-only mode
    currentStepIndex.value = stepIndex;
    activeStep.value = props.quest.data.steps[stepIndex];
};

const goToNextStep = () => {
    router.reload({
        only: ['quest'],
        onSuccess: () => {
            currentStepIndex.value = firstIncompleteStepIndex.value;
            if (currentStepIndex.value === props.quest.data.steps.length) {
                activeStep.value = null;
            } else {
                activeStep.value = props.quest.data.steps[currentStepIndex.value];
            }
        }
    });
};

const resetActiveStep = () => {
    activeStep.value = null;
    currentStepIndex.value = 0;
};
</script>

<template>
    <rep-score-layout-full-menu>
        <Head>
            <title>{{ quest.data?.title }} - Quest</title>
        </Head>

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

        <!-- Quest Box -->
        <div
            class="bg-[#1B1B1B] p-[110px] pb-[70px] mb-6 rounded border-x border-b border-[#333] flex flex-col gap-8 font-secondary"
            :style="boxStyles"
        >
            <div class="flex flex-col gap-8">
                <div class="flex">
                    <!-- Left Side: Icon, Title, Description -->
                    <div class="flex-1 ">
                        <div class="mb-4">
                            <RepBadgeDisplay
                                :badge-data="quest.data?.badge"
                                size="medium"
                                :animations="{ mouseenter: 'highlightBadge' }"
                                class="w-20 h-20 cursor-pointer"
                                @click="resetActiveStep"
                            />
                        </div>
                        <h3 class="text-2xl text-white font-medium mb-2 mt-10">{{ quest.data?.title }}</h3>
                        <p class="text-white text-sm">{{ quest.data?.description }}</p>
                    </div>

                    <!-- Right Side: Categories & Activities -->
                    <div class="w-full md:w-1/3 space-y-6">
                        <!-- Categories -->
                        <div class="bg-[#262626] p-4 rounded-sm">
                            <h4 class="text-rep_ash text-sm mb-3">Categories:</h4>
                            <div v-for="activity in quest.data?.activities || []" :key="activity.id"
                                 class="flex items-center justify-between mb-2 text-white">
                                <div class="flex items-center">
                                    <div
                                        class="w-6 h-6 rounded-full overflow-hidden flex items-center justify-center mr-2"
                                        :style="{ backgroundColor: activity.category.color }">
                                        <Avatar :category-id="activity.category.id" :size="24"/>
                                    </div>
                                    <span class="text-sm">{{ activity.category.name }}</span>
                                </div>
                                <span class="text-sm">{{ activity.points }} pt</span>
                            </div>
                        </div>

                        <!-- Activities -->
                        <div class="bg-[#262626] p-4 rounded-sm">
                            <h4 class="text-rep_ash text-sm mb-3">Activities:</h4>
                            <div class="inline-block space-y-2">
                                <div v-for="activity in quest.data?.activities || []" :key="activity.id"
                                     class="bg-[#3A3A3A] text-white text-xs px-3 py-1 rounded-md">
                                    {{ activity.name }}
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Steps Section -->
                <div>
                    <h4 class="text-white pt-4">{{ stepsHeading }}<span class="text-rep_ash">({{
                            quest.data?.steps?.length || 0
                        }})</span></h4>

                    <!-- Active Step Component -->
                    <div v-if="activeStep" class="mt-6 mb-8 bg-[#262626] p-6 rounded-lg">
                        <StepProgressIndicator
                            v-if="quest.data.steps.length > 1"
                            :steps="quest.data.steps"
                            :currentStepIndex="currentStepIndex"
                        />
                        <div class="min-h-48 mt-6">
                            <component
                                :is="currentStepComponent"
                                :key="activeStep?.step_id"
                                :step="activeStep"
                                :selectedQuest="quest.data"
                                @stepCompleted="goToNextStep"
                            />
                        </div>
                    </div>

                    <!-- Steps List -->
                    <div v-else class="bg-[#222222] rounded-lg mt-6 px-8 py-2">
                        <div v-for="(step, stepIndex) in quest.data?.steps || []"
                             :key="stepIndex"
                             class="relative flex items-start py-6">
                            <!-- Connector Lines -->
                            <div v-if="stepIndex !== 0"
                                 class="absolute left-[14px] w-[2px] h-1/2 top-0 border-l border-dashed border-white/40"></div>
                            <div v-if="stepIndex !== (quest.data?.steps?.length || 0) - 1"
                                 class="absolute left-[14px] w-[2px] h-1/2 bottom-0 border-l border-dashed border-white/40"></div>

                            <!-- Step Number -->
                            <div
                                class="flex-shrink-0 flex items-center justify-center w-7 h-7 bg-[#F5841F] text-white font-bold rounded-full relative z-10">
                                {{ stepIndex + 1 }}
                            </div>

                            <!-- Step Content -->
                            <div class="ml-4 flex flex-col sm:flex-row justify-between items-start sm:items-center w-full">
                                <div class="flex-1 mb-2 sm:mb-0">
                                    <span :class="['text-lg font-medium text-gray-200', stepTitleClass(step)]">{{
                                            step.title
                                        }}</span>
                                    <p class="text-sm text-rep_ash">{{ step.description }}</p>
                                </div>
                                <button v-if="!props.readOnly && stepIndex === firstIncompleteStepIndex"
                                        @click="claim(stepIndex)"
                                        class="border border-primary hover:bg-rep_primary transition-all text-white text-sm font-mono px-6 py-1.5 rounded-sm w-full sm:w-auto mt-2 sm:mt-0">
                                    Start Quest
                                </button>
                                <div v-else-if="step.status === 'completed'" class="text-green-500 text-sm font-semibold">
                                    Completed
                                </div>
                                <div v-else class="text-rep_ash mr-16 text-xl">
                                    <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24"
                                         stroke-width="1.5" stroke="currentColor" class="w-5 h-5">
                                        <path stroke-linecap="round" stroke-linejoin="round"
                                              d="M16.5 10.5V6.75a4.5 4.5 0 10-9 0v3.75m-.75 11.25h10.5a2.25 2.25 0 002.25-2.25v-6.75a2.25 2.25 0 00-2.25-2.25H6.75a2.25 2.25 0 00-2.25 2.25v6.75a2.25 2.25 0 002.25 2.25z"/>
                                    </svg>
                                </div>
                            </div>

                            <!-- Bottom Border -->
                            <div v-if="stepIndex !== (quest.data?.steps?.length || 0) - 1"
                                 class="absolute bottom-0 h-px bg-[#353535]" style="left: 50px; right: 24px;"></div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </rep-score-layout-full-menu>
</template>
