<!-- @todo - implement this properly, also style for mobile. Most code here currently is not even implemented -->
<script setup>
import { computed } from 'vue';
import { defineProps, defineEmits } from 'vue';
import {router} from '@inertiajs/vue3';

const props = defineProps({
  currentPage: { type: Number, required: true },
  totalPages: { type: Number, required: true }
});
const emit = defineEmits(['update:currentPage']);

const visiblePages = computed(() => {
  if (props.totalPages <= 3) {
    return Array.from({ length: props.totalPages }, (_, i) => i + 1);
  }
  if (props.currentPage === 1) {
    return [1, 2, 3];
  }
  if (props.currentPage === props.totalPages) {
    return [props.totalPages - 2, props.totalPages - 1, props.totalPages];
  }
  return [props.currentPage - 1, props.currentPage, props.currentPage + 1];
});

function goToPage(page) {
  if (page !== props.currentPage) {
    
    router.get(window.location.pathname, {
      ...Object.fromEntries(new URLSearchParams(window.location.search)),
      page: page
    }, { preserveState: true, replace: true })
  }
}
</script>

<template>
  <div class="flex items-center justify-center space-x-4" v-if="totalPages > 1">
    <button
      v-for="page in visiblePages"
      :key="page"
      @click="goToPage(page)"
      :disabled="page === currentPage"
      :class="[
        'text-[16px] w-[30px] h-[30px] text-center flex items-center justify-center rounded-full transition-colors cursor-pointer',
        page === currentPage ? 'bg-[#F25041] text-[#F25041]' : '',
        page === currentPage ? 'disabled:bg-opacity-10 disabled:cursor-not-allowed' : ''
      ]"
    >
      {{ page }}
    </button>
  </div>
</template>
