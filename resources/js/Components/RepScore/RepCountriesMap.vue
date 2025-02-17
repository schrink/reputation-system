<template>
    <div id="worldMap" class="map-container"></div>
</template>

<script setup>
import {onMounted, ref, watch} from 'vue';
import svgMap from 'svgmap';
import 'svgmap/dist/svgMap.min.css';

function determineMapZoom(){
    if(window.innerWidth >= 640){
        return 1.3
    }

    return 1;
}

const mapInstance = ref(null);

const props = defineProps({
    countriesData: Object
});

function initMap() {
    if (mapInstance.value) return; // Prevent duplicate initialization

    mapInstance.value = new svgMap({
        targetElementID: 'worldMap',
        colorMin: '#604141', // Background map color
        colorMax: '#4AB58E',
        colorNoData: '#262626',
        mouseWheelZoomEnabled: false,
        initialZoom: determineMapZoom(),
        data: {
            data: {
                score: {
                    name: 'Users',
                    format: '{0}',
                    thresholdMax: 100,
                    thresholdMin: 0,
                },
            },
            applyData: 'score',
            values: props.countriesData || {},
        },
    });
}

watch(() => props.countriesData, () => {
    if (mapInstance.value) {
        mapInstance.value.destroy();
    }
    initMap();
}, { immediate: true });

onMounted(initMap);
</script>

<style scoped>
.map-container {
    /* width: 110%;
    margin-left: -14px; */
}



</style>
