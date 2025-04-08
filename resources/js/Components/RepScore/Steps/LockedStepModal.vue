<template>
    <div class="flex flex-col items-center p-4">
        <h2 class="text-2xl font-semibold mb-4">Quest Locked!</h2>
        <p class="text-center text-lg mb-6">This quest is locked for 24 hours since your first attempt. Please try again later.</p>
        <button @click="closeModal" class="bg-blue-500 hover:bg-blue-700 text-white font-bold py-2 px-4 rounded">
            Close
        </button>
    </div>
</template>

<script setup>

const closeModal = () => {
    window.dispatchEvent(new CustomEvent('close-modal'));
}
</script>

<style scoped>
/* Add any additional styles here if necessary */
</style> 