<script setup>
import {  computed } from 'vue';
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

const isSelected = computed(() => window.location.pathname === props.item.value);
</script>

<template>
    <li :class="`ml-${depth * 2}  mt-3 space-y-2`" v-if="item.enabled">
        <a v-if="item.value" :href="item.value" :class="{ 'font-semibold': isSelected }"
           class="text-slate-900 hover:text-slate-800 m-0 p-0">{{ item.name }}</a>
        <span v-else class="font-semibold tracking-tight text-slate-900">{{ item.name }}</span>
        <ul v-if="item.children.length > 0" class="-ml-0.5  pl-0.5 ">
            <menu-item v-for="child in item.children" :key="child.id" :item="child" :depth="depth + 1"></menu-item>
        </ul>
    </li>
</template>
