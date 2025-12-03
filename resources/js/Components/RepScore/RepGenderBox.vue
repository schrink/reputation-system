<script setup>
const props = defineProps({
    gender: Object,
    category: Object,
    isSelected: Boolean,
    selectedGender: String,
});

const emit = defineEmits(['update:selectedGender']);
</script>

<template>
    <label class="col-span-6 xl:col-span-3 flex items-center">
        <input
            type="radio"
            :value="gender.value"
            class="hidden"
            @click="$emit('update:selectedGender', gender.value)"
        />
        <span
            :class="[
                'px-6 py-2 rounded cursor-pointer flex items-center selected-gender w-full space-x-2',
                isSelected ? 'selected-gender-active' : ''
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
            >
                <div class="w-full h-full image-container">
                    <!-- @todo nik - make sure to show both variations, masculine and feminine no matter selected category/preferredGender -->
                    <img :src="category.avatar" alt="" class="inline-block w-full h-full object-contain">
                </div>
            </div>
            <div>
            <span class="ml-auto">{{ gender.title }}</span>
            </div>
        </span>
    </label>
</template>

<style scoped>
.selected-gender {
    transition: background 0.9s, border-color 0.9s;
    background: black;
    color: white;
}

.selected-gender .image-container {
    transition: background 0.9s;
}

.selected-gender.selected-gender-active .image-container {
    background:rgba(var(--color-rgb),0.9);
}

.selected-gender-active {
    /* background: linear-gradient(to bottom, rgb(0, 0, 0), rgba(var(--color-rgb), 1)); */
    background:rgba(var(--color-rgb),1);
    color: white;
}
</style>
