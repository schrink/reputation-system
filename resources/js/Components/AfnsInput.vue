<script setup>
import { ref, computed, reactive } from 'vue';
import axios from 'axios';
import { router } from '@inertiajs/vue3';

const form = reactive({
    name: ''
});

const loading = ref(false);

async function submit() {
    loading.value = true;
    try {
        await router.post('/name-service', form);
    } catch (error) {
        console.error('Request failed', error);
    }
}

// Validation states
const isValidLength = ref(false);
const isLowercase = ref(false);
const isValidCharacters = ref(false);
const isNameAvailable = ref(false);

// Validation functions
const validateLength = (input) => input.length >= 8 && input.length <= 16;
const validateLowercase = (input) => /^[a-z]+$/.test(input.replace(/[_-]/g, ''));
const validateCharacters = (input) => /^[a-z_-]+$/.test(input); // Allow only lowercase letters, _, and -

// Backend validation for name availability
const checkNameAvailability = async () => {
    try {
        const response = await axios.get('/api/check-domain-availability', {
            params: { name: form.name }
        });
        isNameAvailable.value = response.data.available;
    } catch (error) {
        isNameAvailable.value = false;
    }
};

// Update and validate input
const validateName = () => {
    // Remove forbidden characters
    form.name = form.name.replace(/[^a-z_-]/g, '');

    isValidLength.value = validateLength(form.name);
    isLowercase.value = validateLowercase(form.name);
    isValidCharacters.value = validateCharacters(form.name);

    // Check availability only if all frontend validations pass
    if (isValidLength.value && isLowercase.value && isValidCharacters.value) {
        checkNameAvailability();
    } else {
        isNameAvailable.value = false;
    }
};

// Check if all validations pass
const allValidationsPass = computed(() =>
    isValidLength.value &&
    isLowercase.value &&
    isValidCharacters.value &&
    isNameAvailable.value
);
</script>

<template>
    <div class="mx-auto space-y-3">
        <form @submit.prevent="submit">
            <label for="apex-name" class="block text-sm font-medium">Enter your .APEX name</label>
            <div class="relative mt-1">
                <input
                    id="apex-name"
                    autocomplete="off"
                    type="text"
                    v-model="form.name"
                    @input="validateName"
                    :class="allValidationsPass ? 'focus:ring-green-500 border-green-500' : 'focus:ring-red-500'"
                    class="p-2 text-gray-700 block w-full border-none border-gray-300 rounded-md focus:ring outline-none pr-16"
                    placeholder="your_name_here"
                />
                <span
                    class="absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-400 opacity-70 pointer-events-none">
        .apex
    </span>
            </div>

            <!-- Validation messages -->
            <ul class="mt-3 space-y-2">
                <li class="flex items-center">
                    <div class="w-4 h-4 flex justify-center items-center rounded-full border">
                        <span v-if="isValidLength" class="text-green-500 text-xs">✔</span>
                        <span v-else class="text-red-500 text-xs">✘</span>
                    </div>
                    <span class="ml-2">Between 8 and 16 characters</span>
                </li>
                <li class="flex items-center">
                    <div class="w-4 h-4 flex justify-center items-center rounded-full border">
                        <span v-if="isLowercase" class="text-green-500 text-xs">✔</span>
                        <span v-else class="text-red-500 text-xs">✘</span>
                    </div>
                    <span class="ml-2">Use lowercase letters only</span>
                </li>
                <li class="flex items-center">
                    <div class="w-4 h-4 flex justify-center items-center rounded-full border">
                        <span v-if="isValidCharacters" class="text-green-500 text-xs">✔</span>
                        <span v-else class="text-red-500 text-xs">✘</span>
                    </div>
                    <span class="ml-2">Use only letters, underscores (_) or dashes (-)</span>
                </li>
                <li class="flex items-center">
                    <div class="w-4 h-4 flex justify-center items-center rounded-full border">
                        <span v-if="isNameAvailable" class="text-green-500 text-xs">✔</span>
                        <span v-else class="text-red-500 text-xs">✘</span>
                    </div>
                    <span class="ml-2">Name is available</span>
                </li>
            </ul>

            <!-- Submit button -->
            <div class="flex justify-end">
                <button
                    type="submit"
                    v-if="allValidationsPass"
                    :disabled="loading"
                    class="mt-5 px-4 py-2 bg-red-500 text-white rounded-md flex items-center"
                    :class="{ 'opacity-80 cursor-not-allowed': loading }"
                >
                    <span v-if="loading" class="loader mr-2"></span>
                    Continue
                </button>
            </div>
        </form>
    </div>
</template>

<style>
.loader {
    border: 2px solid #f3f3f3;
    border-top: 2px solid #f1036e;
    border-radius: 50%;
    width: 12px;
    height: 12px;
    animation: spin 1s linear infinite;
}

@keyframes spin {
    0% {
        transform: rotate(0deg);
    }
    100% {
        transform: rotate(360deg);
    }
}
</style>
