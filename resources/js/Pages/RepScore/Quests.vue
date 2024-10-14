<script setup>
import {computed, provide, ref} from 'vue';
import {Head, usePage} from '@inertiajs/vue3';
import RepScoreLayoutFullMenu from "@/Layouts/RepScoreLayoutFullMenu.vue";
import backgroundImage from '../../../assets/rep-score/afns-bg.webp';
import StepProgressIndicator from '@/Components/StepProgressIndicator.vue';
import RepQuestRow from "@/Components/RepQuestRow.vue";
import InputStep from '@/Components/InputStep.vue';
import QuizStep from '@/Components/QuizStep.vue';

provide('backgroundImage', backgroundImage);

const page = usePage();
const reputationScoreCategory = ref(page.props.reputationScoreCategory);


const quests = ref(page.props.quests);

const selectedQuest = ref(null); // Store quest data for modal

const currentStepIndex = ref(0);

const currentStepComponent = computed(() => {
    const step = selectedQuest.value.steps[currentStepIndex.value];
    return step.script_params[0].layout === 'quiz' ? QuizStep : InputStep;
});

// Open modal method
const openModal = (quest) => {
    selectedQuest.value = quest; // Set the quest data
    window.dispatchEvent(new CustomEvent('open-modal', {
        detail: {
            hasOverlay: true,
            hasClose: true,
        },
    }));
};


// Function to go to the next step
const goToNextStep = () => {
    if (currentStepIndex.value < selectedQuest.value.steps.length - 1) {
        currentStepIndex.value += 1;
    } else {
        // Optional: Handle completion of the quest
        alert('You have completed all steps!');
    }
};

</script>

<template>
    <rep-score-layout-full-menu>
        <Head>
            <title>Reputation Score</title>
        </Head>
        <div class="flex justify-start items-end ml-1 mb-6">
            <h2 class="mt-[130px] text-xl font-semibold mr-2">All Quests:</h2>

            <svg xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24" stroke-width="1.5"
                 stroke="currentColor"
                 class="size-6 text-[#5F6368] hover:text-white cursor-pointer transition-all relative z-10">
                <path stroke-linecap="round" stroke-linejoin="round"
                      d="m11.25 11.25.041-.02a.75.75 0 0 1 1.063.852l-.708 2.836a.75.75 0 0 0 1.063.853l.041-.021M21 12a9 9 0 1 1-18 0 9 9 0 0 1 18 0Zm-9-3.75h.008v.008H12V8.25Z"/>
            </svg>
        </div>
        <div class="relative  rounded-sm "
             :style="{
          boxShadow: `0 -24px 54px -16px rgba(${reputationScoreCategory.color_rgb}, 0.49)`,
          borderColor: reputationScoreCategory.color,

        }"
        >


            <div v-for="(quest, index) in quests" :key="index">
                <RepQuestRow :quest="quest" :index="index" @openModal="openModal"/>
            </div>

        </div>

        <template v-slot:modal-content>
            <div v-if="selectedQuest">
                <StepProgressIndicator
                    :steps="['Step 1', 'Step 2', 'Success!']"
                    :currentStepIndex="currentStepIndex"
                />

                <component
                    :is="currentStepComponent"
                    :step="selectedQuest.steps[currentStepIndex]"
                    @stepCompleted="goToNextStep"
                ></component>
                {{selectedQuest}}
            </div>
        </template>
    </rep-score-layout-full-menu>
</template>
