<script setup>
import {computed, provide, ref, watch, onMounted, nextTick} from 'vue';
import {Head, usePage, router} from '@inertiajs/vue3';
import RepScoreLayoutFullMenu from "@/Layouts/RepScoreLayoutFullMenu.vue";
import backgroundImage from '../../../assets/rep-score/afns-bg.webp';
import StepProgressIndicator from '@/Components/StepProgressIndicator.vue';
import RepQuestRow from "@/Components/RepQuestRow.vue";
import InputStep from '@/Components/RepScore/Steps/InputStep.vue';
import QuizStep from '@/Components/RepScore/Steps/QuizStep.vue';
import SocialLoginStep from '@/Components/RepScore/Steps/SocialLoginStep.vue';
import QuestCompleted from "@/Components/RepScore/Steps/QuestCompleted.vue";
import StepVerificationPending from "@/Components/RepScore/Steps/StepVerificationPending.vue";
import RejectedStep from "@/Components/RepScore/Steps/RejectedStep.vue";
import LockedStep from "@/Components/RepScore/Steps/LockedStep.vue";
import {differenceInHours} from 'date-fns';
import ExecuteActionStep from "@/Components/RepScore/Steps/ExecuteActionStep.vue";
import WatchVideoStep from "@/Components/RepScore/Steps/WatchVideoStep.vue";
import DisplayTextStep from "@/Components/RepScore/Steps/DisplayTextStep.vue";
import GenerateCodeStep from "@/Components/RepScore/Steps/GenerateCodeStep.vue";

provide('backgroundImage', backgroundImage);

const page = usePage();

const reputationScoreCategory = computed(() => page.props.repScoreCategories[page.props.auth.user.profile['preferredRole'] - 1]);
const quests = computed(() => page.props.quests);
const lockedQuests = computed(() => page.props.lockedQuests);
const openQuest = page.props.openQuest;
const selectedQuest = ref(null);
const currentStepIndex = ref(0);

onMounted(() => {
    if (openQuest) {
        openModal(openQuest);
        selectedQuest.value = openQuest;
    }
});

