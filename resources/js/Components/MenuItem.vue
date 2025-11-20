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
    },

    // value is inherited by sub-menus
    variant: {
        type: String,
        default:'light', // light|dark
        validator: function(value) {
        // Define allowed enum values
            const allowedValues = ['light', 'dark'];
            // Check if the value is one of the allowed enum values
            return allowedValues.includes(value);
      }
    }
});


const menuItemStyles = computed(() => {
    const styles = {
        'padding-left': props.depth === 0 ? '1rem' : `${props.depth * 2}rem`
    };
    
    // Added only to first level of menu items
    if (props.depth === 0) {
        styles['font-size'] = '1rem';
    } else {
        // Use a slightly lighter gray for "dark" variant instead of white
        if (props.variant === 'dark') {
            styles['color'] = '#d7d9db';
        }
    }
    
    return styles;
});

const isSelected = computed(() => window.location.pathname === props.item.value);
</script>

<template>
    <li v-if="item.enabled" :class="depth === 0 ? 'mt-4' : ''">
        <a v-if="item.value" :href="item.value" 
            :class="variant === 'light' ? 'text-slate-900 hover:text-slate-800' : 'text-white', isSelected && 'selected-menu-item'"
            class="m-0 px-2 py-1 block" 
            :style="menuItemStyles">
                {{ item.name }}
        </a>

        <span v-else 
            class="font-semibold tracking-tight"
            :class="variant === 'light' ? 'text-slate-900' : 'text-white'"
            :style="menuItemStyles">
                {{ item.name }}
        </span>

        <ul v-if="item.children.length > 0" class="-ml-0.5  pl-0.5">
            <menu-item :variant="variant" v-for="child in item.children" :key="child.id" :item="child" :depth="depth + 1"></menu-item>
        </ul>
    </li>
</template>
