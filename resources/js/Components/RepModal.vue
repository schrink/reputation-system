<template>
  <div v-if="isOpen" class="fixed inset-0 z-50 flex items-center justify-center">
    <!-- Dark background -->
    <div
      v-if="hasOverlay"
      class="fixed inset-0 bg-background opacity-90"
      @click="closeModal">
    </div>

    <div class="relative bg-gray-800 p-6 rounded-lg shadow-lg z-10 text-white">
      <slot></slot>
      <button class="absolute top-2 right-2 text-gray-400" @click="closeModal">✖</button>
    </div>
  </div>
</template>

<script setup>
import { ref } from 'vue';

const props = defineProps({
  isOpen: {
    type: Boolean,
    required: true,
  },
  hasOverlay: {
    type: Boolean,
    default: true,
  },
});

const emit = defineEmits(['close']);

const closeModal = () => {
  emit('close');
};
</script>

<style scoped>
/* Custom styles (optional) */
</style>
