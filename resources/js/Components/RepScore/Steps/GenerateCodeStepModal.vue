<template>
    <div class="min-h-60 pt-12">
        <h2 class="text-3xl text-center font-mono mb-4">{{ step.title }}</h2>

        <p class="text-center w-2/3 pb-4 m-auto text-slate-300" v-html="currentDescription"></p>

        <!-- Display the random code if available -->
        <div v-if="randomCode" class="text-center text-xl font-mono mb-4">
            {{ randomCode }}
        </div>

        <div class="flex flex-col items-center justify-center h-40">
            <RepPrimaryButton
                @click="executeAction"
                :disabled="actionExecuted"
                :color="getCategoryColors($page.props.auth.user.profile.preferredRole).color"
            >
                Continue
            </RepPrimaryButton>
        </div>
    </div>
</template>

<script setup>
import {ref, computed, watch, onMounted} from 'vue';
import RepPrimaryButton from '@/Components/RepPrimaryButton.vue';
import {usePage} from '@inertiajs/vue3';
import axios from 'axios';
import { toast } from 'vue3-toastify';
import useCategoryColors from '@/Composables/useCategoryColors';

const {getCategoryColors} = useCategoryColors();
const $page = usePage();

const props = defineProps({
    step: Object,
});

const emit = defineEmits(['stepCompleted']);

const actionExecuted = ref(false);
const scriptParams = props.step.script_params[0];
const currentDescription = computed(() => scriptParams.attributes.description);

// Create a reactive variable for the code
const randomCode = ref('');

// Helper function to generate a code in the format 123-ABC-345
const generateRandomCode = () => {
    // Generates a three-digit number with leading zeros if necessary
    const randomDigits = () => String(Math.floor(Math.random() * 1000)).padStart(3, '0');

    // Generates three random uppercase letters
    const randomLetters = () => {
        let letters = '';
        for (let i = 0; i < 3; i++) {
            letters += String.fromCharCode(65 + Math.floor(Math.random() * 26));
        }
        return letters;
    };

    return `${randomDigits()}-${randomLetters()}-${randomDigits()}`;
};

// Generate the code when the component mounts
onMounted(() => {
    randomCode.value = generateRandomCode();
});

// Optionally, regenerate the code when the step changes
watch(
    () => props.step,
    () => {
        actionExecuted.value = false;
        randomCode.value = generateRandomCode();
    }
);

const executeAction = async () => {
    try {
        const response = await axios.post('/api/quests/verify', {
            verifier_type: scriptParams.layout,
            code: randomCode.value,
            step_id: props.step.step_id,
        });

        if (response.data.status === 'completed') {
            actionExecuted.value = true;
            emit('stepCompleted'); // Notify parent component
        } else {
            console.log('Code generation not completed:', response.data);
            toast.info('Code verification failed. Please try again.', {
                position: 'top-right',
                autoClose: 5000
            });
        }
    } catch (error) {
        console.error('Error executing action:', error);
    }
};
</script> 