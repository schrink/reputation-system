<script setup>
import { ref, computed } from 'vue';
import axios from 'axios';

// Define states for validation
const name = ref('');
const isValidLength = ref(false);
const isLowercase = ref(false);
const isValidCharacters = ref(false);
const isNameAvailable = ref(false);

// Validation checks
const validateLength = (input) => input.length >= 8;
const validateLowercase = (input) => /^[a-z]+$/.test(input.replace(/[._-]/g, ''));
const validateCharacters = (input) => /^[a-z0-9-_]+$/.test(input);

// Backend validation for name availability
const checkNameAvailability = async () => {
  try {
    const response = await axios.post('/api/check-name', { name: name.value });
    isNameAvailable.value = response.data.available;
  } catch (error) {
    isNameAvailable.value = false;
  }
};

// Validate name when user types
const validateName = () => {
  isValidLength.value = validateLength(name.value);
  isLowercase.value = validateLowercase(name.value);
  isValidCharacters.value = validateCharacters(name.value);

  // Check availability only if all frontend validations pass
  if (isValidLength.value && isLowercase.value && isValidCharacters.value) {
    checkNameAvailability();
  } else {
    isNameAvailable.value = false;
  }
};

// Check if all validations are successful
const allValidationsPass = computed(() =>
  isValidLength.value && isLowercase.value && isValidCharacters.value && isNameAvailable.value
);
</script>

<template>
  <div class=" mx-auto text-white">
    <label for="apex-name" class="block text-sm font-medium">Enter your .APEX name</label>
    <div class="relative mt-1">
      <input
        id="apex-name"
        type="text"
        v-model="name"
        @input="validateName"
        class="p-2 block w-full bg-[#1B1B1B] border-2 border-gray-300 rounded-md focus:ring focus:ring-blue-500 pr-16"
        placeholder="Enter APEX name"
      />
      <span class="absolute right-4 top-1/2 transform -translate-y-1/2 text-gray-400 opacity-70 pointer-events-none">
        .apex
      </span>
    </div>

    <!-- Validation messages with circular icons -->
    <ul class="mt-3 space-y-2">
      <li class="flex items-center">
        <div class="w-4 h-4 flex justify-center items-center rounded-full border"
          :class="isValidLength ? 'bg-green-500 border-green-500' : 'bg-red-500 border-red-500'">
          <span v-if="isValidLength" class="text-white text-xs">✔️</span>
          <span v-else class="text-black text-xs">x</span>
        </div>
        <span class="ml-2">Minimum of 8 characters</span>
      </li>
      <li class="flex items-center">
        <div class="w-4 h-4 flex justify-center items-center rounded-full border"
          :class="isLowercase ? 'bg-green-500 border-green-500' : 'bg-red-500 border-red-500'">
          <span v-if="isLowercase" class="text-white text-xs">✔️</span>
          <span v-else class="text-white text-xs">❌</span>
        </div>
        <span class="ml-2">Use lowercase letters only</span>
      </li>
      <li class="flex items-center">
        <div class="w-4 h-4 flex justify-center items-center rounded-full border"
          :class="isValidCharacters ? 'bg-green-500 border-green-500' : 'bg-red-500 border-red-500'">
          <span v-if="isValidCharacters" class="text-white text-xs">✔️</span>
          <span v-else class="text-white text-xs">❌</span>
        </div>
        <span class="ml-2">Separate with underscores (_) or dashes (-)</span>
      </li>
      <li class="flex items-center">
        <div class="w-4 h-4 flex justify-center items-center rounded-full border"
          :class="isNameAvailable ? 'bg-green-500 border-green-500' : 'bg-red-500 border-red-500'">
          <span v-if="isNameAvailable" class="text-white text-xs">✔️</span>
          <span v-else class="text-white text-xs">❌</span>
        </div>
        <span class="ml-2">Name is available</span>
      </li>
    </ul>

    <!-- Continue button, only shown when all validations pass -->
    <button
      v-if="allValidationsPass"
      class="mt-5 px-4 py-2 bg-red-500 text-white rounded-md"
    >
      Continue
    </button>
  </div>
</template>
