<template>
    <rep-score-layout-full-menu>
        <div class="flex justify-start items-end ml-1 mb-6">
            <h2 class="mt-[130px] text-xl font-semibold mr-2">Quest Preview</h2>
        </div>
        <div class="relative rounded-sm" :style="{
          boxShadow: `0 -24px 54px -16px rgba(${reputationScoreCategory.color_rgb}, 0.49)`,
          borderColor: reputationScoreCategory.color,
        }">
            <div v-for="(quest, index) in [selectedQuest]" :key="index">
                <RepQuestRow :quest="quest" :index="index" @openModal="openModal" :isPreview="isPreview"/>
            </div>
        </div>

        <div class="mt-4">
            <h3>Special Screens:</h3>
            <button @click="showSpecialScreen('completed')" class="btn">Quest Completed</button>
            <button @click="showSpecialScreen('pending')" class="btn">Verification Pending</button>
            <button @click="showSpecialScreen('rejected')" class="btn">Rejected Step</button>
            <button @click="showSpecialScreen('locked')" class="btn">Locked Step</button>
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
                        :key="selectedQuest.steps[currentStepIndex]?.step_id"
                        :step="selectedQuest.steps[currentStepIndex]"
                        :selectedQuest="selectedQuest"
                        :isPreview="isPreview"
                        @stepCompleted="goToNextStep"
                    ></component>
                </div>
            </div>
        </template>
    </rep-score-layout-full-menu>
</template>

<script setup>
import {ref, computed} from 'vue';
import {router, usePage} from '@inertiajs/vue3';
import RepQuestRow from "@/Components/RepQuestRow.vue";
import StepProgressIndicator from '@/Components/StepProgressIndicator.vue';
import QuestCompleted from '@/Components/RepScore/Steps/QuestCompleted.vue';
import LockedStep from '@/Components/RepScore/Steps/LockedStep.vue';
import StepVerificationPending from '@/Components/RepScore/Steps/StepVerificationPending.vue';
import RejectedStep from '@/Components/RepScore/Steps/RejectedStep.vue';
import QuizStep from '@/Components/RepScore/Steps/QuizStep.vue';
import SocialLoginStep from '@/Components/RepScore/Steps/SocialLoginStep.vue';
import InputStep from '@/Components/RepScore/Steps/InputStep.vue';
import RepScoreLayoutFullMenu from "@/Layouts/RepScoreLayoutFullMenu.vue";
import WatchVideoStep from '@/Components/RepScore/Steps/WatchVideoStep.vue';

const page = usePage();
const props = defineProps({
    isPreview: Boolean,
    quest: Object,
});

const reputationScoreCategory = computed(() => {
    const categories = page.props.repScoreCategories;
    const preferredRoleId = 1;
    return categories.find(category => category.id === preferredRoleId) || {};
});


const selectedQuest = ref(props.quest);
const currentStepIndex = ref(0);
const currentStepComponent = computed(() => {
    if (!selectedQuest.value || !selectedQuest.value.steps || currentStepIndex.value === -1) {
        return QuestCompleted;
    }

    if (currentStepIndex.value >= selectedQuest.value.steps.length) {
        return QuestCompleted;
    }

    const step = selectedQuest.value.steps[currentStepIndex.value];


    if (props.isPreview) {
        if (step.locked) {
            return LockedStep;
        } else if (step.status === 'pending') {
            return StepVerificationPending;
        } else if (step.status === 'rejected') {
            return RejectedStep;
        }
    }

    if (step.script_params[0]?.layout === 'quiz') {
        return QuizStep;
    } else if (step.script_params[0]?.layout === 'social_login') {
        return SocialLoginStep;
    } else if (step.script_params[0]?.layout === 'watch_video') {
        return WatchVideoStep;
    } else {
        return InputStep;
    }
});

const goToNextStep = () => {
    if (currentStepIndex.value < selectedQuest.value.steps.length - 1) {
        currentStepIndex.value += 1;
    } else {
        // Prikazujemo QuestCompleted komponentu
        currentStepIndex.value = -1;
    }
};

const openModal = (quest, stepIndex = 0) => {
    router.reload({only: ['quest']})

    selectedQuest.value = props.quest;
    currentStepIndex.value = stepIndex;

    window.dispatchEvent(new CustomEvent('open-modal', {
        detail: {
            hasOverlay: true,
            hasClose: true,
        },
    }));
};

const showSpecialScreen = (status) => {
    if (status === 'completed') {
        currentStepIndex.value = -1;
    } else {
        selectedQuest.value = {
            ...selectedQuest.value,
            steps: [{
                ...selectedQuest.value.steps[0],
                status: status,
                locked: status === 'locked',
            }],
        };
        currentStepIndex.value = 0;
    }

    window.dispatchEvent(new CustomEvent('open-modal', {
        detail: {
            hasOverlay: true,
            hasClose: true,
        },
    }));
};

</script>
<style>
.btn {
    margin-right: 10px;
    padding: 8px 16px;
    background-color: #444;
    color: white;
    border: none;
    cursor: pointer;
}

.btn:hover {
    background-color: #555;
}
</style>
