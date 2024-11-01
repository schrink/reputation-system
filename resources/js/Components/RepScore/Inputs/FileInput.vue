<template>
    <input type="file" @change="handleFileChange" class="w-full p-2" />
</template>

<script setup>
const emit = defineEmits(['update:modelValue']);

const handleFileChange = (event) => {
    const file = event.target.files[0];
    emit('update:modelValue', file);
};
</script>
