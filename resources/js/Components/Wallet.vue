<script setup>
import {Head, Link, usePage} from '@inertiajs/vue3';

const page = usePage();

const address = page.props.auth.user.name;
// Function to format the address (first 6 and last 4 characters)
const formattedAddress = address.slice(0, 6) + '...' + address.slice(-4);
</script>


<template>
    <div class="flex items-center bg-gray-800 text-white px-4 py-2 rounded-full space-x-2">
        <div class="w-5 h-5 rounded-full bg-gradient-to-br from-pink-500 via-purple-500 to-orange-500"></div>
        <span>{{ formattedAddress }}</span>
    </div>
</template>

<style scoped>

</style>