const currentStepComponent = computed(() => {
    if (!selectedQuest.value || !selectedQuest.value.steps || currentStepIndex.value === -1) {
        return QuestCompleted;
    }

    if (currentStepIndex.value >= selectedQuest.value.steps.length) {
        return QuestCompleted;
    }

    const step = selectedQuest.value.steps[currentStepIndex.value];

    if (step.locked) {
        return LockedStep;
    }

    if (step.status === 'completed') {
        return QuestCompleted;
    } else if (step.status === 'pending' || step.status === 'autopending') {
        return StepVerificationPending;
    } else if (step.status === 'rejected') {
        return RejectedStep;
    } else if (step.script_params[0]?.layout === 'quiz') {
        return QuizStep;
    } else if (step.script_params[0]?.layout === 'social_login') {
        return SocialLoginStep;
    } else if (step.script_params[0]?.layout === 'execute_action') {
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

// Computed property to find the first incomplete step index
const firstIncompleteStepIndex = computed(() => {
    if (!selectedQuest.value || !selectedQuest.value.steps) return -1;
    const index = selectedQuest.value.steps.findIndex(step => step.status !== 'completed');
    return index !== -1 ? index : selectedQuest.value.steps.length;
});

// Open modal method
const openModal = (quest) => {
    selectedQuest.value = quest;
    currentStepIndex.value = firstIncompleteStepIndex.value;
    window.dispatchEvent(new CustomEvent('open-modal', {
        detail: {
            hasOverlay: true,
            hasClose: true,
        },
    }));
};

// Function to go to the next step
const goToNextStep = () => {


    router.reload({
        only: ['quests'],
        onSuccess: () => {

            nextTick(() => {
                // Find and update selectedQuest with the reloaded data
                const updatedQuest = Object.values(quests.value).find(
                    quest => quest.id === selectedQuest.value.id
                );

                if (updatedQuest) {
                    selectedQuest.value = updatedQuest; // Replace the entire object
                }

                // Recalculate currentStepIndex
                currentStepIndex.value = firstIncompleteStepIndex.value;
                if (currentStepIndex.value === selectedQuest.value.steps.length) {
                    // All steps are completed
                }
            });

        }
    });


};
</script>

<template>
    <rep-score-layout-full-menu>
        <Head>
            <title>Reputation Score</title>
        </Head>
        <div class="flex justify-start items-end ml-1 mb-6">
            <h2 class="mt-[130px] text-xl font-semibold mr-2">Your Available Quests:</h2>
            <!-- Your SVG icon -->
        </div>
        <div class="relative rounded-sm" :style="{
      boxShadow: `0 -24px 54px -16px rgba(${reputationScoreCategory.color_rgb}, 0.49)`,
      borderColor: reputationScoreCategory.color,
    }">
            <div v-for="(quest, index) in quests" :key="index">
                <RepQuestRow :quest="quest" :index="index" @openModal="openModal"
                             :selected="selectedQuest?.id == quest.id"/>
            </div>
        </div>

        <div class="flex justify-start items-end ml-1 mb-6" v-if="lockedQuests">
            <svg width="32" height="32" viewBox="0 0 32 32" fill="none" xmlns="http://www.w3.org/2000/svg">
                <path
                    d="M7.9987 29.333C7.26536 29.333 6.63759 29.0719 6.11536 28.5497C5.59314 28.0275 5.33203 27.3997 5.33203 26.6663V13.333C5.33203 12.5997 5.59314 11.9719 6.11536 11.4497C6.63759 10.9275 7.26536 10.6663 7.9987 10.6663H9.33203V7.99967C9.33203 6.15523 9.98203 4.58301 11.282 3.28301C12.582 1.98301 14.1543 1.33301 15.9987 1.33301C17.8431 1.33301 19.4154 1.98301 20.7154 3.28301C22.0154 4.58301 22.6654 6.15523 22.6654 7.99967V10.6663H23.9987C24.732 10.6663 25.3598 10.9275 25.882 11.4497C26.4043 11.9719 26.6654 12.5997 26.6654 13.333V26.6663C26.6654 27.3997 26.4043 28.0275 25.882 28.5497C25.3598 29.0719 24.732 29.333 23.9987 29.333H7.9987ZM15.9987 22.6663C16.732 22.6663 17.3598 22.4052 17.882 21.883C18.4043 21.3608 18.6654 20.733 18.6654 19.9997C18.6654 19.2663 18.4043 18.6386 17.882 18.1163C17.3598 17.5941 16.732 17.333 15.9987 17.333C15.2654 17.333 14.6376 17.5941 14.1154 18.1163C13.5931 18.6386 13.332 19.2663 13.332 19.9997C13.332 20.733 13.5931 21.3608 14.1154 21.883C14.6376 22.4052 15.2654 22.6663 15.9987 22.6663ZM11.9987 10.6663H19.9987V7.99967C19.9987 6.88856 19.6098 5.94412 18.832 5.16634C18.0543 4.38856 17.1098 3.99967 15.9987 3.99967C14.8876 3.99967 13.9431 4.38856 13.1654 5.16634C12.3876 5.94412 11.9987 6.88856 11.9987 7.99967V10.6663Z"
                    fill="white"/>
            </svg>

            <h2 class="mt-[40px] text-xl font-semibold ml-2">Locked Quests:</h2>
            <!-- Your SVG icon -->
        </div>
        <div class="relative rounded-sm" :style="{
      boxShadow: `0 -24px 54px -16px rgba(${reputationScoreCategory.color_rgb}, 0.49)`,
      borderColor: reputationScoreCategory.color,
    }">
            <div v-for="(quest, ind) in lockedQuests" :key="`locked-${ind}`">
                <RepQuestRow :quest="quest" :index="ind" :locked="true"
                />
            </div>
        </div>

        <template v-slot:modal-content>
            <div v-if="selectedQuest?.steps">
                <h2 class="text-xl font-semibold mb-4" v-if="currentStepIndex.value">{{ selectedQuest.title }}</h2>
                <StepProgressIndicator
                    v-if="selectedQuest.steps.length > 1 && currentStepIndex.value"
                    :steps="selectedQuest.steps"
                    :currentStepIndex="currentStepIndex"
                />

                <div class="min-h-48">
                    <component
                        :is="currentStepComponent"
                        :step="selectedQuest.steps[currentStepIndex]"
                        :selectedQuest="selectedQuest"
                        @stepCompleted="goToNextStep"
                    ></component>
                </div>
            </div>
        </template>
    </rep-score-layout-full-menu>
</template>
