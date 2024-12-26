<script setup>
import RepCountriesMap from '@/Components/RepScore/RepCountriesMap.vue';

const props = defineProps({
    countriesData: Array
});
</script>

<template>
    <div class="w-1/3 border-[#353535] border p-8 relative ">
        <h2 class="text-white text-xl mb-4">Users by Countries</h2>
        <div class="map-wrapper w-full h-full">
            <RepCountriesMap :countriesData="countriesData"/>
        </div>
    </div>
</template>
