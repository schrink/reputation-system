<script setup>
import { Head, Link, useForm } from '@inertiajs/vue3';
import { ref } from 'vue';
import AppStoreLayout from "@/Layouts/AppStoreLayout.vue";

const { data, setData, post, errors, processing } = useForm({
  title: '',
  description: '',
  category_id: '',
  tags: '',
  ui_url: '',
  github_repo: '',
  apex_join: false,
  apex_nexus: false,
  text_tutorial: '',
  cover_image: null,
  thumbnail: null,
  screens: [],
  audience_rating: {
    child_friendly: false,
    gambling: false,
    explicit_language: false,
    explicit_visuals: false,
  },
  version_number: '',
  version_screens: [],
  contracts: [],
  feature_list: '',
  release_date: '',
  available_now: false,
  create_version_announcement: false,
  version_announcement_text: '',
  version_announcement_cover_image: null,
});

const categories = ref([
  { id: 1, name: 'Utility' },
  { id: 2, name: 'Games' },
  { id: 3, name: 'Finance' },
]);

const submit = () => {
  post(route('apps.store'));
};
</script>

<template>
  <app-store-layout title="Create New App">
    <Head title="Create New App" />

    <form @submit.prevent="submit">
      <div class="grid grid-cols-1 gap-6 sm:grid-cols-2">
        <div>
          <label for="title" class="block text-sm font-medium text-gray-700">Title</label>
          <input id="title" v-model="data.title" type="text" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
          <span v-if="errors.title" class="text-sm text-red-600">{{ errors.title }}</span>
        </div>

        <div>
          <label for="description" class="block text-sm font-medium text-gray-700">Description</label>
          <textarea id="description" v-model="data.description" rows="3" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"></textarea>
          <span v-if="errors.description" class="text-sm text-red-600">{{ errors.description }}</span>
        </div>

        <div>
          <label for="category" class="block text-sm font-medium text-gray-700">Category</label>
          <select id="category" v-model="data.category_id" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
            <option v-for="category in categories" :key="category.id" :value="category.id">{{ category.name }}</option>
          </select>
          <span v-if="errors.category_id" class="text-sm text-red-600">{{ errors.category_id }}</span>
        </div>

        <div>
          <label for="tags" class="block text-sm font-medium text-gray-700">Tags</label>
          <input id="tags" v-model="data.tags" type="text" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
          <span v-if="errors.tags" class="text-sm text-red-600">{{ errors.tags }}</span>
        </div>

        <div>
          <label for="ui_url" class="block text-sm font-medium text-gray-700">UI URL</label>
          <input id="ui_url" v-model="data.ui_url" type="url" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
          <span v-if="errors.ui_url" class="text-sm text-red-600">{{ errors.ui_url }}</span>
        </div>

        <div>
          <label for="github_repo" class="block text-sm font-medium text-gray-700">GitHub Repo</label>
          <input id="github_repo" v-model="data.github_repo" type="url" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm">
          <span v-if="errors.github_repo" class="text-sm text-red-600">{{ errors.github_repo }}</span>
        </div>

        <!-- Apex Join / Apex Nexus -->
        <div class="col-span-2">
          <label class="block text-sm font-medium text-gray-700">Network Availability</label>
          <div class="mt-2 flex items-center">
            <input id="apex_join" v-model="data.apex_join" type="checkbox" class="focus:ring-indigo-500 h-4 w-4 text-indigo-600 border-gray-300 rounded">
            <label for="apex_join" class="ml-2 block text-sm text-gray-900">Apex Join</label>
          </div>
          <div class="mt-2 flex items-center">
            <input id="apex_nexus" v-model="data.apex_nexus" type="checkbox" class="focus:ring-indigo-500 h-4 w-4 text-indigo-600 border-gray-300 rounded">
            <label for="apex_nexus" class="ml-2 block text-sm text-gray-900">Apex Nexus</label>
          </div>
        </div>

        <!-- Media Upload (Cover Image, Thumbnail, Screens) -->
        <div class="col-span-2">
          <label class="block text-sm font-medium text-gray-700">Cover Image</label>
          <input type="file" @change="e => setData('cover_image', e.target.files[0])" class="mt-1 block w-full">
          <span v-if="errors.cover_image" class="text-sm text-red-600">{{ errors.cover_image }}</span>
        </div>

        <div class="col-span-2">
          <label class="block text-sm font-medium text-gray-700">Thumbnail</label>
          <input type="file" @change="e => setData('thumbnail', e.target.files[0])" class="mt-1 block w-full">
          <span v-if="errors.thumbnail" class="text-sm text-red-600">{{ errors.thumbnail }}</span>
        </div>

        <div class="col-span-2">
          <label class="block text-sm font-medium text-gray-700">Screens</label>
          <input type="file" multiple @change="e => setData('screens', e.target.files)" class="mt-1 block w-full">
          <span v-if="errors.screens" class="text-sm text-red-600">{{ errors.screens }}</span>
        </div>

        <!-- Contracts -->
        <div class="col-span-2">
          <label class="block text-sm font-medium text-gray-700">Contracts</label>
          <div v-for="(contract, index) in data.contracts" :key="index" class="mb-4">
            <div>
              <label class="block text-sm font-medium text-gray-700">Contract Title</label>
              <input v-model="contract.title" type="text" class="mt-1 block w-full">
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">Contract Address</label>
              <input v-model="contract.address" type="text" class="mt-1 block w-full">
            </div>
            <div>
              <label class="block text-sm font-medium text-gray-700">Network</label>
              <select v-model="contract.network" class="mt-1 block w-full">
                <option value="nexus_join">Nexus Join</option>
                <option value="nexus">Nexus</option>
                <option value="vector">Vector</option>
                <option value="vector_testnet">Vector Testnet</option>
              </select>
            </div>
            <button type="button" @click="data.contracts.splice(index, 1)" class="mt-2 text-red-600">Remove</button>
          </div>
          <button type="button" @click="data.contracts.push({ title: '', address: '', network: '' })" class="mt-2 text-blue-600">Add Contract</button>
        </div>

        <div class="col-span-2">
          <label for="feature_list" class="block text-sm font-medium text-gray-700">Feature List / Change Log</label>
          <textarea id="feature_list" v-model="data.feature_list" rows="3" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"></textarea>
          <span v-if="errors.feature_list" class="text-sm text-red-600">{{ errors.feature_list }}</span>
        </div>

        <div class="col-span-2">
          <label for="release_date" class="block text-sm font-medium text-gray-700">Release Date</label>
          <input id="release_date" v-model="data.release_date" type="date" class="mt-1 block w-full">
          <span v-if="errors.release_date" class="text-sm text-red-600">{{ errors.release_date }}</span>
        </div>

        <div class="col-span-2 flex items-center">
          <input id="available_now" v-model="data.available_now" type="checkbox" class="focus:ring-indigo-500 h-4 w-4 text-indigo-600 border-gray-300 rounded">
          <label for="available_now" class="ml-2 block text-sm text-gray-900">Available Now</label>
        </div>

        <div class="col-span-2">
          <label for="create_version_announcement" class="block text-sm font-medium text-gray-700">Create Version Announcement</label>
          <textarea id="create_version_announcement" v-model="data.version_announcement_text" rows="3" class="mt-1 block w-full border-gray-300 rounded-md shadow-sm focus:ring-indigo-500 focus:border-indigo-500 sm:text-sm"></textarea>
          <span v-if="errors.version_announcement_text" class="text-sm text-red-600">{{ errors.version_announcement_text }}</span>
        </div>

        <div class="col-span-2">
          <label for="version_announcement_cover_image" class="block text-sm font-medium text-gray-700">Version Announcement Cover Image</label>
          <input type="file" @change="e => setData('version_announcement_cover_image', e.target.files[0])" class="mt-1 block w-full">
          <span v-if="errors.version_announcement_cover_image" class="text-sm text-red-600">{{ errors.version_announcement_cover_image }}</span>
        </div>

      </div>

      <div class="mt-6">
        <button type="submit" class="bg-indigo-600 text-white px-4 py-2 rounded-md shadow hover:bg-indigo-700">Submit App Registration</button>
      </div>
    </form>
  </app-store-layout>
</template>
