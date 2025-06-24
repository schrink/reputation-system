<template>
    <div class="flex items-center justify-center space-x-[20px] bg-[#1b1b1b] text-white p-4">
      <!-- Rows per page selector -->
      <div class="flex items-center space-x-3">
        <span class="text-sm font-400">Rows per page</span>
        <div class="relative">
          <select 
            v-model="rowsPerPage" 
            @change="$emit('rows-per-page-changed', rowsPerPage)"
            class="bg-transparent border border-red-500 rounded px-3 py-1 text-sm appearance-none pr-8 focus:outline-none focus:ring-2 focus:ring-red-500 cursor-pointer hover:bg-gray-700"
          >
            <option value="5">5</option>
            <option value="10">10</option>
            <option value="20">20</option>
            <option value="50">50</option>
          </select>
          <div class="absolute inset-y-0 right-0 flex items-center px-2 pointer-events-none">
            <svg class="w-4 h-4 fill-current text-gray-400" viewBox="0 0 20 20">
              <path d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"/>
            </svg>
          </div>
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
  
  <script setup>
  import { ref } from 'vue'

  const props = defineProps({
    currentPage: {
      type: Number,
      default: 1
    },
    totalPages: {
      type: Number,
      default: 8
    },
    rowsPerPageOptions: {
      type: Array,
      default: () => [5, 10, 20, 50]
    }
  })

  const rowsPerPage = ref(10)

  const emit = defineEmits(['page-changed', 'rows-per-page-changed'])

  const goToFirst = () => {
    if (props.currentPage !== 1) {
      emit('page-changed', 1)
    }
  }

  const goToPrevious = () => {
    if (props.currentPage > 1) {
      emit('page-changed', props.currentPage - 1)
    }
  }

  const goToNext = () => {
    if (props.currentPage < props.totalPages) {
      emit('page-changed', props.currentPage + 1)
    }
  }

  const goToLast = () => {
    if (props.currentPage !== props.totalPages) {
      emit('page-changed', props.totalPages)
    }
  }
  </script>