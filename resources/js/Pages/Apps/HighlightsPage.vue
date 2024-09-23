<script setup>
import { Head } from '@inertiajs/vue3';
import AppStoreLayout from "@/Layouts/AppStoreLayout.vue";

defineProps({
  highlights: Array,
  title: String
});
</script>

<template>
  <app-store-layout :title="title">
    <Head :title="title" />
    <div class="grid grid-cols-1 sm:grid-cols-2 md:grid-cols-3 gap-6">
      <div v-for="highlight in highlights" :key="highlight.id" class="bg-white shadow rounded-lg p-4">
        <img :src="highlight.image" alt="Highlight Image" class="h-48 w-full object-cover rounded-md" />
        <h2 class="mt-2 text-xl font-semibold">{{ highlight.title }}</h2>
        <p class="mt-1 text-gray-600">{{ highlight.description }}</p>
        <div class="mt-4">
          <Link href="/highlights/{{ highlight.slug }}" class="text-indigo-600 hover:underline">Learn More</Link>
        </div>
      </div>
    </div>
  </app-store-layout>
</template>
