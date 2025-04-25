<script setup>
import { computed, watch } from 'vue';
import { Link, usePage } from '@inertiajs/vue3';

const page = usePage();

// getting and setting css variable to be used for top mobile navigation on this page
const reputationScoreCategory = computed(() => page.props.repScoreCategories[page.props.auth.user.profile['preferredRole'] -1 ]);
document.documentElement.style.setProperty('--top-nav-item-active-color', reputationScoreCategory.value.color);

watch(reputationScoreCategory, () => {
    document.documentElement.style.setProperty('--top-nav-item-active-color', reputationScoreCategory.value.color);
});

const props = defineProps({
    href: String,
    active: Boolean,
});

const constantClasses = 'desktopNavLinkItem inline-flex items-center px-1 pt-1 text-sm font-medium leading-5 transition duration-150 ease-in-out'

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
    color: var(--top-nav-item-active-color);
}

.desktopNavLinkItem:hover {
    color: var(--top-nav-item-active-color);
}
</style>
