<template>
    <input
        :value="placeholder"
        @input="updateValue"
        type="hidden"
        class="bg-white text-black w-full p-2 rounded"
    />
</template>

<script setup>
import {  onMounted } from 'vue';
const props = defineProps(['modelValue', 'placeholder']);
const emit = defineEmits(['update:modelValue']);

onMounted(() => {
    updateValue();
});
const updateValue = (event) => {
    emit('update:modelValue', props.placeholder);
};
</script>
