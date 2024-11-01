To remove the hover effect when the button is disabled, you can add a condition to check if the button is disabled before applying the hover effect. Here's the updated code:

```vue
<script setup>
import { ref } from 'vue';

defineProps({
    type: {
        type: String,
        default: 'submit',
    },
    color: {
        type: String,
        default: '#ff3d00', // Default color if none is provided
    },
    inversed: {
        type: Boolean,
        default: false,
    },
});

const isHovered = ref(false);
</script>

<template>
    <button
        @mouseover="!$el.disabled && (isHovered = true)"
        @mouseleave="!$el.disabled && (isHovered = false)"
        :type="type"
        :style="{
            borderColor: color,
            backgroundColor: inversed ? (isHovered ? color : 'transparent') : (isHovered ? 'transparent' : color),
        }"
        class="inline-flex items-center px-4 py-2 border border-transparent rounded font-semibold text-xs text-white font-mono tracking-widest disabled:opacity-50 transition ease-in-out duration-300"
    >
        <slot/>
    </button>
</template>
```
