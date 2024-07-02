<script setup>
import { computed } from 'vue';
import { Link } from '@inertiajs/vue3';

const props = defineProps({
    href: String,
    active: Boolean,
    target:String
});

const classes = computed(() => {
    // Only used for links with target of _blank, which won't ever be 'active'
    if(props.target === "_blank"){
        return 'block block w-full p-3 border-transparent text-sm font-medium leading-5 text-gray-50 hover:text-gray-700 hover:bg-gray-50 transition duration-150 ease-in-out'
    }

    return props.active
        ? 'flex w-full items-center p-3 border-b-2 border-secondary text-sm font-medium leading-5 text-gray-50 focus:outline-none focus:border-indigo-700 transition duration-150 ease-in-out'
        : 'flex w-full items-center p-3 border-b-2 border-transparent text-sm font-medium leading-5 text-gray-200 hover:text-gray-700 dark:hover:text-gray-300 hover:border-gray-300 dark:hover:border-gray-700 focus:outline-none focus:text-gray-700 dark:focus:text-gray-300 focus:border-gray-300 dark:focus:border-gray-700 transition duration-150 ease-in-out';
});
</script>

<template>
    <a v-if="target === '_blank'" :href="href" :class="classes" target="_blank">
        <slot />
    </a>

    <Link v-else :href="href" :class="classes">
        <slot />
    </Link>
</template>

