<template>
    <div>
        <!-- Display the current set of input fields -->
        <div v-for="(field, index) in currentFields" :key="index" class="mb-4">
            <input
                v-model="formData[field.key]"
                :placeholder="field.attributes.label"
                class="bg-gray-900 p-2 mb-2 rounded w-full"
            />
        </div>

        <!-- Navigation Buttons -->
        <div class="flex justify-between mt-4">
            <button
                class="bg-gray-500 text-white p-2 rounded"
                @click="previousSection"
                :disabled="currentSectionIndex === 0"
            >
                Back
            </button>

            <button
                v-if="!isLastSection"
                class="bg-green-500 text-white p-2 rounded"
                @click="nextSection"
            >
                Next
            </button>

            <button
                v-else
                class="bg-blue-500 text-white p-2 rounded"
                @click="submitAllData"
            >
                Submit All
            </button>
        </div>

        <!-- Progress Dots -->
        <div class="flex justify-center mt-4">
            <span
                v-for="(section, index) in sections"
                :key="index"
                :class="[
                    'w-3 h-3 rounded-full mx-1',
                    currentSectionIndex === index ? 'bg-blue-500' : 'bg-gray-500'
                ]"
            ></span>
        </div>
    </div>
</template>

<script setup>
import { ref, computed } from 'vue';

const props = defineProps({
    step: Object,
});

const emit = defineEmits(['stepCompleted']);

// Extract sections from the step data
const sections = ref(props.step.script_params);
const currentSectionIndex = ref(0);
const formData = ref({});

// Initialize formData with keys from all fields across sections
sections.value.forEach(section => {
    section.attributes.fields.forEach(field => {
        formData.value[field.key] = ''; // Empty initial value for each field
    });
});

// Computed properties for the current section fields
const currentFields = computed(() => sections.value[currentSectionIndex.value].attributes.fields);
const isLastSection = computed(() => currentSectionIndex.value === sections.value.length - 1);

// Navigation functions
const nextSection = () => {
    if (currentSectionIndex.value < sections.value.length - 1) {
        currentSectionIndex.value += 1;
    }
};

const previousSection = () => {
    if (currentSectionIndex.value > 0) {
        currentSectionIndex.value -= 1;
    }
};

// Submit all input data at once
const submitAllData = async () => {
    try {
        // Add your form submission logic here, such as sending data to an API endpoint
        console.log('Form data submitted:', formData.value);
        emit('stepCompleted'); // Emit the event to notify the parent component
    } catch (error) {
        console.error('Error submitting form data:', error);
    }
};
</script>
