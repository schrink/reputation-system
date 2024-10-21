<template>
  <Link
    :href="link"
    :style="{
      borderColor: color,
      backgroundColor: isHovered ? color : 'transparent'
    }"
    @mouseover="isHovered = true"
    @mouseleave="isHovered = false"
    class="inline-block px-4 text-white py-2 border rounded transition text-center font-mono text-sm"
  >
    <slot>Visit Profile</slot>
  </Link>
</template>

<script setup>
import { ref } from 'vue';
import { Link } from '@inertiajs/vue3'

const props = defineProps({
  color: {
    type: String,
    default: '#ff3d00', // Default color if none is provided
  },
  link: {
    type: String,
    required: true,
  },
});

const isHovered = ref(false);
</script>

<style scoped>
a {
  display: inline-block;
  padding: 0.5rem 1rem;
  border-radius: 0.375rem;
  transition: background-color 0.3s ease, color 0.3s ease;
  text-decoration: none;
  text-align: center;
  min-width: 120px;
}
</style>
