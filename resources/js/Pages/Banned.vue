<template>
  <div class="min-h-screen flex items-center justify-center bg-gray-50 px-4">
    <div class="max-w-md w-full bg-white shadow rounded-lg p-6 text-center">
      <h1 class="text-2xl font-semibold text-red-600 mb-2">Account Banned</h1>
      <p class="text-gray-700" v-if="message">{{ message }}</p>
      <p class="text-gray-700" v-else>Your account has been banned.</p>
    </div>
  </div>
  
</template>

<script>
export default {
  props: {
    title: String,
    message: String,
  },
  mounted() {
    if (this.title) {
      document.title = this.title;
    }
  },
};
</script>

<style scoped>
</style>



