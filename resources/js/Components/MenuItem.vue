<script setup>
const props = defineProps({
    item: {
        type: Object,
        required: true
    },
    depth: {
        type: Number,
        default: 0
    }
});
</script>

<template>
    <li :class="`ml-${depth * 2}  mt-3 space-y-2`">
        <a v-if="item.value" :href="item.value" class="text-slate-900 hover:text-slate-800">{{ item.name }}</a>
        <span v-else class="font-semibold tracking-tight text-slate-900">{{ item.name }}</span>
        <ul v-if="item.children.length > 0" class="-ml-0.5 h-[calc(100vh-4.5rem)] overflow-y-auto  pl-0.5 space-y-8">
            <menu-item v-for="child in item.children" :key="child.id" :item="child" :depth="depth + 1"></menu-item>
        </ul>
    </li>
</template>
