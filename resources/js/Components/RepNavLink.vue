<script setup>
import { computed } from "vue";
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();

const props = defineProps({
    href: String,
    active: Boolean,
});

const constantClasses = 'desktopNavLinkItem inline-flex items-center px-2 py-2 cursor-pointer text-sm font-medium leading-5 transition duration-150 ease-in-out'

const classes = computed(() => {
    return props.active
        ? `activeLink ${constantClasses}`
        : `text-gray-200 ${constantClasses}`
});
</script>

<template>
    <Link :href="href" :class="classes">
        <slot />
    </Link>
</template>

<style scoped>
.desktopNavLinkItem.activeLink {
    color: var(--nav-link-btn-color); /** set in RepScoreLayoutFullMenu.vue */
}

.desktopNavLinkItem:hover {
    color: var(--nav-link-btn-color); /** set in RepScoreLayoutFullMenu.vue */
}
</style>
