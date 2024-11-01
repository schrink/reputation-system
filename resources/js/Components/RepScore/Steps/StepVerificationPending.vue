<template>
    <div class="flex flex-col items-center p-4">
        <h2 class="text-2xl font-semibold mb-4">Verification Pending</h2>
        <p class="text-center text-lg mb-6">Your submission is being reviewed. Please check back later to see the status.</p>
        <button @click="closeModal" class="bg-yellow-500 hover:bg-yellow-700 text-white font-bold py-2 px-4 rounded">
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
