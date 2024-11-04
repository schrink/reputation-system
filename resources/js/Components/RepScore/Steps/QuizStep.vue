<template>
    <div class="min-h-60 pt-12 ">
        <h2 class="text-3xl text-center font-mono">{{ step.title }}</h2>
        <div class="text-sm mt-4 text-center w-3/4 m-auto">{{ step.description }}</div>
        <!-- Progress Dots -->
        <div class="flex justify-center m-4" v-if="questions.length > 1">
             <span
                 v-for="(question, index) in questions"
                 :key="index"
                 class="w-3 h-3 rounded-full mx-1"
                 :style="{
                    backgroundColor: currentQuestionIndex === index ? getCategoryColors($page.props.auth.user.profile.preferredRole).color : '#94a3b8',
                    boxShadow: currentQuestionIndex === index ? `0 0 10px ${getCategoryColors($page.props.auth.user.profile.preferredRole).color}` : 'none'
                }"
             ></span>
        </div>

        <p
            class="text-white mb-4 p-6 mt-6 rounded"
            :style="{
                    background: `linear-gradient(rgba(${getCategoryColors($page.props.auth.user.profile.preferredRole).color_rgb}, 0.7), rgba(${getCategoryColors($page.props.auth.user.profile.preferredRole).color_rgb}, 0.5)), url(${backgroundImage})`,
                    backgroundSize: 'cover',
                    backgroundRepeat: 'no-repeat',
                    backgroundPosition: 'center',
                    opacity: 1
                }"
        >
            {{ currentQuestionText }}
        </p>

        <div class="grid grid-cols-2 gap-4 text-black">
            <button
                v-for="(answer, index) in currentAnswers"
                :key="index"
                @click="selectedAnswers[currentQuestionIndex] = answer.key"
                :class="[
                    'p-2 rounded',
                    selectedAnswers[currentQuestionIndex] === answer.key ? 'bg-gray-300 text-black' : 'bg-white text-black'
                ]"
            >
                {{ answer.attributes.answer_text }}
            </button>
        </div>

        <div class="flex mt-4" :class="currentQuestionIndex > 0 ? 'justify-between' : 'justify-end'">
            <RepPrimaryButton
                v-if="currentQuestionIndex > 0"
                @click="previousQuestion"
                :disabled="currentQuestionIndex === 0"
                :color="getCategoryColors($page.props.auth.user.profile.preferredRole).color"
                :inversed="true"
            >
                Back
            </RepPrimaryButton>

            <RepPrimaryButton
                v-if="questions.length === 1"
                @click="submitAllAnswers"
                :disabled="!allQuestionsAnswered"
                :color="getCategoryColors($page.props.auth.user.profile.preferredRole).color"
            >
                Submit Answer
            </RepPrimaryButton>

            <RepPrimaryButton
                v-else-if="isLastQuestion"
                @click="submitAllAnswers"
                :disabled="!allQuestionsAnswered"
                :color="getCategoryColors($page.props.auth.user.profile.preferredRole).color"
            >
                Submit Answers
            </RepPrimaryButton>

            <RepPrimaryButton
                v-else
                @click="nextQuestion"
                :color="getCategoryColors($page.props.auth.user.profile.preferredRole).color"
            >
                Next
            </RepPrimaryButton>
        </div>


    </div>
</template>

<script setup>
import {ref, computed, inject} from 'vue';
import {usePage} from "@inertiajs/vue3";
import axios from 'axios';
import RepPrimaryButton from '@/Components/RepPrimaryButton.vue';
import useCategoryColors from '@/Composables/useCategoryColors';
const { getCategoryColors } = useCategoryColors();

const backgroundImage = inject('backgroundImage', '')

const $page = usePage();
const reputationScoreCategory = $page.props.reputationScoreCategory;

const props = defineProps({
    step: Object,
     isPreview: Boolean,
});

const emit = defineEmits(['stepCompleted']);

const questions = ref(props.step.script_params[0].attributes.questions);
const currentQuestionIndex = ref(0);
const selectedAnswers = ref(Array(questions.value.length).fill(null));

// Computed for the current question text and answers
const currentQuestionText = computed(() => questions.value[currentQuestionIndex.value].attributes.question_text);
const currentAnswers = computed(() => questions.value[currentQuestionIndex.value].attributes.answers);

// Check if all questions have been answered
const allQuestionsAnswered = computed(() => selectedAnswers.value.every(answer => answer !== null));

// Determine if the current question is the last one
const isLastQuestion = computed(() => currentQuestionIndex.value === questions.value.length - 1);

// Navigation functions
const nextQuestion = () => {
    if (currentQuestionIndex.value < questions.value.length - 1) {
        currentQuestionIndex.value += 1;
    }
};

const previousQuestion = () => {
    if (currentQuestionIndex.value > 0) {
        currentQuestionIndex.value -= 1;
    }
};

// Submit all answers at once
const submitAllAnswers = async () => {
    try {
        const response = await axios.post('/api/quests/check-answer', {
            step_id: props.step.step_id,
            answers: selectedAnswers.value,
        });

        if (response.data.is_correct) {
            emit('stepCompleted'); // Emit to notify parent
        } else {
            alert('Some answers are incorrect. Please try again.');
        }
    } catch (error) {
        console.error('Error submitting answers:', error);
    }
};
</script>
