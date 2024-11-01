<template>
    <textarea
        :value="modelValue"
        @input="updateValue"
        :placeholder="placeholder"
        rows="4"
        class="bg-white text-black w-full p-2 rounded"
    ></textarea>
</template>

<script setup>
const props = defineProps(['modelValue', 'placeholder']);
const emit = defineEmits(['update:modelValue']);

const updateValue = (event) => {
    emit('update:modelValue', event.target.value);
};
</script>
