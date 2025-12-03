<script setup>
import Avatar from './Avatar.vue';

const props = defineProps({
    category: Object,
    isSelected: Boolean,
    index: Number,
    preferredGender: String,
});

const emit = defineEmits(['update:selectedCategory']);
</script>

<template>
    <label class="col-span-6 xl:col-span-3 flex items-center">
        <input
            type="radio"
            :value="category.id"
            class="hidden"
            :disabled="index === 3"
            @click="$emit('update:selectedCategory', category.id)"
        />
        <span
            :class="[
                'px-6 py-2 rounded cursor-pointer flex items-center selected-category w-full space-x-2',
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
                class="w-8 h-8 rounded-full overflow-hidden"
                :style="{ background: `linear-gradient(to bottom, rgb(0,0,0), rgba(${category.color_rgb}, 1))` }"
            >
                <div class="w-full h-full image-container">
                    <!-- <img :src="category.avatar" alt="" class="inline-block w-full h-full object-contain"> -->
                    <Avatar size="40" overrideSize="32" :categoryId="category.id" :preferredGender="preferredGender" />
                </div>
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

.selected-category .image-container {
    transition: background 0.9s;
}

.selected-category.selected-category-active .image-container {
    background:rgba(var(--color-rgb),0.9);
}

.selected-category-active {
    /* background: linear-gradient(to bottom, rgb(0, 0, 0), rgba(var(--color-rgb), 1)); */
    background:rgba(var(--color-rgb),1);
    color: white;
}
</style>
