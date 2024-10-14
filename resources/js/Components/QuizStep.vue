<template>
    <div>
        <p class="text-white mb-4">{{ currentQuestionText }}</p>
        <div class="grid grid-cols-2 gap-4">
            <button
                v-for="(answer, index) in currentAnswers"
                :key="index"
                @click="selectedAnswers[currentQuestionIndex] = answer.key"
                :class="[
                    'p-2 rounded',
                    selectedAnswers[currentQuestionIndex] === answer.key ? 'bg-blue-500 text-white' : 'bg-gray-800 text-white'
                ]"
            >
                {{ answer.attributes.answer_text }}
            </button>
        </div>

        <div class="flex justify-between mt-4">
            <button
                class="bg-gray-500 text-white p-2 rounded"
                @click="previousQuestion"
                :disabled="currentQuestionIndex === 0"
            >
                Back
            </button>

            <button
                v-if="isLastQuestion"
                class="bg-green-500 text-white p-2 rounded"
                @click="submitAllAnswers"
                :disabled="!allQuestionsAnswered"
            >
                Submit All
            </button>

            <button
                v-else
                class="bg-green-500 text-white p-2 rounded"
                @click="nextQuestion"
            >
                Next
            </button>
        </div>

        <!-- Progress Dots -->
        <div class="flex justify-center mt-4">
            <span
                v-for="(question, index) in questions"
                :key="index"
                :class="[
                    'w-3 h-3 rounded-full mx-1',
                    currentQuestionIndex === index ? 'bg-blue-500' : 'bg-gray-500'
                ]"
            ></span>
        </div>
    </div>
</template>

<script setup>
import { ref, computed } from 'vue';
import axios from 'axios';

const props = defineProps({
    step: Object,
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
