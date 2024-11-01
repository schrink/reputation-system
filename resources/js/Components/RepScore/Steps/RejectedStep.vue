<template>
    <div class="flex flex-col items-center p-4">
        <h2 class="text-2xl font-semibold mb-4 text-red-600">Step Rejected</h2>
        <p class="text-center text-lg mb-6">Unfortunately, this step was not approved. Please review and resubmit if allowed.</p>
        <button @click="closeModal" class="bg-red-500 hover:bg-red-700 text-white font-bold py-2 px-4 rounded">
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
