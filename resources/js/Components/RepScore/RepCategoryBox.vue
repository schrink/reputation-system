<script setup>
const props = defineProps({
    category: Object,
    isSelected: Boolean,
    index: Number,
});

const emit = defineEmits(['update:selectedCategory']);
</script>

<template>
    <label class="flex items-center">
        <input
            type="radio"
            :value="category.id"
            class="hidden"
            :disabled="index === 3"
            @click="$emit('update:selectedCategory', category.id)"
        />
        <span
            :class="[
                'px-6 py-2 rounded cursor-pointer flex items-center selected-category',
                isSelected ? 'selected-category-active' : ''
            ]"
            :style="{
                borderColor: category.color,
                borderWidth: '1px',
                borderStyle: 'solid',
                '--color-rgb': category.color_rgb
            }"
        >
            <div
                class="w-8 h-8 rounded-full mr-2 overflow-hidden"
                :style="{ background: `linear-gradient(to bottom, rgb(0,0,0), rgba(${category.color_rgb}, 1))` }"
            >
                <img :src="category.avatar" alt="">
            </div>
            <div>
                <span class="ml-auto">{{ category.name }}</span>
                <div style="font-size: 8px" v-if="index === 3">Coming soon</div>
            </div>
        </span>
    </label>
</template>

<style scoped>
.selected-category {
    transition: background 0.9s, border-color 0.9s;
    background: black;
    color: white;
}

.selected-category-active {
    background: linear-gradient(to bottom, rgb(0, 0, 0), rgba(var(--color-rgb), 1));
    color: white;
}
</style>
