<template>
    <div id="worldMap" class="map-container"></div>
</template>

<script setup>
import {onMounted} from 'vue';
import svgMap from 'svgmap';
import 'svgmap/dist/svgMap.min.css';

function determineMapZoom(){
    if(window.innerWidth >= 640){
        return 1.3
    }

    return 1;
}

onMounted(() => {
    new svgMap({
        targetElementID: 'worldMap',
        colorMin: '#e30b0b', // Background map color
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
            values: {
                US: {score: 80},
                BR: {score: 90},
                CN: {score: 70},
                IN: {score: 50},
                // Add more countries as needed
            },
        },
    });
});
</script>

<style scoped>
.map-container {
    /* width: 110%;
    margin-left: -14px; */
}



</style>
