<script setup>
import RepCountriesMap from '@/Components/RepScore/RepCountriesMap.vue';

const props = defineProps({
    countriesData: Array,
    mapColor: String,
    preferredCategory: Object
});
</script>

<template>
    <div class="border-[#353535] border relative rounded-sm bg-[#161616]">
        <h2 class="text-white text-xl px-4 py-4 sm:px-6 sm:py-6">Users by Countries</h2>
        <div class="map-wrapper">
            <RepCountriesMap :countriesData="countriesData" :mapColor="props.mapColor" :preferredCategory="preferredCategory"/>
        </div>
    </div>
</template>