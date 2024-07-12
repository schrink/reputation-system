<script setup>
defineProps({
    value: String,
    inline: Boolean
});
</script>

<template>
    <label :class="inline === false ? 'block' : '' + ' font-medium text-sm text-gray-700 dark:text-gray-300'">
        <span v-if="value">{{ value }}</span>
        <span v-else><slot /></span>
    </label>
</template>
