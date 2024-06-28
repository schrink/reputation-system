<!-- The same as NavLink, except its a button -->
<script setup>
import { computed } from 'vue';

const props = defineProps({
    children: Array,
});

const classes = computed(() => {
    return props.active
        ? 'flex w-full items-center justify-between p-3 border-b-2 border-secondary text-sm font-medium leading-5 text-gray-50 focus:outline-none focus:border-indigo-700 transition duration-150 ease-in-out'
        : 'flex w-full items-center justify-between p-3 border-b-2 border-transparent text-sm font-medium leading-5 text-gray-200 hover:text-gray-700 dark:hover:text-gray-300 hover:border-gray-300 dark:hover:border-gray-700 focus:outline-none focus:text-gray-700 dark:focus:text-gray-300 focus:border-gray-300 dark:focus:border-gray-700 transition duration-150 ease-in-out';
});
</script>

<template>
    <button :class="classes">
        <span>
            <slot />
        </span>
        <svg width="20" height="20" viewBox="0 0 100 100" xmlns="http://www.w3.org/2000/svg">
            <polygon points="40,20 70,50 40,80" fill="white" />
        </svg>
    </button>
</template>
