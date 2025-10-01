<!-- @todo - implement this properly, also style for mobile. Most code here currently is not even implemented -->
<script setup>
import { ref } from 'vue'
import {router} from '@inertiajs/vue3';

const props = defineProps({
  currentPage: {
    type: Number,
    default: 1
  },
  totalPages: {
    type: Number,
    default: 12
  },
  perPage: {
    type: Number,
    default: 5
  }
})

const rowsPerPage = ref(props.perPage)

/** 
 * Used to get all existing url search parameters
 * They are passed into the route.get function, where each query parameter can
 * be overwritten as necessary, as is done in the methods below depending on the usecase.
 * */
const getExistingSearchParams = () => {
  return Object.fromEntries(new URLSearchParams(window.location.search))
}

/**
 *  navigate to the first page, maintaining other query parameters 
 * */
const goToFirst = () => {
  router.get(window.location.pathname, { 
    ...getExistingSearchParams(), 
    perPage: rowsPerPage.value,
    page: 1
  }, { preserveState: true, replace: true })
}

/**
 *  navigate to the previous page, maintaining other query parameters 
 * */
const goToPrevious = () => {
  router.get(window.location.pathname, {
    ...getExistingSearchParams(),
    perPage: rowsPerPage.value,
    page: props.currentPage - 1
  }, { preserveState: true, replace: true })
}

/**
 *  navigate to the next page, maintaining other query parameters 
 * */
const goToNext = () => {
  router.get(window.location.pathname, { 
    ...getExistingSearchParams(),
    perPage: rowsPerPage.value,
    page: props.currentPage + 1
  }, { preserveState: true, replace: true })
}

/**
 * navigate to the last page, maintaining other query parameters 
 * */
const goToLast = () => {
  router.get(window.location.pathname, { 
    ...getExistingSearchParams(),
    perPage: rowsPerPage.value,
    page: props.totalPages
  }, { preserveState: true, replace: true })
}

/**
 *  change the number of rows to display. This also displays page 1 of these results, and maintains any other query parameters 
 * */
const onRowsPerPageChange = () => {
  router.get(window.location.pathname, {
    ...getExistingSearchParams(),
    perPage: rowsPerPage.value,
    page: 1
  }, { preserveState: true, replace: true })
}
</script>

<template>
  <div class="flex items-center justify-center space-x-[20px] bg-[#1b1b1b] text-white p-4 w-full">
    <!-- Rows per page selector -->
    <div class="hidden lg:flex items-center space-x-3">
      <span class="text-sm font-400">Rows per page</span>
      <div>
        <select 
        v-model="rowsPerPage" 
        @change="onRowsPerPageChange"
        class="bg-transparent border border-red-500 rounded px-3 py-1 text-sm appearance-none pr-8 focus:outline-none focus:ring-2 focus:ring-red-500 cursor-pointer hover:bg-gray-700"
        >
          <!-- <option value="1">1</option> -->
          <option value="5">5</option>
          <option value="10">10</option>
          <option value="20">20</option>
          <option value="50">50</option>
      </select>
    </div>
  </div>
  
  <!-- Pagination controls -->
  <div class="flex items-center space-x-2">
    <!-- First page button -->
    <button 
    @click="goToFirst"
    :disabled="currentPage === 1"
    class="p-2 border bg-transparent border-red-500 rounded hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-transparent transition-colors cursor-pointer"
    >
    <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24">
      <path d="M18.41 16.59L13.82 12l4.59-4.59L17 6l-6 6 6 6 1.41-1.41zM6 6h2v12H6V6z"/>
    </svg>
  </button>
  
  <!-- Previous page button -->
  <button 
  @click="goToPrevious"
  :disabled="currentPage === 1"
  class="p-2 bg-red-500 hover:bg-red-600 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-red-500 rounded transition-colors cursor-pointer"
  >
  <svg class="w-4 h-4 fill-current" viewBox="0 0 24 24">
    <path d="M15.41 16.59L10.83 12l4.58-4.59L14 6l-6 6 6 6 1.41-1.41z"/>
  </svg>
</button>

<!-- Page info -->
<span class="text-sm font-400 px-3">
  {{ currentPage }} of {{ totalPages }}
</span>

<!-- Next page button -->
<button 
@click="goToNext"
:disabled="currentPage === totalPages"
class="p-2 bg-red-500 hover:bg-red-600 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-red-500 rounded transition-colors cursor-pointer"
>
<svg class="w-4 h-4 fill-current" viewBox="0 0 24 24">
  <path d="M8.59 16.59L13.17 12L8.59 7.41L10 6l6 6-6 6-1.41-1.41z"/>
</svg>
</button>

<!-- Last page button -->
<button 
@click="goToLast"
:disabled="currentPage === totalPages"
class="p-2 border bg-transparent border-red-500 rounded hover:bg-gray-700 disabled:opacity-50 disabled:cursor-not-allowed disabled:hover:bg-gray-700 transition-colors cursor-pointer"
>
<svg class="w-4 h-4 fill-current" viewBox="0 0 24 24">
  <path d="M5.59 7.41L10.18 12l-4.59 4.59L7 18l6-6-6-6-1.41 1.41zM16 6v12h2V6h-2z"/>
</svg>
</button>
</div>
</div>
</template>
