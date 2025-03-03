<template>
  <div id="worldMap" class="map-container"></div>
</template>

<script setup>
import { onMounted, ref, watch, nextTick } from 'vue';
import svgMap from 'svgmap';
import 'svgmap/dist/svgMap.min.css';
import useDimension from '@/Composables/useDimension';

const {width} = useDimension(0)

// Function to determine the initial zoom level based on window width
const getMinZoom = width >= 640 ? 1.3 : 1;

const mapInstance = ref(null);

const props = defineProps({
  countriesData: Object,
});

async function initMap() {
  // Ensure the DOM is fully rendered before initializing the map
  await nextTick();

  // Check if the target element exists
  const targetElement = document.getElementById('worldMap');
  if (!targetElement) {
    console.error('Target element #worldMap not found.');
    return;
  }

  // Initialize the svgMap instance only if it hasn't been initialized yet
  if (!mapInstance.value) {
    mapInstance.value = new svgMap({
      targetElementID: 'worldMap',
      colorMin: '#604141', // Background map color
      colorMax: '#df3535',
      colorNoData: '#262626',
      minZoom: getMinZoom,
      initialZoom: getMinZoom,
      data: {
        data: {
          score: {
            name: 'Users',
            format: '{0}',
            thresholdMax: 200,
            thresholdMin: 0,
          },
        },
        applyData: 'score',
        values: props.countriesData || {},
      },
    });
  }
}

// Watch for changes in countriesData to update the map accordingly
watch(
  () => props.countriesData,
  (newData) => {
    if (mapInstance.value) {
      mapInstance.value.update({
        data: {
          values: newData || {},
        },
      });
    } else {
      // todo - might need to enable this as well for reInitializing to work
      /* document.querySelector('#worldMap').innerHTML = ''
      mapInstance.value = null */
      initMap();
    }
  },
  { immediate: true }
);

// if screen width changes, remove currently initialized map, and re-initialize it
watch(width, (_)=>{
  document.querySelector('#worldMap').innerHTML = ''
  mapInstance.value = null
  initMap()
})

// Initialize the map when the component is mounted
onMounted(initMap);
</script>

<style scoped>
</style>
