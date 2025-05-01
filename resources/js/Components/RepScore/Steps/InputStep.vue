<template>
    <div class="min-h-60 pt-12">
        <h2 class="text-3xl text-center font-mono">{{ step.title }}</h2>
        <div class="text-sm mt-4 mb-8 text-center w-3/4 m-auto" v-html="parsedDescription"></div>

        <!-- Progress Dots -->
        <div class="flex justify-center m-4" v-if="screens.length > 1">
            <span
                v-for="(screen, index) in screens"
                :key="index"
                class="w-3 h-3 rounded-full mx-1"
                :style="{
                    backgroundColor: currentScreenIndex === index ? getCategoryColors($page.props.auth.user.profile.preferredRole).color : '#94a3b8',
                    boxShadow: currentScreenIndex === index ? `0 0 10px ${getCategoryColors($page.props.auth.user.profile.preferredRole).color}` : 'none'
                }"
            ></span>
        </div>

        <p class="text-center w-2/3 pb-4 m-auto text-slate-300">{{ currentDescription }}</p>
        <!-- Display the current set of input fields in the current screen -->
        <div v-for="(field, index) in currentFields" :key="index" class="mb-4 w-5/6 m-auto">
            <component
                :is="getFieldComponent(field.attributes.type)"
                v-model="formData[field.attributes.key]"
                :placeholder="field.attributes.label"
                :field="field"
                class="w-full p-2 mb-2 rounded"
            />
        </div>

        <!-- Navigation Buttons -->
        <div class="flex mt-4 space-x-5" :class="currentScreenIndex > 0 ? 'justify-center' : 'justify-center'">
            <RepPrimaryButton
                v-if="currentScreenIndex > 0"
                @click="previousScreen"
                :disabled="currentScreenIndex === 0"
                :color="getCategoryColors($page.props.auth.user.profile.preferredRole).color"
                :inversed="true"
            >
                Back
            </RepPrimaryButton>

            <RepPrimaryButton
                v-if="isLastScreen"
                @click="submitAllData"
                :disabled="!allFieldsFilled"
                :color="getCategoryColors($page.props.auth.user.profile.preferredRole).color"
            >
                Submit
            </RepPrimaryButton>

            <RepPrimaryButton
                v-else
                @click="nextScreen"
                :color="getCategoryColors($page.props.auth.user.profile.preferredRole).color"
            >
                Next
            </RepPrimaryButton>
        </div>
    </div>
</template>

<script setup>
import {ref, computed, inject, onMounted} from 'vue';
import RepPrimaryButton from '@/Components/RepPrimaryButton.vue';
import {usePage, router} from '@inertiajs/vue3';
import useCategoryColors from '@/Composables/useCategoryColors';

const {getCategoryColors} = useCategoryColors();

const $page = usePage();
const reputationScoreCategory = $page.props.reputationScoreCategory;


import TextInput from '@/Components/RepScore/Inputs/TextInput.vue';
import EmailInput from '@/Components/RepScore/Inputs/EmailInput.vue';
import PasswordInput from '@/Components/RepScore/Inputs/PasswordInput.vue';
import TextareaInput from '@/Components/RepScore/Inputs/TextareaInput.vue';
import FileInput from '@/Components/RepScore/Inputs/FileInput.vue';
import ImageInput from '@/Components/RepScore/Inputs/ImageInput.vue';
import CodeInput from '@/Components/RepScore/Inputs/CodeInput.vue';
import HiddenInput from '@/Components/RepScore/Inputs/HiddenInput.vue';

const backgroundImage = inject('backgroundImage', '');
const props = defineProps({
    step: Object,
    isPreview: Boolean,
});

const emit = defineEmits(['stepCompleted']);
const screens = ref(props.step.script_params[0].attributes.screens);
const scriptParams = props.step.script_params[0];
const currentScreenIndex = ref(0);
const formData = ref({});

// Initialize formData with keys from all fields across screens
screens.value.forEach(screen => {
    screen.attributes.fields.forEach(field => {
        formData.value[field.attributes.key] = ''; // Empty initial value for each field
    });
});

onMounted(() => {
    const urlParams = new URLSearchParams(window.location.search);
    Object.keys(formData.value).forEach(key => {
        if (urlParams.has(key)) {
            formData.value[key] = urlParams.get(key);
        }
    });
});

const urlRegex = /(https?:\/\/[^\s]+)/g;

const parsedDescription = computed(() => {
    return props.step.description?.replace(urlRegex, '<a href="$1" target="_blank" class="text-rep_primary hover:text-rep_primary_accent" rel="noopener noreferrer">$1</a>');
});

const currentFields = computed(() => screens.value[currentScreenIndex.value].attributes.fields);
const currentDescription = computed(() => screens.value[currentScreenIndex.value].attributes.description);
const isLastScreen = computed(() => currentScreenIndex.value === screens.value.length - 1);

const allFieldsFilled = computed(() => {
    return Object.values(formData.value).every(value => value.trim() !== '');
});

const nextScreen = () => {
    if (currentScreenIndex.value < screens.value.length - 1) {
        currentScreenIndex.value += 1;
    }
};

const previousScreen = () => {
    if (currentScreenIndex.value > 0) {
        currentScreenIndex.value -= 1;
    }
};

const submitAllData = async () => {
    try {
        const response = await axios.post('/api/quests/verify', {
            verifier_type: scriptParams.layout,
            script_path: props.step.script_path,
            step_id: props.step.step_id,
            inputs: formData.value
        });

        if (response.data.status === 'completed' || response.data.status === 'pending' || response.data.status === 'autopending') {
            emit('stepCompleted'); // Emit to notify parent
        } else {
            // alert('Step was rejected.');
            router.reload(); // Reload page using Inertia router
        }

    } catch (error) {
        console.error('Error submitting form data:', error);
    }
};

// Get the component based on the field type
const getFieldComponent = (type) => {
    switch (type) {
        case 'text':
            return TextInput;
        case 'hidden':
            return HiddenInput;
        case 'email':
            return EmailInput;
        case 'password':
            return PasswordInput;
        case 'textarea':
            return TextareaInput;
        case 'file':
            return FileInput;
        case 'image':
            return ImageInput;
        case 'code':
            return CodeInput;
        default:
            return TextInput;
    }
};
</script>
