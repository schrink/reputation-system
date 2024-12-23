<script setup>
import {computed, provide, ref, watch, onMounted} from 'vue';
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

provide('backgroundImage', backgroundImage);

const page = usePage();

const reputationScoreCategory = computed(() => page.props.repScoreCategories[page.props.auth.user.profile['preferredRole'] - 1]);
const quests = computed(() => page.props.quests);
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
    } else if (step.status === 'pending') {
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

            // Find and update selectedQuest with the reloaded data
            const updatedQuest = quests.value.find(quest => quest.id === selectedQuest.value.id);

            if (updatedQuest) {
                selectedQuest.value = updatedQuest; // Replace the entire object
            }

            // Recalculate currentStepIndex
            currentStepIndex.value = firstIncompleteStepIndex.value;
            if (currentStepIndex.value === selectedQuest.value.steps.length) {
                // All steps are completed
            }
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
