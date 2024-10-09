<script setup>
import { defineProps, defineEmits, ref, watch } from 'vue'

const props = defineProps({
    cardData: {
        type: Object,
        required: true
    },
    modelValue: {
        type: String,
        required: false
    }
})

const emit = defineEmits(['update:modelValue'])
const isSelected = ref(false)

watch(
    () => props.modelValue,
    (newValue) => {
        isSelected.value = newValue === props.cardData.id
    }
)

const selectCard = () => {
    emit('update:modelValue', props.cardData.id)
}
</script>

<template>
    <div
        @click="selectCard"
        :class="[
      'card relative flex flex-col justify-center cursor-pointer border rounded-md shadow-lg overflow-hidden hover:shadow-xl transition-all outline-none focus:outline-none focus:ring-0',
      isSelected ? 'border-red-500' : 'border-gray-700 hover:border-gray-500',
      isSelected ? 'card-selected' : '',
      'transition-all duration-1000 ease-in-out'
    ]"
        :style="{
          '--box-shadow-rgb': cardData.color_rgb
        }"
    >
        <!-- Checkmark: Visible when selected -->
        <svg v-if="isSelected" xmlns="http://www.w3.org/2000/svg"
            viewBox="3 3 18 18" fill="red"
            class="absolute bg-white rounded-full top-2 right-2 w-5 h-5 transition-opacity duration-300 ease-in-out"
        >
            <path fill-rule="evenodd"
                  d="M2.25 12c0-5.385 4.365-9.75 9.75-9.75s9.75 4.365 9.75 9.75-4.365 9.75-9.75 9.75S2.25 17.385 2.25 12Zm13.36-1.814a.75.75 0 1 0-1.22-.872l-3.236 4.53L9.53 12.22a.75.75 0 0 0-1.06 1.06l2.25 2.25a.75.75 0 0 0 1.14-.094l3.75-5.25Z"
                  clip-rule="evenodd"/>
        </svg>

        <!-- Card Image -->
        <div class="bg-[#1B1B1B] flex justify-center transition-colors duration-300 ease-in-out"
             :class="isSelected ? 'bg-[#3B3B3B]' : ''">
            <img :src="cardData.avatar" :alt="cardData.name" class="h-[300px] p-4 pb-0 object-cover rounded-lg"/>
        </div>

        <!-- Card Content with Dynamic Box Shadow -->
        <div
            :style="{
                      height: '200px',
                      boxShadow: `0 -34px 54px -2px rgba(${cardData.color_rgb}, 0.49)`,
                      borderColor: isSelected ? '#ff0000' : cardData.color
                    }"
            class="border-2 p-4 outline-none focus:outline-none focus:ring-0 transition-all duration-300 ease-in-out card-content hover:pulsate-box-shadow"
        >
            <h2 class="text-lg font-bold mb-2">{{ cardData.name }}</h2>
            <p class="text-gray-500 text-sm">{{ cardData.description }}</p>
        </div>
    </div>
</template>

<style scoped>
@keyframes pulsateShadow {
    0% {
        box-shadow: 0 -34px 54px -2px rgba(var(--box-shadow-rgb), 0.49);
    }
    50% {
        box-shadow: 0 -34px 64px -2px rgba(var(--box-shadow-rgb), 0.79); /* Increase spread */
    }
    100% {
        box-shadow: 0 -34px 54px -2px rgba(var(--box-shadow-rgb), 0.49); /* Return to original */
    }
}

/* Apply pulsating effect on hover for card content */
.card-content {
    box-shadow: 0 -34px 54px -2px rgba(var(--box-shadow-rgb), 0.49); /* Always visible */
    transition: box-shadow 2.5s ease-in-out;
}

.card:hover .card-content, .card-selected .card-content {
    animation: pulsateShadow 2.5s infinite ease-in-out;
}
</style>
