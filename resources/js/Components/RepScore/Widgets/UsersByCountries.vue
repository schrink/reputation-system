<script setup>
import RepCountriesMap from '@/Components/RepScore/RepCountriesMap.vue';

const props = defineProps({
    countriesData: Array
});
</script>

<template>
    <div class="border-[#353535] border p-4 sm:p-6  relative rounded-sm">
        <h2 class="text-white text-xl mb-4">Users by Countries</h2>
        <div class="map-wrapper w-full h-full">
            <RepCountriesMap :countriesData="countriesData"/>
        </div>
    </div>
</template>
