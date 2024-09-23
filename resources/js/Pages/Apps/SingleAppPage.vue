<script setup>
import { Head, Link } from '@inertiajs/vue3';
import AppStoreLayout from "@/Layouts/AppStoreLayout.vue";

defineProps({
  app: Object,
  version: Object
});
</script>

<template>
  <app-store-layout :title="app.title">
    <Head :title="app.title" />
    <div class="bg-white shadow rounded-lg p-6">
      <img :src="app.cover_image_url" alt="Cover Image" class="w-full h-64 object-cover rounded-md" />

      <div class="mt-4">
        <h1 class="text-3xl font-bold">{{ app.title }} <span class="text-gray-500 text-sm">{{ app.version_number }}</span></h1>
        <p class="mt-2 text-gray-600">{{ app.description }}</p>

        <div class="mt-4">
          <span class="text-sm font-semibold">Developer: </span>
          <Link href="#" class="text-indigo-600 hover:underline">{{ app.developer }}</Link>
        </div>

        <div class="mt-4 flex items-center">
          <input type="checkbox" id="child_friendly" v-model="app.child_friendly" disabled class="h-4 w-4 text-indigo-600 border-gray-300 rounded">
          <label for="child_friendly" class="ml-2 text-gray-700">Child friendly</label>
        </div>

        <div class="mt-6">
          <h2 class="text-xl font-semibold">Features / Version Change Log</h2>
          <p class="mt-2 text-gray-600">{{ version.feature_list }}</p>
        </div>

        <div class="mt-6">
          <h2 class="text-xl font-semibold">Screenshots</h2>
          <div class="grid grid-cols-2 md:grid-cols-3 gap-4 mt-4">
            <img v-for="screen in app.screenshots" :key="screen.id" :src="screen.url" class="w-full h-48 object-cover rounded-md" />
          </div>
        </div>

        <div class="mt-6">
          <h2 class="text-xl font-semibold">Reviews</h2>
          <div class="mt-4 flex items-center">
            <span class="text-yellow-500">★★★★★</span>
            <span class="ml-2 text-gray-600">Features / Version change log</span>
          </div>
          <p class="mt-2 text-gray-600">Lorem ipsum dolor sit amet, consectetur adipiscing elit.</p>
        </div>
      </div>
    </div>
  </app-store-layout>
</template>
