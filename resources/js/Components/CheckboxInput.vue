<script setup>
import { onMounted, ref } from 'vue';

const props = defineProps({
    modelValue: Boolean,
    id: String
});

const emit = defineEmits(['update:modelValue']);

const input = ref(null);

onMounted(() => {
    if (input.value.hasAttribute('autofocus')) {
        input.value.focus();
    }
});

const updateValue = (event) => {
    emit('update:modelValue', event.target.checked);
};

const toggleCheckbox = () => {
    input.value.click();
};

const checkboxKeyPress = (e) => {
    if (e.key === ' ' || e.key === 'Enter') {
        e.preventDefault();
        toggleCheckbox();
    }
};

defineExpose({ focus: () => input.value.focus() });
</script>

<template>
    <input
        ref="input"
        type="checkbox"
        class="peer hidden"
        :checked="modelValue"
        @change="updateValue"
        :id="id"
    >
    <div
        role="checkbox"
        tabindex="0"
        :aria-checked="modelValue"
        @keypress="checkboxKeyPress"
        @click="toggleCheckbox"
        class="w-6 h-6 border-gray-300 dark:border-gray-700 dark:bg-gray-900 dark:text-gray-300 focus:border-indigo-500 dark:focus:border-indigo-600 focus:ring-indigo-500 dark:focus:ring-indigo-600 rounded-sm shadow-sm hover:cursor-pointer
                peer-checked:bg-gray-700 peer-checked:border-gray-700 flex items-center justify-center">
        <svg v-if="modelValue" class="w-4 h-4 text-white" fill="none" stroke="currentColor" viewBox="0 0 24 24" xmlns="http://www.w3.org/2000/svg">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M5 13l4 4L19 7"></path>
        </svg>
    </div>
</template>
