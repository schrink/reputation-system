<template>
    <input
        :value="modelValue"
        @input="updateValue"
        type="password"
        :placeholder="placeholder"
        class="bg-white text-black w-full p-2 rounded"
    />
</template>

<script setup>
const props = defineProps(['modelValue', 'placeholder']);
const emit = defineEmits(['update:modelValue']);

const updateValue = (event) => {
    emit('update:modelValue', event.target.value);
};
</script>
